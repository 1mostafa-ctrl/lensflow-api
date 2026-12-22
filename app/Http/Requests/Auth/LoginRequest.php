<?php
// File purpose: validates input for POST /api/v1/auth/login.

namespace App\Http\Requests\Auth; // Folder: app/Http/Requests/Auth.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest class.

class LoginRequest extends FormRequest // Validates the login request.
{
    public function authorize(): bool // Is the caller allowed to run this request?
    {
        return true; // Public endpoint — anyone may attempt to log in.
    }

    public function rules(): array // Validation rules applied automatically.
    {
        return [ // Rules for each field...
            'email' => ['required', 'email'],    // Must be present and look like an email.
            'password' => ['required', 'string'], // Must be present and a string.
        ];
    }
}