<?php
// File purpose: a single proof/photo file attached to a booking.

namespace App\Models; // Lives in the App\Models namespace.

use Illuminate\Database\Eloquent\Factories\HasFactory; // Factory support.
use Illuminate\Database\Eloquent\Model; // Base Eloquent model.

class MediaAsset extends Model // Our media asset model.
{
    use HasFactory; // Enable factories.

    protected $fillable = [ // Fields allowed to be mass-assigned.
        'booking_id',                // Booking this file belongs to.
        'title',                     // Optional caption/filename label.
        'preview_path',              // Watermarked low-res preview path.
        'original_path',             // Private high-res original path.
        'file_size_bytes',           // Original file size in bytes.
        'is_selected_by_client',     // True when client starred it.
        'client_retouch_note',       // Client's retouch note.
        'is_unlocked_for_download',  // True only after full payment.
        'sort_order',                // Manual sort order in gallery.
    ];

    protected function casts(): array // Type casts.
    {
        return [
            'is_selected_by_client' => 'boolean',    // True/false.
            'is_unlocked_for_download' => 'boolean', // True/false.
        ];
    }

    public function booking() // The booking this asset belongs to.
    {
        return $this->belongsTo(Booking::class); // media_assets.booking_id → bookings.id.
    }
}