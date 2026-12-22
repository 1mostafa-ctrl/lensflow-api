<?php
// File purpose: main seeder that runs the base data (users + packages).

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ // Only base seeders here — demo data is opt-in.
            UserSeeder::class,    // Admin + demo client.
            PackageSeeder::class, // 3 sample packages.
        ]);
    }
}