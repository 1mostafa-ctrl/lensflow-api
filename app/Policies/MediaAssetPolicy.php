<?php
// File purpose: controls who can view, select, delete, or download a media asset.

namespace App\Policies; // Policies namespace.

use App\Models\MediaAsset; // MediaAsset model.
use App\Models\User; // User model.

class MediaAssetPolicy // Authorization rules for media assets.
{
    public function view(User $user, MediaAsset $asset): bool // Can user view the proof?
    {
        return $user->isAdmin() || $asset->booking->client_id === $user->id; // Admin or booking owner.
    }

    public function select(User $user, MediaAsset $asset): bool // Can user toggle selection?
    {
        if ($asset->booking->client_id !== $user->id) { // Must be the booking owner.
            return false; // Denied.
        }

        return $asset->booking->status === 'proofs_ready'; // Only while gallery is in proofing stage.
    }

    public function download(User $user, MediaAsset $asset): bool // Can user download the original?
    {
        if ($user->isAdmin()) { // Admins may download for support.
            return true; // Allowed.
        }

        if ($asset->booking->client_id !== $user->id) { // Must be the owner.
            return false; // Denied.
        }

        return (bool) $asset->is_unlocked_for_download; // Must be unlocked after payment.
    }

    public function delete(User $user, MediaAsset $asset): bool // Can user delete the asset?
    {
        return $user->isAdmin(); // Only admins may delete assets.
    }
}