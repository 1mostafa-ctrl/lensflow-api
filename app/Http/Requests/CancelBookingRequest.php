<?php
// File purpose: validates input for PATCH /bookings/my/{id}/cancel.

namespace App\Http\Requests; // Namespace.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class CancelBookingRequest extends FormRequest // Validates cancel reason.
{
    public function authorize(): bool // Authorization handled by BookingPolicy.
    {
        return true; // Let policy decide.
    }

    public function rules(): array // Rules.
    {
        return [
            'comment' => ['nullable', 'string', 'max:500'], // Optional cancellation reason.
        ];
    }
}