<?php
// File purpose: validates input for POST /bookings (client booking request).

namespace App\Http\Requests; // Namespace.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class StoreBookingRequest extends FormRequest // Validates new booking data.
{
    public function authorize(): bool // Only authenticated clients can book.
    {
        return $this->user() !== null; // Require login (middleware also enforces).
    }

    public function rules(): array // Validation rules.
    {
        return [
            'package_id' => ['required', 'integer', 'exists:packages,id'], // Must be a valid package.
            'shoot_date' => ['required', 'date', 'after_or_equal:today'], // Must be today or future.
            'start_time' => ['required', 'date_format:H:i,H:i:s'], // HH:MM or HH:MM:SS.
            'location_address' => ['required', 'string', 'max:255'], // Address required.
            'subject_details' => ['required', 'array'], // Must be JSON object/array.
            'client_notes' => ['nullable', 'string'], // Optional notes.
        ];
    }
}