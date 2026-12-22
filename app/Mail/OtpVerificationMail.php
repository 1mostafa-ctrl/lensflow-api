<?php
// File purpose: email sent to users containing their 6-digit OTP code.

namespace App\Mail; // Lives in App\Mail.

use Illuminate\Bus\Queueable;          // Allows queuing the mail later.
use Illuminate\Mail\Mailable;          // Base Mailable class.
use Illuminate\Mail\Mailables\Content; // Defines the email body.
use Illuminate\Mail\Mailables\Envelope;// Defines subject/from info.
use Illuminate\Queue\SerializesModels;// Serializes models if queued.

class OtpVerificationMail extends Mailable // Our OTP email class.
{
    use Queueable, SerializesModels; // Standard Laravel traits.

    public function __construct( // Constructor receives the code + purpose.
        public string $code,     // Plain 6-digit OTP code.
        public string $purpose   // 'registration' or 'password_reset'.
    ) {}

    public function envelope(): Envelope // Defines the email subject.
    {
        $subject = $this->purpose === 'registration' // Pick subject based on purpose...
            ? 'Verify your LensFlow account'          // ...registration subject...
            : 'Reset your LensFlow password';         // ...or password reset subject.

        return new Envelope(subject: $subject); // Return the envelope with subject.
    }

    public function content(): Content // Defines the email body.
    {
        return new Content( // Use a plain text Blade template...
            text: 'mail.otp-text', // ...located at resources/views/mail/otp-text.blade.php.
        );
    }
}