<?php
// File purpose: converts a Package model into a consistent JSON payload.

namespace App\Http\Resources; // Namespace for API resources.

use Illuminate\Http\Request; // Request type hint.
use Illuminate\Http\Resources\Json\JsonResource; // Base resource class.

class PackageResource extends JsonResource // Extends JsonResource.
{
    public function toArray(Request $request): array // Returns array representation.
    {
        return [ // Every column the frontend needs.
            'id' => $this->id, // Package ID.
            'title' => $this->title, // Package name.
            'slug' => $this->slug, // URL-friendly identifier.
            'category' => $this->category, // automotive / motorcycle / real_estate.
            'description' => $this->description, // Full description.
            'base_price' => (float) $this->base_price, // Price as float for easier JS handling.
            'deposit_percent' => (int) $this->deposit_percent, // Deposit percentage.
            'duration_minutes' => (int) $this->duration_minutes, // Shoot duration in minutes.
            'included_photos' => (int) $this->included_photos, // Included retouched photos.
            'turnaround_days' => (int) $this->turnaround_days, // Delivery window in days.
            'cover_image_path' => $this->cover_image_path, // Cover image path.
            'is_featured' => (bool) $this->is_featured, // Featured flag.
            'is_active' => (bool) $this->is_active, // Active flag.
            'created_at' => $this->created_at?->toISOString(), // Created timestamp.
            'updated_at' => $this->updated_at?->toISOString(), // Updated timestamp.
        ];
    }
}