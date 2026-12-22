<?php
// File purpose: immutable audit log entry for a booking status transition.

namespace App\Models; // Lives in the App\Models namespace.

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory support.
use Illuminate\Database\Eloquent\Model; // Base Eloquent model.

class BookingStatusLog extends Model // Our log model.
{
    use HasFactory; // Enable factories.

    // This table only stores created_at (no updated_at) — disable updated_at.
    const UPDATED_AT = null; // Tell Eloquent there is no updated_at column.

    protected $fillable = [ // Fields allowed to be mass-assigned.
        'booking_id',  // Booking this log belongs to.
        'from_status', // Previous status (nullable for first entry).
        'to_status',   // New status.
        'changed_by',  // User who made the change.
        'comment',     // Optional note explaining the change.
    ];

    public function booking() // The booking this log belongs to.
    {
        return $this->belongsTo(Booking::class); // booking_status_logs.booking_id → bookings.id.
    }

    public function changedBy() // The user who changed the status.
    {
        return $this->belongsTo(User::class, 'changed_by'); // booking_status_logs.changed_by → users.id.
    }
}