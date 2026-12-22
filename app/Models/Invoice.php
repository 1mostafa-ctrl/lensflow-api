<?php
// File purpose: stores deposit/balance invoice details for a booking.

namespace App\Models; // Lives in the App\Models namespace.

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory support.
use Illuminate\Database\Eloquent\Model; // Base Eloquent model.

class Invoice extends Model // Our invoice model.
{
    use HasFactory; // Enable factories.

    protected $fillable = [ // Fields allowed to be mass-assigned.
        'invoice_number',           // Human-readable invoice code.
        'booking_id',               // Linked booking ID.
        'subtotal',                 // Amount before discount.
        'discount_amount',          // Discount applied.
        'total_amount',             // Final amount due.
        'deposit_amount',           // Deposit portion.
        'payment_method',           // stripe / bank_transfer / cash.
        'payment_status',           // unpaid / deposit_paid / paid / refunded.
        'stripe_payment_intent_id', // Stripe PaymentIntent ID.
        'due_date',                 // When payment is due.
        'paid_at',                  // When fully paid.
    ];

    protected function casts(): array // Type casts.
    {
        return [
            'subtotal' => 'decimal:2',        // Two-decimal money string.
            'discount_amount' => 'decimal:2', // Two-decimal money string.
            'total_amount' => 'decimal:2',    // Two-decimal money string.
            'deposit_amount' => 'decimal:2',  // Two-decimal money string.
            'due_date' => 'date',             // Return as Carbon date.
            'paid_at' => 'datetime',          // Return as Carbon datetime.
        ];
    }

    public function booking() // The booking this invoice belongs to.
    {
        return $this->belongsTo(Booking::class); // invoices.booking_id → bookings.id.
    }
}