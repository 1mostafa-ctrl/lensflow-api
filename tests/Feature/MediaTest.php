<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\MediaAsset;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(User $client, Package $package, string $status = 'proofs_ready'): Booking
    {
        return Booking::create([
            'reference_code' => 'BK-M-'.Str::upper(Str::random(6)),
            'client_id' => $client->id,
            'package_id' => $package->id,
            'shoot_date' => now()->addDays(5)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:30:00',
            'location_address' => 'Test',
            'subject_details' => ['make' => 'Test'],
            'status' => $status,
        ]);
    }

    private function makeAsset(Booking $booking, array $overrides = []): MediaAsset
    {
        return MediaAsset::create(array_merge([
            'booking_id' => $booking->id,
            'title' => 'Asset',
            'preview_path' => 'bookings/'.$booking->id.'/previews/test.jpg',
            'original_path' => 'bookings/'.$booking->id.'/originals/test.jpg',
            'file_size_bytes' => 1000,
            'is_selected_by_client' => false,
            'is_unlocked_for_download' => false,
            'sort_order' => 0,
        ], $overrides));
    }

    private function makePackage(int $includedPhotos = 25): Package
    {
        return Package::create([
            'title' => 'Media Test Package',
            'slug' => 'media-test-'.Str::lower(Str::random(5)),
            'category' => 'automotive',
            'description' => 'For tests',
            'base_price' => 100,
            'deposit_percent' => 30,
            'duration_minutes' => 60,
            'included_photos' => $includedPhotos,
            'turnaround_days' => 3,
            'cover_image_path' => 'images/packages/test.jpg',
            'is_featured' => false,
            'is_active' => true,
        ]);
    }

    public function test_admin_upload_creates_watermarked_preview_and_private_original(): void
    {
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage());

        Sanctum::actingAs($admin);
        $file = UploadedFile::fake()->image('car.jpg', 800, 600);

        $this->withHeader('Accept', 'application/json')
            ->post("/api/v1/admin/bookings/{$booking->id}/media", ['files' => [$file]])
            ->assertCreated();

        $asset = MediaAsset::first();
        $this->assertNotNull($asset);
        Storage::disk('public')->assertExists($asset->preview_path);
        Storage::disk('local')->assertExists($asset->original_path);
    }

    public function test_upload_auto_advances_shoot_completed_to_proofs_ready(): void
    {
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage(), 'shoot_completed');

        Sanctum::actingAs($admin);
        $file = UploadedFile::fake()->image('car.jpg', 400, 300);

        $this->withHeader('Accept', 'application/json')
            ->post("/api/v1/admin/bookings/{$booking->id}/media", ['files' => [$file]])
            ->assertCreated();

        $this->assertSame('proofs_ready', $booking->fresh()->status);
    }

    public function test_selection_limit_is_enforced(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage(1));
        $a = $this->makeAsset($booking);
        $b = $this->makeAsset($booking, ['sort_order' => 1]);

        Sanctum::actingAs($client);
        $this->patchJson("/api/v1/media/{$a->id}/select", ['is_selected_by_client' => true])
            ->assertOk();

        $res = $this->patchJson("/api/v1/media/{$b->id}/select", ['is_selected_by_client' => true]);
        $res->assertStatus(422);
        $this->assertStringContainsString('Selection limit', $res->json('message'));
    }

    public function test_client_can_submit_selection(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage());
        $this->makeAsset($booking, ['is_selected_by_client' => true]);

        Sanctum::actingAs($client);
        $this->postJson("/api/v1/bookings/{$booking->id}/media/submit-selection")
            ->assertOk()
            ->assertJsonPath('data.selected_count', 1);

        $this->assertSame('client_selected', $booking->fresh()->status);
    }

    public function test_locked_download_is_403_and_unauthenticated_is_401(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage());
        $asset = $this->makeAsset($booking);

        $this->getJson("/api/v1/media/{$asset->id}/download")->assertUnauthorized();

        Sanctum::actingAs($client);
        $this->getJson("/api/v1/media/{$asset->id}/download")->assertForbidden();
    }

    public function test_other_client_cannot_view_gallery_or_download(): void
    {
        $this->seed();
        $owner = User::where('role', 'client')->first();
        $other = User::create([
            'name' => 'Other', 'email' => 'other2@example.com',
            'password' => 'password', 'role' => 'client',
            'email_verified_at' => now(),
        ]);
        $booking = $this->makeBooking($owner, $this->makePackage());
        $asset = $this->makeAsset($booking, ['is_unlocked_for_download' => true]);

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/bookings/{$booking->id}/media")->assertForbidden();
        $this->getJson("/api/v1/media/{$asset->id}/download")->assertForbidden();
    }

    public function test_admin_unlock_flips_only_selected_assets(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage());
        $selected = $this->makeAsset($booking, ['is_selected_by_client' => true]);
        $unselected = $this->makeAsset($booking, ['sort_order' => 1]);

        Sanctum::actingAs($admin);
        $res = $this->patchJson("/api/v1/admin/bookings/{$booking->id}/media/unlock", ['all' => false]);
        $res->assertOk()->assertJsonPath('data.unlocked_count', 1);

        $this->assertTrue((bool) $selected->fresh()->is_unlocked_for_download);
        $this->assertFalse((bool) $unselected->fresh()->is_unlocked_for_download);
    }

    public function test_unlocked_download_returns_file(): void
    {
        $this->seed();
        Storage::fake('local');
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage());
        $asset = $this->makeAsset($booking, ['is_unlocked_for_download' => true]);
        Storage::disk('local')->put($asset->original_path, 'fake-bytes');

        Sanctum::actingAs($client);
        $this->get("/api/v1/media/{$asset->id}/download")->assertOk();
    }

    public function test_admin_can_delete_asset_removes_files(): void
    {
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, $this->makePackage());
        $asset = $this->makeAsset($booking);
        Storage::disk('local')->put($asset->original_path, 'bytes');
        Storage::disk('public')->put($asset->preview_path, 'bytes');

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/admin/media/{$asset->id}")->assertOk();

        $this->assertDatabaseMissing('media_assets', ['id' => $asset->id]);
        Storage::disk('local')->assertMissing($asset->original_path);
        Storage::disk('public')->assertMissing($asset->preview_path);
    }
}