<?php
// File purpose: creates a default admin and demo client so you can log in right away.

namespace Database\Seeders; // Seeders live in this namespace.

use App\Models\User; // Import the User model.
use Illuminate\Database\Seeder; // Base seeder class.
use Illuminate\Support\Facades\Hash; // Hash helper for passwords.
use Illuminate\Support\Carbon; // Carbon for timestamps.

class UserSeeder extends Seeder // Our user seeder class.
{
    public function run(): void // `run()` executes when `php artisan db:seed` runs.
    {
        User::updateOrCreate( // Create or update the admin user by email.
            ['email' => 'admin@lensflow.test'], // Lookup key (unique email).
            [ // Values to set/update.
                'name' => 'Studio Admin', // Admin display name.
                'password' => Hash::make('password'), // Hashed default password: "password".
                'role' => 'admin', // Admin role.
                'email_verified_at' => Carbon::now(), // Mark email verified immediately.
            ]
        );

        User::updateOrCreate( // Create or update the demo client by email.
            ['email' => 'client@lensflow.test'], // Lookup key.
            [ // Values to set/update.
                'name' => 'Demo Dealership', // Client display name.
                'password' => Hash::make('password'), // Hashed default password: "password".
                'role' => 'client', // Client role.
                'phone' => '+961 70 000 000', // Example phone number.
                'company_name' => 'Demo Motors', // Example company name.
                'email_verified_at' => Carbon::now(), // Mark email verified immediately.
            ]
        );
    }
}