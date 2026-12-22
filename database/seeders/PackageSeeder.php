<?php
// File purpose: seeds three sample shoot packages (automotive, motorcycle, real estate).

namespace Database\Seeders; // Seeders live in this namespace.

use App\Models\Package; // Import the Package model.
use Illuminate\Database\Seeder; // Base seeder class.

class PackageSeeder extends Seeder // Our package seeder class.
{
    public function run(): void // Runs when seeding.
    {
        $packages = [ // Array of sample packages.
            [
                'title' => 'Exotic Rolling & Detail Session', // Package name.
                'slug' => 'exotic-rolling-detail-session', // URL-friendly unique slug.
                'category' => 'automotive', // Category.
                'description' => 'Rolling shots, static detail set, and interior coverage for high-end cars.', // Description.
                'base_price' => 450.00, // Base price.
                'deposit_percent' => 30, // 30% deposit required.
                'duration_minutes' => 120, // Two-hour shoot.
                'included_photos' => 25, // 25 retouched photos included.
                'turnaround_days' => 5, // Five business days delivery.
                'cover_image_path' => 'images/packages/automotive.jpg', // Placeholder cover image path.
                'is_featured' => true, // Show on landing page.
                'is_active' => true, // Available for booking.
            ],
            [
                'title' => 'Motorcycle Track & Street Shoot', // Package name.
                'slug' => 'motorcycle-track-street-shoot', // Unique slug.
                'category' => 'motorcycle', // Category.
                'description' => 'Dynamic action shots on track or street with rider and bike detail coverage.', // Description.
                'base_price' => 300.00, // Base price.
                'deposit_percent' => 30, // 30% deposit.
                'duration_minutes' => 90, // 90-minute shoot.
                'included_photos' => 20, // 20 retouched photos.
                'turnaround_days' => 4, // Four business days.
                'cover_image_path' => 'images/packages/motorcycle.jpg', // Placeholder cover path.
                'is_featured' => false, // Not featured on landing page.
                'is_active' => true, // Available.
            ],
            [
                'title' => 'Real Estate Interior & Exterior Package', // Package name.
                'slug' => 'real-estate-interior-exterior', // Unique slug.
                'category' => 'real_estate', // Category.
                'description' => 'Interior rooms, exterior facade, drone-ready angles, and twilight shots.', // Description.
                'base_price' => 350.00, // Base price.
                'deposit_percent' => 25, // 25% deposit.
                'duration_minutes' => 90, // 90-minute shoot.
                'included_photos' => 30, // 30 retouched photos.
                'turnaround_days' => 3, // Three business days.
                'cover_image_path' => 'images/packages/real-estate.jpg', // Placeholder cover path.
                'is_featured' => true, // Featured on landing page.
                'is_active' => true, // Available.
            ],
        ];

        foreach ($packages as $data) { // Loop through each package.
            Package::updateOrCreate( // Create or update by slug (idempotent).
                ['slug' => $data['slug']], // Lookup by slug.
                $data // Insert/update all fields.
            );
        }
    }
}