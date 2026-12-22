<?php
// File purpose: represents a shoot package (automotive, motorcycle, real estate).

namespace App\Models; // Lives in the App\Models namespace.

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory support for tests/seeders.
use Illuminate\Database\Eloquent\Model; // Base Eloquent model class.

class Package extends Model // Our Package model extends Eloquent's base model.
{
    use HasFactory; // Enable factories.

    protected $fillable = [ // Fields allowed to be mass-assigned.
        'title',              // Package name.
        'slug',               // URL-friendly identifier.
        'category',           // automotive / motorcycle / real_estate.
        'description',        // Full description.
        'base_price',         // Base price before discounts.
        'deposit_percent',    // Deposit percentage required.
        'duration_minutes',   // Shoot length in minutes.
        'included_photos',    // Number of retouched photos included.
        'turnaround_days',    // Delivery window in business days.
        'cover_image_path',   // Public cover image path.
        'is_featured',        // Show on landing page.
        'is_active',          // Visible for new bookings.
    ];

    protected function casts(): array // Type casts for specific columns.
    {
        return [
            'base_price' => 'decimal:2',     // Always return as two-decimal string.
            'is_featured' => 'boolean',      // True/false.
            'is_active' => 'boolean',        // True/false.
        ];
    }

    public function bookings() // A package can have many bookings.
    {
        return $this->hasMany(Booking::class); // packages.id → bookings.package_id.
    }

    public function getRouteKeyName(): string // Use slug in route model binding.
    {
        return 'slug'; // /packages/{slug} resolves via slug column.
    }
}