<?php
// File purpose: validates input for PATCH /admin/bookings/{id}/status.

namespace App\Http\Requests; // Namespace.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class UpdateBookingStatusRequest extends FormRequest // Validates status change.
{
    public function authorize(): bool // Only admins.
    {
        return $this->user()?->isAdmin() ?? false; // Require admin role.
    }

    public function rules(): array // Rules.
    {
        return [
            'status' => ['required', 'in:requested,confirmed,shoot_completed,proofs_ready,client_selected,delivered,cancelled'], // Allowed statuses.
            'comment' => ['nullable', 'string', 'max:500'], // Optional comment.
        ];
    }
}