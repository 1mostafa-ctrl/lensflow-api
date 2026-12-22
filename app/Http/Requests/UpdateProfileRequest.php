<?php
// File purpose: validates input for PATCH /users/profile.

namespace App\Http\Requests; // Namespace.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class UpdateProfileRequest extends FormRequest // Validates profile + password updates.
{
    public function authorize(): bool // Must be logged in.
    {
        return $this->user() !== null; // Any authenticated user can update their own profile.
    }

    public function rules(): array // Validation rules.
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],                   // Optional new name.
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],       // Optional phone.
            'company_name' => ['sometimes', 'nullable', 'string', 'max:150'], // Optional company.
            'current_password' => ['required_with:password', 'string'],      // Required when changing password.
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],      // New password (needs password_confirmation).
        ];
    }
}