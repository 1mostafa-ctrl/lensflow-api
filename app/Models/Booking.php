<?php
// File purpose: represents a client's shoot booking.

namespace App\Models; // Lives in the App\Models namespace.

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory support.
use Illuminate\Database\Eloquent\Model; // Base Eloquent model.

class Booking extends Model // Our Booking model.
{
    use HasFactory; // Enable factories.

    protected $fillable = [ // Fields allowed to be mass-assigned.
        'reference_code',   // Human-readable code (BK-2026-0142).
        'client_id',        // Owner user ID.
        'package_id',       // Selected package ID.
        'shoot_date',       // Calendar date of the shoot.
        'start_time',       // Scheduled start time.
        'end_time',         // Calculated end time.
        'location_address', // Shoot location.
        'subject_details',  // JSON metadata (vehicle/property details).
        'status',           // Current workflow status.
        'client_notes',     // Client's notes / shot list.
        'admin_notes',      // Internal studio notes.
    ];

    protected function casts(): array // Type casts.
    {
        return [
            'shoot_date' => 'date',        // Return shoot_date as a Carbon date object.
            'subject_details' => 'array',  // JSON column decoded to PHP array.
        ];
    }

    public function client() // The user who owns this booking.
    {
        return $this->belongsTo(User::class, 'client_id'); // bookings.client_id → users.id.
    }

    public function package() // The package booked.
    {
        return $this->belongsTo(Package::class); // bookings.package_id → packages.id.
    }

    public function statusLogs() // Audit log of status changes.
    {
        return $this->hasMany(BookingStatusLog::class)->orderBy('created_at'); // Oldest first.
    }

    public function mediaAssets() // Proof gallery files for this booking.
    {
        return $this->hasMany(MediaAsset::class)->orderBy('sort_order'); // Sorted by manual order.
    }

    public function invoice() // Invoice associated with this booking (one).
    {
        return $this->hasOne(Invoice::class); // bookings.id → invoices.booking_id.
    }
}