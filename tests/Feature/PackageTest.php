<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_packages_index_returns_active_packages(): void
    {
        $this->seed();
        $this->getJson('/api/v1/packages')
            ->assertOk()
            ->assertJsonCount(3, 'data.items')
            ->assertJsonPath('data.meta.total', 3);
    }

    public function test_public_packages_filter_by_category(): void
    {
        $this->seed();
        $res = $this->getJson('/api/v1/packages?category=automotive')->assertOk();
        $res->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.slug', 'exotic-rolling-detail-session');
    }

    public function test_public_package_show_and_inactive_returns_404(): void
    {
        $this->seed();
        $this->getJson('/api/v1/packages/exotic-rolling-detail-session')
            ->assertOk()
            ->assertJsonPath('data.slug', 'exotic-rolling-detail-session');

        Package::where('slug', 'exotic-rolling-detail-session')->update(['is_active' => false]);
        $this->getJson('/api/v1/packages/exotic-rolling-detail-session')
            ->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_admin_can_create_update_delete_package(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->first();
        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/v1/admin/packages', [
            'title' => 'Test Package',
            'category' => 'automotive',
            'description' => 'Test description',
            'base_price' => 100,
            'deposit_percent' => 30,
            'duration_minutes' => 60,
            'included_photos' => 10,
            'turnaround_days' => 3,
            'cover_image_path' => 'images/packages/test.jpg',
            'is_featured' => false,
            'is_active' => true,
        ])->assertCreated();

        $id = $created->json('data.id');

        $this->postJson("/api/v1/admin/packages/{$id}", ['base_price' => 150])
            ->assertOk()
            ->assertJsonPath('data.base_price', 150);

        $this->deleteJson("/api/v1/admin/packages/{$id}")
            ->assertOk()
            ->assertJsonPath('message', 'Package deleted.');
    }

    public function test_client_cannot_use_admin_package_routes(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/admin/packages', [])->assertForbidden();
        $this->getJson('/api/v1/admin/packages')->assertForbidden();
    }

    public function test_package_with_historical_booking_is_archived_not_deleted(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();
        $package = Package::first();

        Booking::create([
            'reference_code' => 'BK-T-'.Str::upper(Str::random(6)),
            'client_id' => $client->id,
            'package_id' => $package->id,
            'shoot_date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:30:00',
            'location_address' => 'Old location',
            'subject_details' => ['make' => 'Test'],
            'status' => 'cancelled',
        ]);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/admin/packages/{$package->id}")
            ->assertOk();

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'is_active' => false,
        ]);
    }
}