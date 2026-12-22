<?php
// File purpose: validates data for POST /auth/forgot-password/reset.

namespace App\Http\Requests\Auth; // Namespace.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class ResetPasswordRequest extends FormRequest // Validates reset code + new password.
{
    public function authorize(): bool // Public endpoint.
    {
        return true; // Anyone with a valid OTP can reset.
    }

    public function rules(): array // Rules:
    {
        return [
            'email' => ['required', 'email'], // Email required.
            'code' => ['required', 'digits:6'], // 6-digit OTP required.
            'password' => ['required', 'string', 'min:8', 'confirmed'], // New password min 8 chars + confirmation match.
        ];
    }
}