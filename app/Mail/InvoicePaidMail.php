<?php
// File purpose: email sent to the client when their invoice is fully paid and downloads unlock.

namespace App\Mail; // Mail namespace.

use App\Models\Invoice; // Invoice model.
use Illuminate\Bus\Queueable; // Queue support.
use Illuminate\Mail\Mailable; // Base mailable.
use Illuminate\Mail\Mailables\Content; // Content definition.
use Illuminate\Mail\Mailables\Envelope; // Envelope definition.
use Illuminate\Queue\SerializesModels; // Model serialization.

class InvoicePaidMail extends Mailable // Payment confirmation email.
{
    use Queueable, SerializesModels; // Standard traits.

    public function __construct(public Invoice $invoice) {} // Constructor holds the paid invoice.

    public function envelope(): Envelope // Email subject.
    {
        return new Envelope(subject: 'Payment received for invoice '.$this->invoice->invoice_number); // Dynamic subject.
    }

    public function content(): Content // Email body.
    {
        return new Content(text: 'mail.invoice-paid-text'); // Uses plain-text Blade view.
    }
}