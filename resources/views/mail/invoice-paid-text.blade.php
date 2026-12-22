{{-- File purpose: plain-text email sent when an invoice is fully paid. --}}
Hello {{ $invoice->booking?->client?->name ?? 'Client' }},

We received your payment for invoice {{ $invoice->invoice_number }}
(Booking: {{ $invoice->booking?->reference_code }}).

Amount paid: {{ number_format((float) $invoice->total_amount, 2) }}
Your high-resolution downloads are now unlocked in your portal.

Thank you,
LensFlow Studio