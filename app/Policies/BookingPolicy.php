<?php
// File purpose: controls who can view or cancel a booking.

namespace App\Policies; // Policies live in App\Policies.

use App\Models\Booking; // Booking model being authorized.
use App\Models\User; // User performing the action.
use Illuminate\Support\Carbon; // Carbon for date math.

class BookingPolicy // Authorization rules for bookings.
{
    public function view(User $user, Booking $booking): bool // Can this user view the booking?
    {
        return $user->isAdmin() || $booking->client_id === $user->id; // Admin OR the booking's owner.
    }

    public function cancel(User $user, Booking $booking): bool // Can this user cancel the booking?
    {
        if ($user->isAdmin()) { // Admins can cancel any booking.
            return true; // Allowed.
        }

        if ($booking->client_id !== $user->id) { // Client trying to cancel someone else's booking?
            return false; // Denied.
        }

        if (!in_array($booking->status, ['requested', 'confirmed'], true)) { // Only requested or confirmed can be cancelled.
            return false; // Denied.
        }

        // Require >48 hours notice before the shoot date/time
        $shootStart = Carbon::parse($booking->shoot_date->toDateString().' '.$booking->start_time); // Combine date + start time.

        return $shootStart->diffInHours(now(), false) <= -48; // Negative diff = future; <= -48 means at least 48h away.
    }
}