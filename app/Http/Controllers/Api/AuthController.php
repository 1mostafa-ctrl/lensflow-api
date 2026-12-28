<?php
// File purpose: handles login, logout, OTP registration, and password reset endpoints.

namespace App\Http\Controllers\Api; // Folder: app/Http/Controllers/Api.

use App\Enums\ErrorCode; // Canonical machine codes.
use App\Http\Controllers\Controller; // Base controller.
use App\Http\Requests\Auth\LoginRequest; // Login validation.
use App\Http\Requests\Auth\ResetPasswordRequest; // Reset password validation.
use App\Http\Requests\Auth\SendPasswordResetOtpRequest; // Forgot password OTP validation.
use App\Http\Requests\Auth\SendRegistrationOtpRequest; // Registration OTP validation.
use App\Http\Requests\Auth\VerifyOtpRequest; // Verify OTP validation.
use App\Http\Resources\UserResource; // Converts User to safe JSON.
use App\Http\Responses\ApiResponse; // Standard JSON response helper.
use App\Mail\OtpVerificationMail; // OTP email class.
use App\Models\User; // User model.
use App\Services\OtpService; // Our OTP service.
use Illuminate\Http\JsonResponse; // Return type.
use Illuminate\Http\Request; // HTTP request.
use Illuminate\Support\Carbon; // Carbon for timestamps.
use Illuminate\Support\Facades\Hash; // For password hashing/checking.
use Illuminate\Support\Facades\Mail; // For sending OTP emails.

class AuthController extends Controller // Controller for all auth endpoints.
{
    public function __construct(private readonly OtpService $otpService) {} // Inject OtpService automatically.

    public function login(LoginRequest $request): JsonResponse // POST /auth/login.
    {
        $credentials = $request->validated(); // Get validated email + password.

        $email = strtolower($credentials['email']); // Normalize email.

        $user = User::where('email', $email)->first(); // Find user.

        if (!$user || !Hash::check($credentials['password'], $user->password)) { // Bad email or password?
            return ApiResponse::error('Invalid email or password.', 401, null, ErrorCode::InvalidCredentials->value); // Return 401.
        }

        if (!$user->email_verified_at) { // Unverified account?
            return ApiResponse::error('Email is not verified.', 403, null, ErrorCode::EmailNotVerified->value); // Return 403.
        }

        $token = $user->createToken('api')->plainTextToken; // Create Sanctum token.

        return ApiResponse::success([ // Return token + user.
            'user' => new UserResource($user), // Safe user JSON.
            'token' => $token,                 // Bearer token.
            'token_type' => 'Bearer',          // Label.
        ], 'Login successful.'); // Message.
    }

    public function me(Request $request): JsonResponse // GET /auth/me.
    {
        return ApiResponse::success(new UserResource($request->user())); // Return current user.
    }

    public function logout(Request $request): JsonResponse // POST /auth/logout.
    {
        $request->user()->currentAccessToken()->delete(); // Delete current token.

        return ApiResponse::success(null, 'Logged out.'); // Confirm logout.
    }

    // ---------- OTP Registration ----------

    public function sendRegistrationOtp(SendRegistrationOtpRequest $request): JsonResponse // POST /auth/register/send-otp.
    {
        $data = $request->validated(); // Validated registration fields.

        $payload = [ // Prepare the data to store inside OTP payload (never store plain password).
            'name' => $data['name'],                             // Name.
            'email' => strtolower($data['email']),               // Lowercase email.
            'password' => Hash::make($data['password']),         // Hash password BEFORE storing in payload.
            'phone' => $data['phone'] ?? null,                   // Optional phone.
            'company_name' => $data['company_name'] ?? null,     // Optional company.
        ];

        $code = $this->otpService->generate($payload['email'], 'registration', $payload); // Generate + store OTP.

        Mail::to($payload['email'])->send(new OtpVerificationMail($code, 'registration')); // Email the 6-digit code.

        return ApiResponse::success(null, 'Verification code sent to your email.'); // Tell user to check email.
    }

    public function verifyRegistrationOtp(VerifyOtpRequest $request): JsonResponse // POST /auth/verify-otp.
    {
        $data = $request->validated(); // Validated email + code.

        $otp = $this->otpService->verify($data['email'], 'registration', $data['code']); // Check the OTP.

        if (!$otp) { // Invalid or expired code?
            return ApiResponse::error('Invalid or expired verification code.', 422, null, ErrorCode::OtpInvalid->value); // Return 422.
        }

        $payload = $otp->payload; // Grab stored registration data from OTP record.

        $user = User::create([ // Create the verified client account.
            'name' => $payload['name'],                     // Name from payload.
            'email' => $payload['email'],                   // Email from payload.
            'password' => $payload['password'],             // Already hashed password (cast handles plain too, but this is hashed).
            'phone' => $payload['phone'] ?? null,           // Optional phone.
            'company_name' => $payload['company_name'] ?? null, // Optional company.
            'role' => 'client',                             // Registered users are always clients.
            'email_verified_at' => Carbon::now(),           // Mark email verified now.
        ]);

        $this->otpService->consume($otp); // Delete used OTP so it can't be replayed.

        $token = $user->createToken('api')->plainTextToken; // Auto-login after verification.

        return ApiResponse::success([ // Return token + user.
            'user' => new UserResource($user), // Safe user JSON.
            'token' => $token,                 // Bearer token.
            'token_type' => 'Bearer',          // Label.
        ], 'Account verified and logged in.', 201); // 201 Created.
    }

    // ---------- Password Reset ----------

    public function sendPasswordResetOtp(SendPasswordResetOtpRequest $request): JsonResponse // POST /auth/forgot-password/send-otp.
    {
        $data = $request->validated(); // Validated email.

        $email = strtolower($data['email']); // Normalize email.

        $user = User::where('email', $email)->first(); // Check if user exists.

        if ($user) { // Only send code if account exists...
            $code = $this->otpService->generate($email, 'password_reset'); // Generate reset OTP.
            Mail::to($email)->send(new OtpVerificationMail($code, 'password_reset')); // Email it.
        }

        // Always return the same message (prevents revealing which emails exist)
        return ApiResponse::success(null, 'If that email is registered, a reset code has been sent.'); // Generic message.
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse // POST /auth/forgot-password/reset.
    {
        $data = $request->validated(); // Validated email + code + password.

        $otp = $this->otpService->verify($data['email'], 'password_reset', $data['code']); // Verify reset OTP.

        if (!$otp) { // Invalid/expired code?
            return ApiResponse::error('Invalid or expired reset code.', 422, null, ErrorCode::OtpInvalid->value); // Return 422.
        }

        $user = User::where('email', strtolower($data['email']))->first(); // Find the user.

        if (!$user) { // Shouldn't happen if OTP existed, but check anyway.
            return ApiResponse::error('User not found.', 404, null, ErrorCode::NotFound->value); // Return 404.
        }

        $user->password = $data['password']; // Assign new plain password; the model cast will hash it.
        $user->save(); // Save the new password.

        $user->tokens()->delete(); // Revoke all old tokens so stolen sessions stop working.

        $this->otpService->consume($otp); // Delete used OTP.

        return ApiResponse::success(null, 'Password has been reset. Please log in.'); // Success.
    }
}