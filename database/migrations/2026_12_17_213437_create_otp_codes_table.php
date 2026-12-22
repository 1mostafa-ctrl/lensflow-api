<?php
// File purpose: stores hashed 6-digit OTP codes for email verification and password reset.

use Illuminate\Database\Migrations\Migration; // Base migration class.
use Illuminate\Database\Schema\Blueprint;      // Helper to define columns.
use Illuminate\Support\Facades\Schema;         // Facade to create/drop tables.

return new class extends Migration // Anonymous migration class.
{
    public function up(): void // Runs when migrating forward.
    {
        Schema::create('otp_codes', function (Blueprint $table) { // Create OTP table.
            $table->id(); // Primary key.

            $table->string('email', 190)->index(); // Email the code was sent to (indexed for lookups).

            $table->string('code_hash'); // Hashed OTP code (never store plaintext).

            $table->enum('purpose', ['registration', 'password_reset']); // What this code is for.

            $table->json('payload')->nullable(); // Pending registration data (encrypted or minimal).

            $table->unsignedSmallInteger('attempts')->default(0); // Failed verification attempts (brute-force protection).

            $table->timestamp('expires_at'); // Expiry timestamp (e.g. now + 10 minutes).

            $table->timestamps(); // Adds created_at and updated_at.
        });
    }

    public function down(): void // Runs when rolling back.
    {
        Schema::dropIfExists('otp_codes'); // Drop OTP table if it exists.
    }
};