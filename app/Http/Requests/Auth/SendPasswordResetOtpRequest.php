<?php
// File purpose: validates data for POST /auth/forgot-password/send-otp.

namespace App\Http\Requests\Auth; // Namespace.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class SendPasswordResetOtpRequest extends FormRequest // Validates forgot-password email.
{
    public function authorize(): bool // Public endpoint.
    {
        return true; // Anyone can request a reset code.
    }

    public function rules(): array // Rules:
    {
        return [
            'email' => ['required', 'email'], // Email required and valid.
        ];
    }
}