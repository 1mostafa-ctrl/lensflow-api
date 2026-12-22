<?php
// File purpose: validates data for POST /auth/verify-otp.

namespace App\Http\Requests\Auth; // Namespace.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class VerifyOtpRequest extends FormRequest // Validates email + 6-digit code.
{
    public function authorize(): bool // Public endpoint.
    {
        return true; // Anyone can verify.
    }

    public function rules(): array // Rules:
    {
        return [
            'email' => ['required', 'email'], // Email required.
            'code' => ['required', 'digits:6'], // Must be exactly 6 digits.
        ];
    }
}