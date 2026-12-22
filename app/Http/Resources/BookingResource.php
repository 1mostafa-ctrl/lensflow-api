<?php
// File purpose: converts a Booking model into JSON.

namespace App\Http\Resources; // Namespace.

use Illuminate\Http\Request; // Type hint.
use Illuminate\Http\Resources\Json\JsonResource; // Base class.

class BookingResource extends JsonResource // Booking JSON transformer.
{
    public function toArray(Request $request): array // Returns array.
    {
        return [ // Booking fields.
            'id' => $this->id, // Booking ID.
            'reference_code' => $this->reference_code, // BK-2026-XXXX.
            'status' => $this->status, // Current status.
            'shoot_date' => $this->shoot_date?->toDateString(), // YYYY-MM-DD.
            'start_time' => substr($this->start_time, 0, 5), // HH:MM.
            'end_time' => substr($this->end_time, 0, 5), // HH:MM.
            'location_address' => $this->location_address, // Address.
            'subject_details' => $this->subject_details, // JSON array.
            'client_notes' => $this->client_notes, // Client notes.
            'admin_notes' => $this->admin_notes, // Admin notes.
            'client_id' => $this->client_id, // Owner ID.
            'package_id' => $this->package_id, // Package ID.
            'package' => new PackageResource($this->whenLoaded('package')), // Nested package if loaded.
            'client' => $this->whenLoaded('client', fn () => [ // Optional nested client summary.
            'id' => $this->client->id, // Client user ID.
            'name' => $this->client->name, // Client name.
            'email' => $this->client->email, // Client email.
            'company_name' => $this->client->company_name, // Optional company.
            ]),
            'invoice' => new InvoiceResource($this->whenLoaded('invoice')), // Nested invoice if loaded.
            'status_logs' => BookingStatusLogResource::collection($this->whenLoaded('statusLogs')), // Audit timeline if loaded.
            'media_assets' => MediaAssetResource::collection($this->whenLoaded('mediaAssets')), // Proof gallery if loaded.
            'created_at' => $this->created_at?->toISOString(), // Created timestamp.
        ];
    }
}