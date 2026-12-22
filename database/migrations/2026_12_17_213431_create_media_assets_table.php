<?php
// File purpose: stores proof gallery files, watermarked previews, selection state, and download lock.

use Illuminate\Database\Migrations\Migration; // Base migration class.
use Illuminate\Database\Schema\Blueprint;      // Helper to define columns.
use Illuminate\Support\Facades\Schema;         // Facade to create/drop tables.

return new class extends Migration // Anonymous migration class.
{
    public function up(): void // Runs when migrating forward.
    {
        Schema::create('media_assets', function (Blueprint $table) { // Create media assets table.
            $table->id(); // Primary key.

            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); // Belongs to a booking.

            $table->string('title', 180)->nullable(); // Optional caption/filename label.

            $table->string('preview_path', 255);  // Path to watermarked low-res preview JPEG.
            $table->string('original_path', 255); // Path to private high-res original.

            $table->unsignedBigInteger('file_size_bytes')->default(0); // Original file size in bytes.

            $table->boolean('is_selected_by_client')->default(false); // True when client stars this photo.
            $table->text('client_retouch_note')->nullable();          // Client's retouch/editing request for this photo.

            $table->boolean('is_unlocked_for_download')->default(false); // True only after invoice is fully paid.

            $table->smallInteger('sort_order')->default(0); // Manual ordering in the gallery.

            $table->timestamps(); // Adds created_at and updated_at.

            $table->index(['booking_id', 'sort_order']); // Fast gallery load in correct order.
        });
    }

    public function down(): void // Runs when rolling back.
    {
        Schema::dropIfExists('media_assets'); // Drop media_assets table if it exists.
    }
};