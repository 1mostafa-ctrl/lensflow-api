<?php
// File purpose: defines the `users` table plus password reset and session tables.

use Illuminate\Database\Migrations\Migration; // Base class every migration extends.
use Illuminate\Database\Schema\Blueprint;      // Helper class to define table columns.
use Illuminate\Support\Facades\Schema;         // Facade used to create/drop tables.

return new class extends Migration // Anonymous class — standard Laravel 11/12 migration style.
{
    public function up(): void // `up()` runs when we migrate forward.
    {
        Schema::create('users', function (Blueprint $table) { // Create the `users` table.
            $table->id(); // Auto-increment BIGINT primary key named `id`.

            $table->string('name', 120); // Full name / dealership / agency name, max 120 chars.

            $table->string('email', 190)->unique(); // Login email, max 190 chars, must be unique.

            $table->timestamp('email_verified_at')->nullable(); // Filled after OTP verification; null until then.

            $table->string('password'); // Bcrypt hashed password (hidden from JSON by default).

            $table->string('phone', 30)->nullable(); // Optional phone number for shoot-day contact.

            $table->string('company_name', 150)->nullable(); // Optional dealership / brokerage name.

            $table->string('avatar_path')->nullable(); // Optional profile picture path.

            $table->enum('role', ['admin', 'client'])->default('client'); // Only two roles; new signups are clients.

            $table->rememberToken(); // Laravel's "remember me" token column.

            $table->timestamps(); // Adds `created_at` and `updated_at`.
        }); // End users table.

        Schema::create('password_reset_tokens', function (Blueprint $table) { // Table for password reset tokens.
            $table->string('email')->primary(); // Email is the primary key (one token per email).
            $table->string('token');             // Hashed reset token.
            $table->timestamp('created_at')->nullable(); // When the token was generated.
        }); // End password_reset_tokens table.

        Schema::create('sessions', function (Blueprint $table) { // Table used by Laravel for session storage.
            $table->string('id')->primary();     // Session ID.
            $table->foreignId('user_id')->nullable()->index(); // Optional user linked to the session.
            $table->string('ip_address', 45)->nullable(); // Client IP address.
            $table->text('user_agent')->nullable(); // Browser user agent string.
            $table->longText('payload');         // Serialized session data.
            $table->integer('last_activity')->index(); // Unix timestamp of last activity.
        }); // End sessions table.
    } // End up().

    public function down(): void // `down()` runs when we roll back.
    {
        Schema::dropIfExists('users');               // Drop users table if it exists.
        Schema::dropIfExists('password_reset_tokens'); // Drop password reset table if it exists.
        Schema::dropIfExists('sessions');            // Drop sessions table if it exists.
    } // End down().
}; // End migration class.