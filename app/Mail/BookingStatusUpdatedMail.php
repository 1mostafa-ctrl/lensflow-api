<?php
// File purpose: sends an email to the client when their booking status changes.

namespace App\Mail; // Namespace.

use App\Models\Booking; // Booking model.
use Illuminate\Bus\Queueable; // Queue support.
use Illuminate\Mail\Mailable; // Base mailable.
use Illuminate\Mail\Mailables\Content; // Content definition.
use Illuminate\Mail\Mailables\Envelope; // Envelope definition.
use Illuminate\Queue\SerializesModels; // Model serialization.

class BookingStatusUpdatedMail extends Mailable // Status change email.
{
    use Queueable, SerializesModels; // Standard traits.

    public function __construct(public Booking $booking, public string $oldStatus) {} // Constructor holds booking + previous status.

    public function envelope(): Envelope // Email subject.
    {
        return new Envelope( // Build envelope.
            subject: 'Booking '.$this->booking->reference_code.' is now '.$this->booking->status, // Dynamic subject.
        );
    }

    public function content(): Content // Email body.
    {
        return new Content( // Use plain text Blade view.
            text: 'mail.booking-status-text', // resources/views/mail/booking-status-text.blade.php.
        );
    }
}