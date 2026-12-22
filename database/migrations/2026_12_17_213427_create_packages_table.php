<?php
// File purpose: stores the shoot packages the studio sells (automotive, motorcycle, real estate).

use Illuminate\Database\Migrations\Migration; // Base migration class.
use Illuminate\Database\Schema\Blueprint;      // Helper to define columns.
use Illuminate\Support\Facades\Schema;         // Facade to create/drop tables.

return new class extends Migration // Anonymous migration class.
{
    public function up(): void // Runs when migrating forward.
    {
        Schema::create('packages', function (Blueprint $table) { // Create `packages` table.
            $table->id(); // Primary key.

            $table->string('title', 160); // Package name, max 160 chars.
            $table->string('slug', 180)->unique(); // URL-friendly unique identifier.

            $table->enum('category', ['automotive', 'motorcycle', 'real_estate'])->index(); // Allowed shoot categories, indexed for filtering.

            $table->text('description'); // Full description of deliverables and scope.

            $table->decimal('base_price', 10, 2); // Price before discounts/add-ons.
            $table->tinyInteger('deposit_percent')->default(30); // Percentage required upfront (default 30%).

            $table->smallInteger('duration_minutes'); // On-site shoot length in minutes (used for overlap checks).
            $table->smallInteger('included_photos'); // Number of retouched high-res photos included.
            $table->tinyInteger('turnaround_days'); // Delivery window in business days.

            $table->string('cover_image_path', 255); // Public portfolio image path.

            $table->boolean('is_featured')->default(false); // Show on landing page when true.
            $table->boolean('is_active')->default(true); // Visible for new bookings when true.

            $table->timestamps(); // Adds created_at and updated_at.
        });
    }

    public function down(): void // Runs when rolling back.
    {
        Schema::dropIfExists('packages'); // Drop packages table if it exists.
    }
};