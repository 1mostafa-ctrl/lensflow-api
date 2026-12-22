{{-- File purpose: plain-text email sent when booking status changes. --}}
Hello {{ $booking->client?->name ?? 'Client' }},

Your booking {{ $booking->reference_code }} has changed status from "{{ $oldStatus }}" to "{{ $booking->status }}".

Shoot date: {{ $booking->shoot_date->toDateString() }}
Time: {{ substr($booking->start_time, 0, 5) }} - {{ substr($booking->end_time, 0, 5) }}
Location: {{ $booking->location_address }}

Thank you,
LensFlow Studio