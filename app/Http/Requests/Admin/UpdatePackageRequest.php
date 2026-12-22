<?php
// File purpose: validates input for POST /admin/packages/{id} (update a package).

namespace App\Http\Requests\Admin; // Folder: app/Http/Requests/Admin.

use Illuminate\Foundation\Http\FormRequest; // Base FormRequest.
use Illuminate\Validation\Rule; // Rule helpers (unique ignore, etc.).

class UpdatePackageRequest extends FormRequest // Validates updating a package (all fields optional).
{
    public function authorize(): bool // Only admins may call.
    {
        return $this->user()?->isAdmin() ?? false; // True only for authenticated admins.
    }

    public function rules(): array // Validation rules (all optional thanks to "sometimes").
    {
        $packageId = $this->route('id'); // The {id} route param of the package being updated.

        return [
            'title' => ['sometimes', 'string', 'max:160'], // Optional new name.
            'slug' => ['sometimes', 'string', 'max:180', Rule::unique('packages', 'slug')->ignore($packageId)], // Unique except self.
            'category' => ['sometimes', 'in:automotive,motorcycle,real_estate'], // Optional category change.
            'description' => ['sometimes', 'string'], // Optional description.
            'base_price' => ['sometimes', 'numeric', 'min:0'], // Optional price.
            'deposit_percent' => ['sometimes', 'integer', 'min:0', 'max:100'], // Optional deposit percent.
            'duration_minutes' => ['sometimes', 'integer', 'min:15', 'max:720'], // Optional duration.
            'included_photos' => ['sometimes', 'integer', 'min:1', 'max:1000'], // Optional included photos.
            'turnaround_days' => ['sometimes', 'integer', 'min:1', 'max:90'], // Optional turnaround.
            'cover_image' => ['sometimes', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'], // Optional new image file.
            'cover_image_path' => ['sometimes', 'string', 'max:255'], // Optional new path string.
            'is_featured' => ['sometimes', 'boolean'], // Optional featured flag.
            'is_active' => ['sometimes', 'boolean'], // Optional active flag.
        ];
    }
}