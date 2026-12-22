<?php
// File purpose: stores shoot bookings and their scheduling metadata.

use Illuminate\Database\Migrations\Migration; // Base migration class.
use Illuminate\Database\Schema\Blueprint;      // Helper to define columns.
use Illuminate\Support\Facades\Schema;         // Facade to create/drop tables.

return new class extends Migration // Anonymous migration class.
{
    public function up(): void // Runs when migrating forward.
    {
        Schema::create('bookings', function (Blueprint $table) { // Create `bookings` table.
            $table->id(); // Primary key.

            $table->string('reference_code', 20)->unique(); // Human-readable code, e.g. BK-2026-0142.

            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete(); // Booking owner (FK → users).
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete(); // Selected package (FK → packages; prevent deleting package with bookings).

            $table->date('shoot_date')->index(); // Scheduled calendar date, indexed for date lookups.
            $table->time('start_time'); // Scheduled start time.
            $table->time('end_time'); // Calculated end time (start + duration + buffer).

            $table->string('location_address', 255); // Track/studio/street/property address.
            $table->json('subject_details'); // Structured vehicle/property metadata (make, model, sq ft, etc.).

            $table->enum('status', [
                'requested',       // Client submitted request.
                'confirmed',       // Admin confirmed and locked the slot.
                'shoot_completed', // Shoot happened.
                'proofs_ready',    // Watermarked proofs uploaded.
                'client_selected', // Client submitted their picks.
                'delivered',       // Final high-res files delivered.
                'cancelled',       // Booking cancelled.
            ])->default('requested')->index(); // Default status is requested, indexed for filtering.

            $table->text('client_notes')->nullable(); // Client's shot list / access codes / preferences.
            $table->text('admin_notes')->nullable();  // Internal studio gear/logistics notes.

            $table->timestamps(); // Adds created_at and updated_at.

            // Composite index to speed up overlap checks by date + time window
            $table->index(['shoot_date', 'start_time', 'end_time'], 'bookings_date_time_index');
        });
    }

    public function down(): void // Runs when rolling back.
    {
        Schema::dropIfExists('bookings'); // Drop bookings table if it exists.
    }
};