<?php
// File purpose: stores private originals and generates watermarked public previews using Intervention Image v4.

namespace App\Services; // Lives in App\Services.

use App\Models\Booking; // Booking model.
use App\Models\MediaAsset; // MediaAsset model.
use Illuminate\Http\UploadedFile; // Uploaded file type hint.
use Illuminate\Support\Facades\Storage; // Storage facade.
use Illuminate\Support\Str; // Str helper for random filenames.
use Intervention\Image\Alignment; // Alignment enum for text.
use Intervention\Image\Drivers\Gd\Driver as GdDriver; // GD driver class.
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver; // Imagick driver class.
use Intervention\Image\Format; // Format enum for output.
use Intervention\Image\ImageManager; // Image manager.
use Intervention\Image\Typography\FontFactory; // Font callback type.

class MediaProcessingService // Handles upload, watermarking, and deletion of media files.
{
    private ImageManager $imageManager; // Reusable image manager instance.

    public function __construct() // Constructor picks best available image driver.
    {
        $driverClass = extension_loaded('imagick') // If Imagick is installed...
            ? ImagickDriver::class // ...use Imagick (better quality)...
            : GdDriver::class; // ...otherwise use GD.

        $this->imageManager = ImageManager::usingDriver($driverClass); // v4: create manager using the chosen driver.
    }

    public function storeUpload(Booking $booking, UploadedFile $file, ?string $title = null, int $sortOrder = 0): MediaAsset // Processes one uploaded file.
    {
        $uuid = (string) Str::uuid(); // Generate a unique filename base.
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg'); // Original extension (fallback jpg).
        $safeExtension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'jpg'; // Only allow safe image extensions.

        $originalPath = "bookings/{$booking->id}/originals/{$uuid}.{$safeExtension}"; // Path inside private disk.
        Storage::disk('local')->putFileAs( // Save the original file on private disk...
            dirname($originalPath), // ...folder path...
            $file, // ...uploaded file...
            basename($originalPath) // ...filename.
        );

        $previewPath = "bookings/{$booking->id}/previews/{$uuid}.jpg"; // Path inside public disk.

        // v4: decode the uploaded file from its real filesystem path.
        $image = $this->imageManager->decodePath($file->getRealPath());

        $image->scaleDown(width: 1200); // Resize down to max 1200px wide (keeps ratio).

        $fontPath = storage_path('fonts/watermark.ttf'); // Path to our bundled watermark font.
        $x = (int) ($image->width() / 2); // Horizontal center.
        $y = (int) ($image->height() / 2); // Vertical center.
        $fontSize = max(24, (int) ($image->width() / 25)); // Compute font size BEFORE the closure (fixes undefined $image).

        $image->text('LENSFLOW PROOF', $x, $y, function (FontFactory $font) use ($fontPath, $fontSize) { // v4: draw watermark text.
            if (is_file($fontPath)) { // If the font file exists...
                $font->filepath($fontPath); // ...use it...
                $font->size($fontSize); // ...use the precomputed size...
                $font->color('ffffff'); // ...white text...
                $font->stroke('000000', 2); // ...with black outline for visibility.
            }

            $font->align(Alignment::CENTER); // Horizontally center the text around the point.
        });

        // v4: encode as JPEG (quality 75) and write it to the public disk.
        $encoded = $image->encodeUsingFormat(Format::JPEG, 75); // Positional args avoid named-argument mismatch.
        Storage::disk('public')->put($previewPath, (string) $encoded); // Save watermarked preview.

        return MediaAsset::create([ // Create the DB row for this asset.
            'booking_id' => $booking->id, // Link to booking.
            'title' => $title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), // Title or original filename without extension.
            'preview_path' => $previewPath, // Public watermarked preview path.
            'original_path' => $originalPath, // Private original path.
            'file_size_bytes' => $file->getSize() ?: 0, // Uploaded size in bytes.
            'is_selected_by_client' => false, // Not selected yet.
            'is_unlocked_for_download' => false, // Locked until payment.
            'sort_order' => $sortOrder, // Sort order in gallery.
        ]);
    }

    public function deleteAsset(MediaAsset $asset): void // Removes both files and DB row.
    {
        if ($asset->original_path && Storage::disk('local')->exists($asset->original_path)) { // Original exists?
            Storage::disk('local')->delete($asset->original_path); // Delete original.
        }

        if ($asset->preview_path && Storage::disk('public')->exists($asset->preview_path)) { // Preview exists?
            Storage::disk('public')->delete($asset->preview_path); // Delete preview.
        }

        $asset->delete(); // Delete DB row.
    }
}