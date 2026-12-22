<?php
// File purpose: handles availability, client bookings, and admin booking management.

namespace App\Http\Controllers\Api; // Namespace for API controllers.

use App\Http\Controllers\Controller; // Base controller.
use App\Http\Requests\CancelBookingRequest; // Validation for cancelling a booking.
use App\Http\Requests\StoreBookingRequest; // Validation for creating a booking.
use App\Http\Requests\UpdateBookingStatusRequest; // Validation for admin status transitions.
use App\Http\Resources\BookingResource; // Converts Booking model to JSON.
use App\Http\Responses\ApiResponse; // Standard JSON response helper.
use App\Mail\BookingStatusUpdatedMail; // Email sent when status changes.
use App\Models\Booking; // Booking model.
use App\Models\Package; // Package model.
use App\Services\BookingSchedulerService; // Scheduling logic (overlap checks, transitions).
use Illuminate\Http\JsonResponse; // Return type hint.
use Illuminate\Http\Request; // Request type hint.
use Illuminate\Support\Facades\Log; // Logger for non-fatal errors.
use Illuminate\Support\Facades\Mail; // Mail facade for sending emails.

class BookingController extends Controller // Endpoints related to bookings.
{
    public function __construct(private readonly BookingSchedulerService $scheduler) {} // Inject scheduler service.

    public function availability(Request $request): JsonResponse // GET /bookings/availability.
    {
        $data = $request->validate([ // Validate query params.
            'date' => ['required', 'date'], // Shoot date required.
            'package_id' => ['nullable', 'integer', 'exists:packages,id'], // Optional package to know duration.
        ]);

        $date = $data['date']; // Requested date.
        $booked = $this->scheduler->bookedWindows($date); // Existing booked windows for that date.

        $slots = []; // Holds computed open slots.
        if (!empty($data['package_id'])) { // Only compute open slots if a package was provided.
            $package = Package::findOrFail($data['package_id']); // Load package to get duration.
            $duration = (int) $package->duration_minutes + BookingSchedulerService::BUFFER_MINUTES; // Total block minutes including buffer.
            $cursor = strtotime($date.' 09:00:00'); // Start at 9 AM.
            $endLimit = strtotime($date.' 18:00:00'); // End at 6 PM.

            while ($cursor + $duration * 60 <= $endLimit) { // While the slot fits before 18:00.
                $slotStart = date('H:i', $cursor); // HH:MM start.
                $slotEnd = date('H:i', $cursor + $duration * 60); // HH:MM end.

                $conflicts = false; // Assume slot is free.
                foreach ($booked as $window) { // Check against already-booked windows.
                    if ($slotStart < $window['end_time'] && $slotEnd > $window['start_time']) { // Overlap test.
                        $conflicts = true; // Mark conflict.
                        break; // Stop checking further.
                    }
                }

                if (!$conflicts) { // If no conflict...
                    $slots[] = ['start_time' => $slotStart, 'end_time' => $slotEnd]; // ...add as open slot.
                }

                $cursor += 60 * 60; // Move to next hour.
            }
        }

        return ApiResponse::success([ // Return availability data.
            'date' => $date, // Requested date.
            'booked_windows' => $booked, // Already taken time ranges.
            'open_slots' => $slots, // Suggested free slots.
        ], 'Availability retrieved.');
    }

    public function store(StoreBookingRequest $request): JsonResponse // POST /bookings.
    {
        $booking = $this->scheduler->createBooking($request->user(), $request->validated()); // Create booking + log + invoice.

        return ApiResponse::success(new BookingResource($booking), 'Booking request submitted.', 201); // 201 Created.
    }

    public function myBookings(Request $request): JsonResponse // GET /bookings/my.
    {
        $query = Booking::where('client_id', $request->user()->id) // Only own bookings.
            ->with(['package', 'invoice']); // Eager load package + invoice.

        if ($request->filled('status')) { // Optional status filter.
            $query->where('status', $request->query('status')); // Apply filter.
        }

        $bookings = $query->orderByDesc('created_at')->get(); // Newest first.

        return ApiResponse::success(BookingResource::collection($bookings), 'Bookings retrieved.'); // Return list.
    }

    public function showMyBooking(Request $request, int $id): JsonResponse // GET /bookings/my/{id}.
    {
        $booking = Booking::with(['package', 'invoice', 'statusLogs.changedBy'])->findOrFail($id); // Load booking + relations.

        $this->authorize('view', $booking); // Use BookingPolicy (owner or admin).

        return ApiResponse::success(new BookingResource($booking), 'Booking retrieved.'); // Return booking.
    }

    public function cancelMyBooking(CancelBookingRequest $request, int $id): JsonResponse // PATCH /bookings/my/{id}/cancel.
    {
        $booking = Booking::findOrFail($id); // Find booking.

        $this->authorize('cancel', $booking); // Check 48h notice + status policy.

        $updated = $this->scheduler->transitionStatus($booking, 'cancelled', $request->user(), $request->validated('comment')); // Transition to cancelled.

        return ApiResponse::success(new BookingResource($updated), 'Booking cancelled.'); // Return updated booking.
    }

    public function adminIndex(Request $request): JsonResponse // GET /admin/bookings.
    {
        $query = Booking::with(['client', 'package', 'invoice']); // Load relations for admin table.

        if ($request->filled('status')) { // Filter by status.
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('category')) { // Filter by package category.
            $query->whereHas('package', fn ($q) => $q->where('category', $request->query('category')));
        }

        if ($request->filled('from')) { // Filter from date.
            $query->whereDate('shoot_date', '>=', $request->query('from'));
        }

        if ($request->filled('to')) { // Filter to date.
            $query->whereDate('shoot_date', '<=', $request->query('to'));
        }

        if ($request->filled('search')) { // Free text search.
            $term = '%'.$request->query('search').'%'; // LIKE pattern.
            $query->where(function ($q) use ($term) { // Group OR conditions.
                $q->where('reference_code', 'like', $term) // Match reference code...
                    ->orWhereHas('client', fn ($cq) => // ...or client name/email.
                        $cq->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        $bookings = $query->orderByDesc('shoot_date')->orderBy('start_time')->paginate(15); // Paginated list.

        return ApiResponse::success([ // Return paginated payload.
            'items' => BookingResource::collection($bookings->items()), // Current page.
            'meta' => [ // Pagination info.
                'current_page' => $bookings->currentPage(), // Current page number.
                'last_page' => $bookings->lastPage(), // Total pages.
                'per_page' => $bookings->perPage(), // Items per page.
                'total' => $bookings->total(), // Total matching bookings.
            ],
        ], 'All bookings retrieved.');
    }

    public function adminShow(int $id): JsonResponse // GET /admin/bookings/{id} — full booking + relations.
    {
        $booking = Booking::with([ // Eager load everything the admin detail page shows.
            'client', // Client user info.
            'package', // Package details.
            'invoice', // Invoice.
            'statusLogs.changedBy', // Audit timeline + who made each change.
            'mediaAssets', // Proof gallery.
        ])->findOrFail($id); // 404 if not found.

        return ApiResponse::success(new BookingResource($booking), 'Booking retrieved.'); // Return booking.
    }

    public function adminUpdateStatus(UpdateBookingStatusRequest $request, int $id): JsonResponse // PATCH /admin/bookings/{id}/status.
    {
        $booking = Booking::with('client')->findOrFail($id); // Find booking + load client for the email.

        $oldStatus = $booking->status; // Remember previous status for the email.

        $updated = $this->scheduler->transitionStatus( // Apply transition (validates + logs + overlap locks).
            $booking,
            $request->validated('status'), // Target status.
            $request->user(), // Admin actor.
            $request->validated('comment') // Optional comment.
        );

        if ($updated->client?->email) { // Client has an email address?
            try { // Protect the response from mail server outages.
                Mail::to($updated->client->email)->send(new BookingStatusUpdatedMail($updated, $oldStatus)); // Send status email.
            } catch (\Throwable $e) { // Mail server down or misconfigured?
                Log::error('BookingStatusUpdatedMail failed: '.$e->getMessage(), [ // Log the error instead of failing the request.
                    'booking_id' => $updated->id, // Context for debugging.
                    'email' => $updated->client->email, // Target address.
                ]);
            }
        }

        return ApiResponse::success(new BookingResource($updated), 'Booking status updated.'); // Return updated booking.
    }
}