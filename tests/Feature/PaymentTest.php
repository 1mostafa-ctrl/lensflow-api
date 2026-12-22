<?php

namespace Tests\Feature;

use App\Mail\InvoicePaidMail;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\MediaAsset;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(User $client, Package $package): Booking
    {
        return Booking::create([
            'reference_code' => 'BK-P-'.Str::upper(Str::random(6)),
            'client_id' => $client->id,
            'package_id' => $package->id,
            'shoot_date' => now()->addDays(5)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:30:00',
            'location_address' => 'Test',
            'subject_details' => ['make' => 'Test'],
            'status' => 'client_selected',
        ]);
    }

    private function makeInvoice(Booking $booking, array $overrides = []): Invoice
    {
        return Invoice::create(array_merge([
            'invoice_number' => 'INV-T-'.Str::upper(Str::random(6)),
            'booking_id' => $booking->id,
            'subtotal' => 450,
            'discount_amount' => 0,
            'total_amount' => 450,
            'deposit_amount' => 135,
            'payment_method' => 'stripe',
            'payment_status' => 'unpaid',
            'due_date' => now()->addDays(3)->toDateString(),
        ], $overrides));
    }

    private function makeAsset(Booking $booking, array $overrides = []): MediaAsset
    {
        return MediaAsset::create(array_merge([
            'booking_id' => $booking->id,
            'title' => 'Asset',
            'preview_path' => 'bookings/'.$booking->id.'/previews/a.jpg',
            'original_path' => 'bookings/'.$booking->id.'/originals/a.jpg',
            'file_size_bytes' => 1000,
            'is_selected_by_client' => false,
            'is_unlocked_for_download' => false,
            'sort_order' => 0,
        ], $overrides));
    }

    public function test_admin_mark_paid_unlocks_selected_assets_and_sends_mail(): void
    {
        $this->seed();
        Mail::fake();
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, Package::first());
        $invoice = $this->makeInvoice($booking);
        $selected = $this->makeAsset($booking, ['is_selected_by_client' => true]);
        $unselected = $this->makeAsset($booking, ['sort_order' => 1]);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/admin/invoices/{$invoice->id}/mark-paid", [
            'payment_method' => 'cash',
            'status' => 'paid',
        ])->assertOk();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertTrue((bool) $selected->fresh()->is_unlocked_for_download);
        $this->assertFalse((bool) $unselected->fresh()->is_unlocked_for_download);
        Mail::assertSent(InvoicePaidMail::class);
    }

    public function test_mark_deposit_paid_does_not_unlock_when_balance_remains(): void
    {
        $this->seed();
        Mail::fake();
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, Package::first());
        $invoice = $this->makeInvoice($booking);
        $asset = $this->makeAsset($booking, ['is_selected_by_client' => true]);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/admin/invoices/{$invoice->id}/mark-paid", [
            'payment_method' => 'cash',
            'status' => 'deposit_paid',
        ])->assertOk();

        $this->assertSame('deposit_paid', $invoice->fresh()->payment_status);
        $this->assertFalse((bool) $asset->fresh()->is_unlocked_for_download);
        Mail::assertNotSent(InvoicePaidMail::class);
    }

    public function test_client_cannot_mark_invoice_paid(): void
    {
        $this->seed();
        $client = User::where('role', 'client')->first();
        $booking = $this->makeBooking($client, Package::first());
        $invoice = $this->makeInvoice($booking);

        Sanctum::actingAs($client);
        $this->patchJson("/api/v1/admin/invoices/{$invoice->id}/mark-paid", [
            'payment_method' => 'cash',
        ])->assertForbidden();
    }

    public function test_client_sees_only_own_invoices(): void
    {
        $this->seed();
        $client1 = User::where('role', 'client')->first();
        $client2 = User::create([
            'name' => 'Client Two', 'email' => 'c2@example.com',
            'password' => 'password', 'role' => 'client',
            'email_verified_at' => now(),
        ]);
        $pkg = Package::first();

        $inv1 = $this->makeInvoice($this->makeBooking($client1, $pkg));
        $this->makeInvoice($this->makeBooking($client2, $pkg));

        Sanctum::actingAs($client1);
        $res = $this->getJson('/api/v1/invoices/my')->assertOk();
        $res->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_number', $inv1->invoice_number);
    }

    public function test_stripe_intent_returns_422_when_not_configured(): void
    {
        $this->seed();
        config(['services.stripe.secret' => null]);
        $client = User::where('role', 'client')->first();
        $invoice = $this->makeInvoice($this->makeBooking($client, Package::first()));

        Sanctum::actingAs($client);
        $res = $this->postJson("/api/v1/invoices/{$invoice->id}/stripe-intent", ['type' => 'deposit']);
        $res->assertStatus(422);
        $this->assertStringContainsString('Stripe is not configured', $res->json('message'));
    }

    public function test_dashboard_is_admin_only_and_returns_kpis(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->first();
        $client = User::where('role', 'client')->first();

        Sanctum::actingAs($admin);
        $res = $this->getJson('/api/v1/admin/dashboard')->assertOk();
        $res->assertJsonStructure(['data' => [
            'kpis' => ['monthly_revenue', 'active_shoots', 'pending_proofs', 'total_clients', 'total_bookings'],
            'revenue_last_30_days',
            'bookings_last_30_days',
            'top_packages',
            'status_breakdown',
            'recent_bookings',
        ]]);
        $this->assertCount(30, $res->json('data.revenue_last_30_days'));

        Sanctum::actingAs($client);
        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }
}