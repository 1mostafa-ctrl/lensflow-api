<?php
// File purpose: converts a BookingStatusLog entry into JSON.

namespace App\Http\Resources; // Namespace.

use Illuminate\Http\Request; // Type hint.
use Illuminate\Http\Resources\Json\JsonResource; // Base class.

class BookingStatusLogResource extends JsonResource // Log JSON transformer.
{
    public function toArray(Request $request): array // Returns array.
    {
        return [ // Log fields.
            'id' => $this->id, // Log ID.
            'from_status' => $this->from_status, // Previous status.
            'to_status' => $this->to_status, // New status.
            'comment' => $this->comment, // Optional comment.
            'changed_by' => $this->whenLoaded('changedBy', fn () => [ // Who changed it (if loaded).
                'id' => $this->changedBy->id, // User ID.
                'name' => $this->changedBy->name, // User name.
            ]),
            'created_at' => $this->created_at?->toISOString(), // When it happened.
        ];
    }
}