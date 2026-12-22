<?php
// File purpose: converts a MediaAsset model into JSON with preview URL and lock state.

namespace App\Http\Resources; // Resources namespace.

use Illuminate\Http\Request; // Type hint.
use Illuminate\Http\Resources\Json\JsonResource; // Base resource.

class MediaAssetResource extends JsonResource // MediaAsset JSON transformer.
{
    public function toArray(Request $request): array // Returns array.
    {
        return [ // Fields exposed to frontend.
            'id' => $this->id, // Asset ID.
            'booking_id' => $this->booking_id, // Parent booking ID.
            'title' => $this->title, // Label/title.
            'preview_url' => $this->preview_path ? asset('storage/'.$this->preview_path) : null, // Public URL to watermarked preview.
            'file_size_bytes' => (int) $this->file_size_bytes, // Original file size.
            'is_selected_by_client' => (bool) $this->is_selected_by_client, // Selected flag.
            'client_retouch_note' => $this->client_retouch_note, // Retouch note.
            'is_unlocked_for_download' => (bool) $this->is_unlocked_for_download, // Download unlocked flag.
            'sort_order' => (int) $this->sort_order, // Gallery sort order.
            'download_url' => $this->is_unlocked_for_download ? url("/api/v1/media/{$this->id}/download") : null, // Download endpoint only when unlocked.
        ];
    }
}