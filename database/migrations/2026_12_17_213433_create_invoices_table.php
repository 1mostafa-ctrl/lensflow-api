<?php
// File purpose: stores deposit/balance invoices linked to bookings and payment status.

use Illuminate\Database\Migrations\Migration; // Base migration class.
use Illuminate\Database\Schema\Blueprint;      // Helper to define columns.
use Illuminate\Support\Facades\Schema;         // Facade to create/drop tables.

return new class extends Migration // Anonymous migration class.
{
    public function up(): void // Runs when migrating forward.
    {
        Schema::create('invoices', function (Blueprint $table) { // Create invoices table.
            $table->id(); // Primary key.

            $table->string('invoice_number', 30)->unique(); // Human-readable invoice code.

            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); // Linked booking.

            $table->decimal('subtotal', 10, 2); // Price before discount.
            $table->decimal('discount_amount', 10, 2)->default(0); // Discount applied.
            $table->decimal('total_amount', 10, 2); // Final amount due.
            $table->decimal('deposit_amount', 10, 2)->default(0); // Upfront deposit portion.

            $table->enum('payment_method', ['stripe', 'bank_transfer', 'cash'])->default('stripe'); // Intended/used payment method.

            $table->enum('payment_status', ['unpaid', 'deposit_paid', 'paid', 'refunded'])->default('unpaid')->index(); // Payment state, indexed for filters.

            $table->string('stripe_payment_intent_id')->nullable(); // Stripe PaymentIntent ID once created.

            $table->date('due_date')->nullable(); // When payment is due.
            $table->timestamp('paid_at')->nullable(); // When fully paid.

            $table->timestamps(); // Adds created_at and updated_at.
        });
    }

    public function down(): void // Runs when rolling back.
    {
        Schema::dropIfExists('invoices'); // Drop invoices table if it exists.
    }
};