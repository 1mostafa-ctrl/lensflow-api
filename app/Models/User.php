<?php
// File purpose: represents a user (admin or client) and their relationships.

namespace App\Models; // This model lives in the App\Models namespace.

use Illuminate\Database\Eloquent\Factories\HasFactory; // Provides factory() for seeders/tests.
use Illuminate\Foundation\Auth\User as Authenticatable; // Base class Laravel uses for auth users.
use Illuminate\Notifications\Notifiable; // Adds ->notify() for sending notifications.
use Laravel\Sanctum\HasApiTokens; // Adds createToken() for API bearer tokens.

class User extends Authenticatable // Our User model extends Laravel's auth base class.
{
    use HasFactory;   // Enable model factories (used in tests/seeders).
    use Notifiable;   // Allow sending notifications/emails to users.
    use HasApiTokens; // Allow issuing/revoking Sanctum API tokens.

    protected $fillable = [ // Fields allowed to be mass-assigned from requests.
        'name',              // Full name / dealership / agency name.
        'email',             // Login email.
        'email_verified_at', // When email was verified (needed so OTP verify can set it).
        'password',          // Hashed password (auto-hashed by cast below).
        'phone',             // Optional phone number.
        'company_name',      // Optional company / dealership / brokerage name.
        'avatar_path',       // Optional profile picture path.
        'role',              // 'admin' or 'client'.
    ];

    protected $hidden = [ // Fields hidden from JSON output.
        'password',       // Never expose the password hash.
        'remember_token', // Internal Laravel token.
    ];

    protected function casts(): array // Column type casts.
    {
        return [
            'email_verified_at' => 'datetime', // Return as Carbon date object.
            'password' => 'hashed',            // Automatically hash assigned passwords.
        ];
    }

    public function isAdmin(): bool // True if this user is an admin.
    {
        return $this->role === 'admin'; // Compare role string.
    }

    public function isClient(): bool // True if this user is a client.
    {
        return $this->role === 'client'; // Compare role string.
    }

    public function bookings() // A client has many bookings.
    {
        return $this->hasMany(Booking::class, 'client_id'); // bookings.client_id → users.id.
    }

    public function statusChanges() // Status changes performed by this user (admin).
    {
        return $this->hasMany(BookingStatusLog::class, 'changed_by'); // booking_status_logs.changed_by → users.id.
    }
}