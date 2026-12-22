<?php
// File purpose: converts an Invoice model into JSON.

namespace App\Http\Resources; // Namespace.

use Illuminate\Http\Request; // Type hint.
use Illuminate\Http\Resources\Json\JsonResource; // Base class.

class InvoiceResource extends JsonResource // Invoice JSON transformer.
{
    public function toArray(Request $request): array // Returns array.
    {
        return [ // Fields exposed to frontend.
            'id' => $this->id, // Invoice ID.
            'invoice_number' => $this->invoice_number, // Code.
            'booking_id' => $this->booking_id, // Booking link.
            'subtotal' => (float) $this->subtotal, // Subtotal.
            'discount_amount' => (float) $this->discount_amount, // Discount.
            'total_amount' => (float) $this->total_amount, // Total.
            'deposit_amount' => (float) $this->deposit_amount, // Deposit.
            'payment_method' => $this->payment_method, // Method.
            'payment_status' => $this->payment_status, // Status.
            'due_date' => $this->due_date?->toDateString(), // YYYY-MM-DD.
            'paid_at' => $this->paid_at?->toISOString(), // Paid timestamp.
            'booking' => $this->whenLoaded('booking', fn () => [        // Nested booking summary when loaded.
                'id' => $this->booking->id,                             // Booking ID.
                'reference_code' => $this->booking->reference_code,     // BK-YYYY-XXXX.
                'status' => $this->booking->status,                     // Booking status.
                'shoot_date' => $this->booking->shoot_date?->toDateString(), // Shoot date.
                'client' => $this->booking->relationLoaded('client') ? [ // Client summary if loaded.
                    'id' => $this->booking->client->id,
                    'name' => $this->booking->client->name,
                    'email' => $this->booking->client->email,
                ] : null,
            ]),
        ];
    }
}