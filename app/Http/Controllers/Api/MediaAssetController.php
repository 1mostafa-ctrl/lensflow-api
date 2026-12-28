<?php
// File purpose: handles admin proof uploads, client selection, unlock, and gated downloads.

namespace App\Http\Controllers\Api; // Namespace.

use App\Enums\ErrorCode; // Canonical machine codes.
use App\Http\Controllers\Controller; // Base controller.
use App\Http\Resources\MediaAssetResource; // Media JSON.
use App\Http\Responses\ApiResponse; // Response wrapper.
use App\Models\Booking; // Booking model.
use App\Models\MediaAsset; // MediaAsset model.
use App\Services\BookingSchedulerService; // Status transitions.
use App\Services\MediaProcessingService; // Upload/watermark logic.
use Illuminate\Http\JsonResponse; // Return type.
use Illuminate\Http\Request; // Request type.
use Illuminate\Support\Facades\Storage; // For streaming downloads.
use Symfony\Component\HttpFoundation\StreamedResponse; // Return type for downloads.

class MediaAssetController extends Controller // Media endpoints.
{
    public function __construct( // Inject both services.
        private readonly MediaProcessingService $mediaService, // Handles upload/watermark/delete.
        private readonly BookingSchedulerService $scheduler // Handles status changes.
    ) {}

    public function upload(Request $request, int $bookingId): JsonResponse // POST /admin/bookings/{id}/media.
    {
        $booking = Booking::findOrFail($bookingId); // Find the booking.

        $request->validate([ // Validate upload request.
            'files' => ['required', 'array', 'min:1'], // At least one file.
            'files.*' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'], // Each file image ≤ 10 MB.
            'titles' => ['nullable', 'array'], // Optional parallel titles array.
            'titles.*' => ['nullable', 'string', 'max:180'], // Each title string.
        ]);

        $existingCount = $booking->mediaAssets()->count(); // Current asset count for sort_order continuation.
        $created = []; // Collect created assets.
        $i = 0; // Loop index.

        foreach ($request->file('files') as $index => $file) { // Loop over uploaded files.
            $title = $request->input("titles.{$index}"); // Matching title if provided.
            $created[] = $this->mediaService->storeUpload($booking, $file, $title, $existingCount + $i); // Process + save.
            $i++; // Increment index.
        }

        // Auto-advance status shoot_completed → proofs_ready if applicable
        if ($booking->status === 'shoot_completed') { // If shoot was completed...
            $this->scheduler->transitionStatus($booking, 'proofs_ready', $request->user(), 'Proof gallery uploaded.'); // ...move to proofs_ready.
        }

        return ApiResponse::success(MediaAssetResource::collection(collect($created)), 'Media uploaded and watermarked.', 201); // Return created assets.
    }

    public function index(Request $request, int $bookingId): JsonResponse // GET /bookings/{id}/media.
    {
        $booking = Booking::with(['package', 'mediaAssets', 'invoice'])->findOrFail($bookingId); // Load booking + relations.

        $this->authorize('view', $booking); // Owner or admin only.

        $selectedCount = $booking->mediaAssets->where('is_selected_by_client', true)->count(); // Count client picks so far.

        return ApiResponse::success([ // Return gallery payload.
            'booking_id' => $booking->id, // Booking ID.
            'booking_status' => $booking->status, // Current status.
            'included_photos' => (int) $booking->package->included_photos, // Allowed selection cap.
            'selected_count' => $selectedCount, // Picks used so far.
            'assets' => MediaAssetResource::collection($booking->mediaAssets), // Gallery items.
        ], 'Proof gallery retrieved.');
    }

    public function select(Request $request, int $assetId): JsonResponse // PATCH /media/{assetId}/select.
    {
        $asset = MediaAsset::with('booking.package')->findOrFail($assetId); // Load asset + booking + package.

        $this->authorize('select', $asset); // Owner + proofs_ready only.

        $data = $request->validate([ // Validate selection payload.
            'is_selected_by_client' => ['required', 'boolean'], // True to select, false to unselect.
            'client_retouch_note' => ['nullable', 'string', 'max:500'], // Optional note.
        ]);

        $booking = $asset->booking; // Shortcut to booking.

        if ($data['is_selected_by_client'] && !$asset->is_selected_by_client) { // If trying to select a previously unselected photo...
            $selectedCount = $booking->mediaAssets()->where('is_selected_by_client', true)->count(); // Current selected total.

            if ($selectedCount >= $booking->package->included_photos) { // If cap reached...
                return ApiResponse::error( // ...block selection.
                    'Selection limit reached. Your package includes '.$booking->package->included_photos.' photos.',
                    422,
                    null,
                    ErrorCode::MediaSelectionLimit->value,
                );
            }
        }

        $asset->update([ // Save selection + note.
            'is_selected_by_client' => $data['is_selected_by_client'], // New flag.
            'client_retouch_note' => $data['client_retouch_note'] ?? $asset->client_retouch_note, // Keep old note if not supplied.
        ]);

        return ApiResponse::success(new MediaAssetResource($asset->fresh()), 'Selection updated.'); // Return updated asset.
    }

    public function submitSelection(Request $request, int $bookingId): JsonResponse // POST /bookings/{id}/media/submit-selection.
    {
        $booking = Booking::with(['package', 'mediaAssets', 'invoice'])->findOrFail($bookingId); // Load booking + relations.

        $this->authorize('view', $booking); // Must be owner or admin.

        if ($booking->client_id !== $request->user()->id) { // Only the client owner can submit picks.
            return ApiResponse::error('Only the booking owner can submit selections.', 403, null, ErrorCode::Forbidden->value); // Block others.
        }

        if ($booking->status !== 'proofs_ready') { // Must be in proofing stage.
            return ApiResponse::error('Selections can only be submitted when proofs are ready.', 422, null, ErrorCode::MediaNotReady->value); // Block.
        }

        $selectedCount = $booking->mediaAssets->where('is_selected_by_client', true)->count(); // Count selected.

        if ($selectedCount < 1) { // Must pick at least one photo.
            return ApiResponse::error('Please select at least one photo before submitting.', 422, null, ErrorCode::MediaSelectionInvalid->value); // Block.
        }

        $updated = $this->scheduler->transitionStatus($booking, 'client_selected', $request->user(), "Client selected {$selectedCount} photos."); // Advance status.

        return ApiResponse::success([ // Return confirmation.
            'booking' => new \App\Http\Resources\BookingResource($updated), // Updated booking.
            'selected_count' => $selectedCount, // Total picked.
        ], 'Selection submitted. High-resolution download will unlock once payment is complete.');
    }

    public function unlock(Request $request, int $bookingId): JsonResponse // PATCH /admin/bookings/{id}/media/unlock.
    {
        $booking = Booking::findOrFail($bookingId); // Find booking.

        $data = $request->validate([ // Validate unlock scope.
            'all' => ['nullable', 'boolean'], // True = unlock every asset, false = only client-selected ones.
        ]);

        $unlockAll = (bool) ($data['all'] ?? false); // Default: only selected assets.

        $query = $booking->mediaAssets(); // Start query.

        if (!$unlockAll) { // If only selected...
            $query->where('is_selected_by_client', true); // ...filter to selected.
        }

        $count = $query->update(['is_unlocked_for_download' => true]); // Flip unlock flag in one query.

        return ApiResponse::success(['unlocked_count' => $count], 'Downloads unlocked.'); // Return how many unlocked.
    }

    public function destroy(Request $request, int $assetId): JsonResponse // DELETE /admin/media/{assetId}.
    {
        $asset = MediaAsset::findOrFail($assetId); // Find asset.

        $this->authorize('delete', $asset); // Admin only.

        $this->mediaService->deleteAsset($asset); // Delete files + DB row.

        return ApiResponse::success(null, 'Media asset deleted.'); // Confirm.
    }

    public function download(Request $request, int $assetId): StreamedResponse|JsonResponse // GET /media/{assetId}/download.
    {
        $asset = MediaAsset::with('booking')->findOrFail($assetId); // Load asset + booking.

        $this->authorize('download', $asset); // Policy checks: owner (or admin) AND unlocked.

        $disk = Storage::disk('local'); // Private disk for originals.

        if (!$disk->exists($asset->original_path)) { // Missing file?
            return ApiResponse::error('Original file not found on storage.', 404, null, ErrorCode::MediaNotFoundOnDisk->value); // Return 404.
        }

        $filename = basename($asset->original_path); // Download filename.

        return $disk->download($asset->original_path, $filename, [ // Stream the private file to the client.
            'Content-Type' => 'application/octet-stream', // Force download rather than inline.
        ]);
    }
}