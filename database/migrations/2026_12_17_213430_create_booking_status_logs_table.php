<?php
// File purpose: immutable audit log of every booking status transition.

use Illuminate\Database\Migrations\Migration; // Base migration class.
use Illuminate\Database\Schema\Blueprint;      // Helper to define columns.
use Illuminate\Support\Facades\Schema;         // Facade to create/drop tables.

return new class extends Migration // Anonymous migration class.
{
    public function up(): void // Runs when migrating forward.
    {
        Schema::create('booking_status_logs', function (Blueprint $table) { // Create audit log table.
            $table->id(); // Primary key.

            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); // Which booking this log belongs to.

            $table->string('from_status', 40)->nullable(); // Previous status (null on initial creation).
            $table->string('to_status', 40);               // New status after transition.

            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete(); // Which user made the change.

            $table->text('comment')->nullable(); // Optional reason or note for the change.

            $table->timestamp('created_at')->useCurrent(); // When the change happened (immutable log has no updated_at).

            $table->index(['booking_id', 'created_at']); // Fast timeline queries for a booking.
        });
    }

    public function down(): void // Runs when rolling back.
    {
        Schema::dropIfExists('booking_status_logs'); // Drop audit log table if it exists.
    }
};