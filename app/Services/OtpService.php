<?php
// File purpose: generates, stores, and verifies 6-digit OTP codes safely.

namespace App\Services; // Lives in the App\Services namespace.

use App\Models\OtpCode;        // OTP model we created earlier.
use Illuminate\Support\Carbon; // Carbon for date math.
use Illuminate\Support\Facades\Hash; // Hash to encrypt/check the OTP code.

class OtpService // Service handling OTP lifecycle.
{
    public const EXPIRY_MINUTES = 10; // OTP stays valid for 10 minutes.
    public const MAX_ATTEMPTS = 5;    // Max wrong tries before code is invalid.

    public function generate(string $email, string $purpose, array $payload = []): string // Create a new OTP and return the plain 6-digit code.
    {
        $email = strtolower($email); // Normalize email so lookups are consistent.

        // Delete any previous unused OTPs for the same email + purpose
        OtpCode::where('email', $email) // Find old codes for this email...
            ->where('purpose', $purpose) // ...with the same purpose...
            ->delete(); // ...so only the newest code is valid.

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT); // Generate random 6-digit string like "048291".

        OtpCode::create([ // Store the hashed code in the database.
            'email' => $email,                       // Who the code belongs to.
            'code_hash' => Hash::make($plainCode),   // Store hash, never plain text.
            'purpose' => $purpose,                   // 'registration' or 'password_reset'.
            'payload' => $payload,                   // Any pending data (e.g. pending user fields).
            'attempts' => 0,                         // Start attempt counter at 0.
            'expires_at' => Carbon::now()->addMinutes(self::EXPIRY_MINUTES), // Expire in 10 minutes.
        ]);

        return $plainCode; // Return plain code so the controller can email it.
    }

    public function verify(string $email, string $purpose, string $code): ?OtpCode // Check if code is valid; return OtpCode row or null.
    {
        $email = strtolower($email); // Normalize email.

        $otp = OtpCode::where('email', $email) // Find latest code for this email...
            ->where('purpose', $purpose)       // ...and purpose...
            ->latest('id')                     // ...most recently created...
            ->first();                         // ...first match.

        if (!$otp) { // If no OTP exists...
            return null; // ...verification fails.
        }

        if ($otp->expires_at->isPast()) { // If expiry time has passed...
            $otp->delete(); // ...remove expired code...
            return null;    // ...and fail verification.
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) { // If too many wrong tries...
            $otp->delete(); // ...delete code to stop brute force...
            return null;    // ...and fail.
        }

        if (!Hash::check($code, $otp->code_hash)) { // If the entered code doesn't match the hash...
            $otp->increment('attempts'); // ...count this wrong attempt...
            return null;                 // ...and fail verification.
        }

        return $otp; // Code is valid — return the OTP record so caller can use payload/consume it.
    }

    public function consume(OtpCode $otp): void // Delete an OTP after it has been successfully used.
    {
        $otp->delete(); // Remove from DB so it cannot be replayed.
    }
}