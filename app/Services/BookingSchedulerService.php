<?php
// File purpose: handles booking creation, overlap checks, status transitions, and invoices.

namespace App\Services; // Lives in App\Services.

use App\Models\Booking; // Booking model.
use App\Models\BookingStatusLog; // Audit log model.
use App\Models\Invoice; // Invoice model.
use App\Models\Package; // Package model.
use App\Models\User; // User model.
use Illuminate\Support\Carbon; // Carbon for time calculations.
use Illuminate\Support\Facades\DB; // DB facade for transactions.
use Illuminate\Validation\ValidationException; // Throws 422 with custom errors.
use Symfony\Component\HttpKernel\Exception\ConflictHttpException; // Throws 409 for schedule conflicts.

class BookingSchedulerService // Core scheduling logic.
{
    public const BUFFER_MINUTES = 30; // Buffer added after shoot duration.

    public const ALLOWED_TRANSITIONS = [ // Valid status changes.
        'requested' => ['confirmed', 'cancelled'], // From requested → confirmed or cancelled.
        'confirmed' => ['shoot_completed', 'cancelled'], // From confirmed → shoot_completed or cancelled.
        'shoot_completed' => ['proofs_ready'], // From shoot_completed → proofs_ready.
        'proofs_ready' => ['client_selected'], // From proofs_ready → client_selected.
        'client_selected' => ['delivered'], // From client_selected → delivered.
        'delivered' => [], // Final state.
        'cancelled' => [], // Final state.
    ];

    public function calculateEndTime(string $startTime, int $durationMinutes): string // Returns end time string H:i:s.
    {
        $start = Carbon::createFromFormat('H:i:s', strlen($startTime) === 5 ? $startTime.':00' : $startTime); // Parse start time safely.
        $start->addMinutes($durationMinutes + self::BUFFER_MINUTES); // Add duration + buffer.

        return $start->format('H:i:s'); // Return HH:MM:SS string for MySQL TIME column.
    }

    public function findOverlap(string $shootDate, string $startTime, string $endTime, ?int $ignoreId = null, array $excludeStatuses = []): ?Booking // Finds conflicting booking.
    {
        return Booking::whereDate('shoot_date', $shootDate) // Same date (whereDate works in SQLite + MySQL).
            ->where('status', '!=', 'cancelled') // ...ignoring cancelled bookings...
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId)) // ...excluding a specific booking (for re-checks)...
            ->when(count($excludeStatuses) > 0, fn ($q) => $q->whereNotIn('status', $excludeStatuses)) // ...optionally excluding statuses (e.g. pending requests on confirm).
            ->where(function ($q) use ($startTime, $endTime) { // Overlap condition:
                $q->where('start_time', '<', $endTime) // Existing starts before new ends...
                  ->where('end_time', '>', $startTime); // ...AND existing ends after new starts.
            })
            ->lockForUpdate() // Row lock inside transaction to prevent race conditions.
            ->first(); // First conflict or null.
    }

    public function createBooking(User $client, array $data): Booking // Creates booking + log + invoice in a transaction.
    {
        return DB::transaction(function () use ($client, $data) { // Wrap everything in a DB transaction.
            $package = Package::findOrFail($data['package_id']); // Load the chosen package.

            $startTime = strlen($data['start_time']) === 5 ? $data['start_time'].':00' : $data['start_time']; // Normalize to HH:MM:SS.
            $endTime = $this->calculateEndTime($startTime, (int) $package->duration_minutes); // Compute end time with buffer.

            $overlap = $this->findOverlap($data['shoot_date'], $startTime, $endTime); // Check for conflicts.

            if ($overlap) { // If conflict exists...
                throw new ConflictHttpException('The selected date/time overlaps with an existing booking.'); // 409 Conflict.
            }

            $referenceCode = $this->generateReferenceCode(); // Generate BK-YYYY-XXXX.

            $booking = Booking::create([ // Create the booking row.
                'reference_code' => $referenceCode, // Human-readable code.
                'client_id' => $client->id, // Owner.
                'package_id' => $package->id, // Package.
                'shoot_date' => $data['shoot_date'], // Shoot date.
                'start_time' => $startTime, // Start time.
                'end_time' => $endTime, // End time (with buffer).
                'location_address' => $data['location_address'], // Address.
                'subject_details' => $data['subject_details'], // JSON metadata.
                'status' => 'requested', // Initial status.
                'client_notes' => $data['client_notes'] ?? null, // Optional notes.
            ]);

            BookingStatusLog::create([ // Log initial status creation.
                'booking_id' => $booking->id, // Link to booking.
                'from_status' => null, // No previous status.
                'to_status' => 'requested', // New status.
                'changed_by' => $client->id, // Client triggered it.
                'comment' => 'Booking request submitted by client.', // Audit note.
            ]);

            $depositAmount = round($package->base_price * ($package->deposit_percent / 100), 2); // Calculate deposit.

            Invoice::create([ // Create the initial invoice automatically.
                'invoice_number' => $this->generateInvoiceNumber(), // INV-YYYY-XXXX.
                'booking_id' => $booking->id, // Link to booking.
                'subtotal' => $package->base_price, // Package price.
                'discount_amount' => 0, // No discount yet.
                'total_amount' => $package->base_price, // Total = package price.
                'deposit_amount' => $depositAmount, // Deposit portion.
                'payment_method' => 'stripe', // Default intent.
                'payment_status' => 'unpaid', // Starts unpaid.
                'due_date' => Carbon::parse($data['shoot_date'])->subDays(2)->toDateString(), // Due 2 days before shoot.
            ]);

            return $booking->load(['package', 'invoice', 'statusLogs']); // Return with relations loaded.
        });
    }

    public function transitionStatus(Booking $booking, string $toStatus, User $actor, ?string $comment = null): Booking // Changes status safely.
    {
        if (!in_array($toStatus, self::ALLOWED_TRANSITIONS[$booking->status] ?? [], true)) { // Check transition is allowed.
            throw ValidationException::withMessages([ // If invalid transition → 422.
                'status' => ["Cannot transition from '{$booking->status}' to '{$toStatus}'."],
            ]);
        }

        return DB::transaction(function () use ($booking, $toStatus, $actor, $comment) { // Transaction around status update.
            if ($toStatus === 'confirmed') { // If confirming a booking...
                $overlap = $this->findOverlap( // ...re-check overlap with row lock...
                    $booking->shoot_date->toDateString(), // Same date...
                    $booking->start_time, // Same start...
                    $booking->end_time, // Same end...
                    $booking->id, // Ignore this booking itself.
                    ['requested'] // Ignore other pending requests — only confirmed/active bookings block a slot.
                );

                if ($overlap) { // Another confirmed booking overlaps?
                    throw new ConflictHttpException('Another booking already occupies this time slot.'); // 409 Conflict.
                }
            }

            $fromStatus = $booking->status; // Remember previous status for log.

            $booking->update(['status' => $toStatus]); // Apply new status.

            BookingStatusLog::create([ // Write immutable audit log.
                'booking_id' => $booking->id, // Link to booking.
                'from_status' => $fromStatus, // Previous.
                'to_status' => $toStatus, // New.
                'changed_by' => $actor->id, // Admin/client who did it.
                'comment' => $comment, // Optional note.
            ]);

            return $booking->fresh(['package', 'client', 'invoice', 'statusLogs']); // Return refreshed booking.
        });
    }

    public function bookedWindows(string $shootDate): array // Returns booked time ranges for a date.
    {
        return Booking::whereDate('shoot_date', $shootDate) // Bookings on that date (whereDate works in SQLite + MySQL).
            ->where('status', '!=', 'cancelled') // ...not cancelled...
            ->orderBy('start_time') // ...earliest first...
            ->get(['start_time', 'end_time']) // ...only times needed...
            ->map(fn ($b) => [ // ...formatted array.
                'start_time' => substr($b->start_time, 0, 5), // HH:MM.
                'end_time' => substr($b->end_time, 0, 5), // HH:MM.
            ])
            ->all(); // Plain PHP array.
    }

    private function generateReferenceCode(): string // Generates unique BK-YYYY-XXXX code.
    {
        $year = now()->year; // Current year.
        $count = Booking::whereYear('created_at', $year)->count() + 1; // Next sequence number this year.
        $code = 'BK-'.$year.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT); // Format BK-2026-0001.

        while (Booking::where('reference_code', $code)->exists()) { // Collision safety loop.
            $count++; // Increment.
            $code = 'BK-'.$year.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT); // Rebuild.
        }

        return $code; // Return unique code.
    }

    private function generateInvoiceNumber(): string // Generates unique INV-YYYY-XXXX code.
    {
        $year = now()->year; // Current year.
        $count = Invoice::whereYear('created_at', $year)->count() + 1; // Next sequence.
        $num = 'INV-'.$year.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT); // Format.

        while (Invoice::where('invoice_number', $num)->exists()) { // Collision safety loop.
            $count++; // Increment.
            $num = 'INV-'.$year.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT); // Rebuild.
        }

        return $num; // Return unique number.
    }
}