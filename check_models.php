<?php
// File purpose: one-off check that all models load and tables exist.

require __DIR__.'/vendor/autoload.php'; // Load Composer autoloader.

$app = require_once __DIR__.'/bootstrap/app.php'; // Create the Laravel app instance.

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); // Boot Laravel like artisan does.

echo 'Users: '.App\Models\User::count().PHP_EOL; // Count users.
echo 'Packages: '.App\Models\Package::count().PHP_EOL; // Count packages.
echo 'Bookings: '.App\Models\Booking::count().PHP_EOL; // Count bookings.
echo 'BookingStatusLogs: '.App\Models\BookingStatusLog::count().PHP_EOL; // Count logs.
echo 'MediaAssets: '.App\Models\MediaAsset::count().PHP_EOL; // Count media assets.
echo 'Invoices: '.App\Models\Invoice::count().PHP_EOL; // Count invoices.
echo 'OtpCodes: '.App\Models\OtpCode::count().PHP_EOL; // Count OTP codes.