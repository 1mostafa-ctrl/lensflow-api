<?php

namespace Tests\Feature;

use App\Mail\BookingStatusUpdatedMail;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(User $client, Package $package, array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'reference_code' => 'BK-T-'.Str::upper(Str::random(6)),
            'client_id' => $client->id,
            'package_id' => $package->id,
            'shoot_date' => now()->addDays(10)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:30:00',
            'location_address' => 'Test location',
            'subject_details' => ['make' => 'Test'],
            'status' => 'requested',
        ], $overrides));
    }

    public function test_client_can_create_booking_and_invoice_is_generated(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $package = Package::first();
        Sanctum::actingAs($client);

        $date = now()->addDays(5)->toDateString();
        $res = $this->postJson('/api/v1/bookings', [
            'package_id' => $package->id,
            'shoot_date' => $date,
            'start_time' => '10:00',
            'location_address' => '123 Test Track',
            'subject_details' => ['make' => 'Porsche'],
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.status', 'requested')
            ->assertJsonPath('data.end_time', '12:30');

        $this->assertStringStartsWith('BK-', $res->json('data.reference_code'));
        $this->assertDatabaseCount('invoices', 1);
        $invoice = \App\Models\Invoice::first();
        $this->assertEquals(135.0, (float) $invoice->deposit_amount);
        $this->assertEquals(450.0, (float) $invoice->total_amount);
        $this->assertDatabaseHas('booking_status_logs', ['to_status' => 'requested']);
    }

    public function test_overlapping_booking_is_rejected_with_409(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $package = Package::first();
        Sanctum::actingAs($client);
        $date = now()->addDays(5)->toDateString();

        $this->postJson('/api/v1/bookings', [
            'package_id' => $package->id,
            'shoot_date' => $date,
            'start_time' => '10:00',
            'location_address' => 'First',
            'subject_details' => ['make' => 'A'],
        ])->assertCreated();

        $res = $this->postJson('/api/v1/bookings', [
            'package_id' => $package->id,
            'shoot_date' => $date,
            'start_time' => '11:00',
            'location_address' => 'Second',
            'subject_details' => ['make' => 'B'],
        ]);
        $res->assertStatus(409);
        $this->assertStringContainsString('overlaps', $res->json('message'));
    }

    public function test_same_day_non_overlapping_booking_is_allowed(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $package = Package::first();
        Sanctum::actingAs($client);
        $date = now()->addDays(5)->toDateString();

        $this->postJson('/api/v1/bookings', [
            'package_id' => $package->id,
            'shoot_date' => $date,
            'start_time' => '10:00',
            'location_address' => 'First',
            'subject_details' => ['make' => 'A'],
        ])->assertCreated();

        $this->postJson('/api/v1/bookings', [
            'package_id' => $package->id,
            'shoot_date' => $date,
            'start_time' => '13:00',
            'location_address' => 'Second',
            'subject_details' => ['make' => 'B'],
        ])->assertCreated();
    }

    public function test_unauthenticated_access_is_rejected(): void
    {
        $this->getJson('/api/v1/bookings/my')->assertUnauthorized();
        $this->postJson('/api/v1/bookings', [])->assertUnauthorized();
    }

    public function test_client_cannot_view_or_cancel_another_clients_booking(): void
    {
        $this->seed();
        $owner = User::where('role', 'client')->first();
        $other = User::create([
            'name' => 'Other', 'email' => 'other@example.com',
            'password' => 'password', 'role' => 'client',
            'email_verified_at' => now(),
        ]);
        $booking = $this->makeBooking($owner, Package::first());

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/bookings/my/{$booking->id}")->assertForbidden();
        $this->patchJson("/api/v1/bookings/my/{$booking->id}/cancel", [])->assertForbidden();
    }

    public function test_cancel_requires_48_hours_notice_and_allowed_status(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $package = Package::first();

        $soon = $this->makeBooking($client, $package, [
            'shoot_date' => now()->addDay()->toDateString(),
            'status' => 'confirmed',
        ]);
        $far = $this->makeBooking($client, $package, [
            'shoot_date' => now()->addDays(6)->toDateString(),
            'status' => 'confirmed',
        ]);

        Sanctum::actingAs($client);
        $this->patchJson("/api/v1/bookings/my/{$soon->id}/cancel", ['comment' => 'too late'])
            ->assertForbidden();

        $this->patchJson("/api/v1/bookings/my/{$far->id}/cancel", ['comment' => 'ok'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_admin_can_transition_and_invalid_transition_is_rejected(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $admin = User::where('role', 'admin')->first();
        $booking = $this->makeBooking($client, Package::first());
        Mail::fake();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'delivered'])
            ->assertStatus(422);

        $this->patchJson("/api/v1/admin/bookings/{$booking->id}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('booking_status_logs', [
            'booking_id' => $booking->id,
            'to_status' => 'confirmed',
        ]);
        Mail::assertSent(BookingStatusUpdatedMail::class);
    }

    public function test_two_overlapping_confirmations_one_succeeds_one_conflicts(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $admin = User::where('role', 'admin')->first();
        $package = Package::first();
        $date = now()->addDays(7)->toDateString();

        $a = $this->makeBooking($client, $package, [
            'shoot_date' => $date, 'start_time' => '10:00:00', 'end_time' => '12:30:00',
        ]);
        $b = $this->makeBooking($client, $package, [
            'shoot_date' => $date, 'start_time' => '11:00:00', 'end_time' => '13:30:00',
        ]);
        Mail::fake();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/admin/bookings/{$a->id}/status", ['status' => 'confirmed'])
            ->assertOk();

        $this->patchJson("/api/v1/admin/bookings/{$b->id}/status", ['status' => 'confirmed'])
            ->assertStatus(409);
    }

    public function test_availability_reflects_booked_windows(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $package = Package::first();
        $date = now()->addDays(8)->toDateString();

        $this->makeBooking($client, $package, [
            'shoot_date' => $date, 'start_time' => '10:00:00', 'end_time' => '12:30:00', 'status' => 'confirmed',
        ]);

        $res = $this->getJson("/api/v1/bookings/availability?date={$date}&package_id={$package->id}")
            ->assertOk();

        $this->assertCount(1, $res->json('data.booked_windows'));
        $starts = collect($res->json('data.open_slots'))->pluck('start_time');
        $this->assertFalse($starts->contains('10:00'));
        $this->assertTrue($starts->contains('13:00'));
    }

    public function test_admin_can_list_and_view_booking_detail(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $admin = User::where('role', 'admin')->first();
        $booking = $this->makeBooking($client, Package::first());

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/admin/bookings?status=requested')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1);

        $this->getJson("/api/v1/admin/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('data.reference_code', $booking->reference_code);
    }
}