<?php
// File purpose: converts a User model into a safe JSON payload.

namespace App\Http\Resources; // This resource lives in the App\Http\Resources namespace.

use Illuminate\Http\Request; // Type hint for the current HTTP request.
use Illuminate\Http\Resources\Json\JsonResource; // Base resource class.

class UserResource extends JsonResource // Extends the base JsonResource.
{
    public function toArray(Request $request): array // Returns the JSON array for a User.
    {
        return [ // Fields we expose to clients — never include password or internal tokens.
            'id' => $this->id, // User ID.
            'name' => $this->name, // Name.
            'email' => $this->email, // Email.
            'phone' => $this->phone, // Optional phone.
            'company_name' => $this->company_name, // Optional company.
            'avatar_path' => $this->avatar_path, // Optional avatar path.
            'role' => $this->role, // 'admin' or 'client'.
            'email_verified_at' => $this->email_verified_at?->toISOString(), // Nullable ISO date string.
            'created_at' => $this->created_at?->toISOString(), // When the account was created.
        ];
    }
}