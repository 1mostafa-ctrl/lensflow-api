<?php
// File purpose: stores hashed 6-digit OTP codes for registration and password reset.

namespace App\Models; // Lives in the App\Models namespace.

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory support.
use Illuminate\Database\Eloquent\Model; // Base Eloquent model.

class OtpCode extends Model // Our OTP model.
{
    use HasFactory; // Enable factories.

    protected $fillable = [ // Fields allowed to be mass-assigned.
        'email',       // Email the code was sent to.
        'code_hash',   // Hashed OTP code.
        'purpose',     // registration / password_reset.
        'payload',     // Pending registration data (JSON).
        'attempts',    // Failed verification attempts.
        'expires_at',  // Expiry timestamp.
    ];

    protected function casts(): array // Type casts.
    {
        return [
            'payload' => 'array',       // JSON column decoded to array.
            'expires_at' => 'datetime', // Return as Carbon datetime.
        ];
    }

    public function isExpired(): bool // True if the OTP is past its expiry time.
    {
        return $this->expires_at->isPast(); // Compare expires_at to now.
    }
}