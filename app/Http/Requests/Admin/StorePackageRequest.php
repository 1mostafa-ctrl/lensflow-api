<?php
// File purpose: validates input for POST /admin/packages (create a package).

namespace App\Http\Requests\Admin; // Folder: app/Http/Requests/Admin.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.

class StorePackageRequest extends FormRequest // Validates creating a package.
{
    public function authorize(): bool // Only admins may call (extra safety; route middleware also checks).
    {
        return $this->user()?->isAdmin() ?? false; // True only for authenticated admins.
    }

    public function rules(): array // Validation rules.
    {
        return [
            'title' => ['required', 'string', 'max:160'], // Required package name.
            'slug' => ['nullable', 'string', 'max:180', 'unique:packages,slug'], // Optional unique slug.
            'category' => ['required', 'in:automotive,motorcycle,real_estate'], // Must be one of the 3 categories.
            'description' => ['required', 'string'], // Full description required.
            'base_price' => ['required', 'numeric', 'min:0'], // Price must be non-negative.
            'deposit_percent' => ['nullable', 'integer', 'min:0', 'max:100'], // 0–100 percent.
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:720'], // 15 min – 12 hours.
            'included_photos' => ['required', 'integer', 'min:1', 'max:1000'], // 1–1000 photos.
            'turnaround_days' => ['required', 'integer', 'min:1', 'max:90'], // 1–90 days.
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'], // Optional uploaded image (max 5 MB).
            'cover_image_path' => ['nullable', 'string', 'max:255'], // Optional path string (if not uploading).
            'is_featured' => ['nullable', 'boolean'], // Featured flag.
            'is_active' => ['nullable', 'boolean'], // Active flag.
        ];
    }
}