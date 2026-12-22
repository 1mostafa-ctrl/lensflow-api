<?php
// File purpose: seeds realistic demo data (4 bookings across the full lifecycle + media + payments).

namespace Database\Seeders; // Seeders namespace.

use App\Models\Booking; // Booking model.
use App\Models\Package; // Package model.
use App\Models\User; // User model.
use App\Services\BookingSchedulerService; // Booking transitions + invoice creation.
use App\Services\MediaProcessingService; // Watermarking + media storage.
use App\Services\PaymentService; // Mark paid + unlock + email.
use Illuminate\Database\Seeder; // Base seeder.
use Illuminate\Http\UploadedFile; // Fake image upload helper.

class DemoDataSeeder extends Seeder // Optional seeder — run with `php artisan db:seed --class=DemoDataSeeder`.
{
    public function run(): void
    {
        if (app()->environment('testing')) { // Never run during PHPUnit tests.
            return; // Skip — keeps test counts clean and tests fast.
        }

        $admin = User::where('email', 'admin@lensflow.test')->first(); // Existing admin.
        $client = User::where('email', 'client@lensflow.test')->first(); // Existing demo client.
        $packages = Package::all(); // All 3 seeded packages.

        if (!$admin || !$client || $packages->count() === 0) { // Dependency guard.
            $this->command->warn('Run UserSeeder and PackageSeeder first.');
            return;
        }

        // Second client — adds variety to the admin Clients page.
        $client2 = User::firstOrCreate(
            ['email' => 'client2@lensflow.test'], // Lookup key.
            [
                'name' => 'Sarah Real Estate',
                'password' => 'password', // Cast hashes automatically.
                'role' => 'client',
                'phone' => '+961 71 000 002',
                'company_name' => 'Sarah Property Group',
                'email_verified_at' => now(),
            ]
        );

        $scheduler = app(BookingSchedulerService::class); // Service for booking creation + transitions.
        $mediaService = app(MediaProcessingService::class); // Service for uploading proofs.
        $payments = app(PaymentService::class); // Service for marking paid.

        $auto = $packages->firstWhere('category', 'automotive'); // Auto package.
        $moto = $packages->firstWhere('category', 'motorcycle'); // Moto package.
        $estate = $packages->firstWhere('category', 'real_estate'); // Real estate package.

        // ---- Booking 1: FULLY DELIVERED — shoot 20 days ago, client picked, invoice paid, files delivered ----
        $delivered = $scheduler->createBooking($client, [
            'package_id' => $auto->id,
            'shoot_date' => now()->subDays(20)->toDateString(),
            'start_time' => '10:00',
            'location_address' => 'Marina Walk, Beirut',
            'subject_details' => ['make' => 'Porsche', 'model' => '911 Turbo S', 'color' => 'Guards Red'],
            'client_notes' => 'Golden hour rolling shots, please.',
        ]);
        $this->advance($scheduler, $delivered, ['confirmed', 'shoot_completed'], $admin); // Admin advances.
        $this->uploadProofs($mediaService, $delivered->fresh(), 4); // 4 watermarked proofs.
        $scheduler->transitionStatus($delivered->fresh(), 'proofs_ready', $admin, 'Proof gallery ready.'); // Ready for client.
        $delivered->fresh()->mediaAssets()->limit(2)->update(['is_selected_by_client' => true]); // Client picked 2.
        $scheduler->transitionStatus($delivered->fresh(), 'client_selected', $client, 'Selected 2 favorites.'); // Client submits.
        $payments->markPaid($delivered->fresh()->invoice, 'cash'); // Mark invoice paid + unlock + email.
        $scheduler->transitionStatus($delivered->fresh(), 'delivered', $admin, 'Final files delivered.'); // Complete.

        // ---- Booking 2: PROOFS READY — shot 3 days ago, proofs waiting on client's selection ----
        $proofsReady = $scheduler->createBooking($client2, [
            'package_id' => $estate->id,
            'shoot_date' => now()->subDays(3)->toDateString(),
            'start_time' => '14:00',
            'location_address' => 'Achrafieh, Beirut',
            'subject_details' => ['property_type' => 'Penthouse', 'sqft' => 3200, 'bedrooms' => 4],
            'client_notes' => 'Please include twilight exterior shots.',
        ]);
        $this->advance($scheduler, $proofsReady, ['confirmed', 'shoot_completed'], $admin);
        $this->uploadProofs($mediaService, $proofsReady->fresh(), 6); // 6 proofs waiting.
        $scheduler->transitionStatus($proofsReady->fresh(), 'proofs_ready', $admin, 'Proof gallery uploaded.');

        // ---- Booking 3: CONFIRMED — upcoming shoot in 7 days ----
        $upcoming = $scheduler->createBooking($client, [
            'package_id' => $moto->id,
            'shoot_date' => now()->addDays(7)->toDateString(),
            'start_time' => '16:00',
            'location_address' => 'Kfardebian Mountain Road',
            'subject_details' => ['make' => 'Ducati', 'model' => 'Panigale V4', 'color' => 'Red'],
            'client_notes' => 'Chasing sunset — track + action shots.',
        ]);
        $scheduler->transitionStatus($upcoming->fresh(), 'confirmed', $admin, 'Deposit received, see you on shoot day.');

        // ---- Booking 4: REQUESTED — brand new, awaiting admin confirmation ----
        $scheduler->createBooking($client2, [
            'package_id' => $auto->id,
            'shoot_date' => now()->addDays(12)->toDateString(),
            'start_time' => '11:00',
            'location_address' => 'Dbayeh Waterfront',
            'subject_details' => ['make' => 'Mercedes', 'model' => 'AMG GT', 'color' => 'Obsidian Black'],
        ]);

        $this->command->info('Demo data seeded: 4 bookings across requested / confirmed / proofs_ready / delivered.');
        $this->command->line('  client2@lensflow.test / password  (extra client)');
    }

    private function advance(BookingSchedulerService $scheduler, Booking $booking, array $statuses, User $actor): void
    {
        foreach ($statuses as $status) { // Move through the allowed transitions in order.
            $allowed = BookingSchedulerService::ALLOWED_TRANSITIONS[$booking->fresh()->status] ?? [];
            if (in_array($status, $allowed, true)) {
                $scheduler->transitionStatus($booking->fresh(), $status, $actor, "Seed: {$status}");
            }
        }
    }

    private function uploadProofs(MediaProcessingService $service, Booking $booking, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) { // Create $count fake images and store them through the real service.
            $file = UploadedFile::fake()->image("proof-{$i}.jpg", 1200, 800); // Fake JPEG (GD).
            $service->storeUpload($booking, $file, "Proof {$i}", $i - 1); // Watermark + store + row.
        }
    }
}