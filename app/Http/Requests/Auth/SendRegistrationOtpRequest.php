<?php
// File purpose: validates data for POST /auth/register/send-otp.

namespace App\Http\Requests\Auth; // Namespace for auth requests.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class SendRegistrationOtpRequest extends FormRequest // Request validator.
{
    public function authorize(): bool // Anyone can register.
    {
        return true; // Public endpoint.
    }

    public function rules(): array // Validation rules.
    {
        return [ // Field rules:
            'name' => ['required', 'string', 'max:120'], // Full name required, max 120 chars.
            'email' => ['required', 'email', 'max:190', 'unique:users,email'], // Must be valid and not already registered.
            'password' => ['required', 'string', 'min:8', 'confirmed'], // Min 8 chars + must match password_confirmation.
            'phone' => ['nullable', 'string', 'max:30'], // Optional phone number.
            'company_name' => ['nullable', 'string', 'max:150'], // Optional company name.
        ];
    }
}