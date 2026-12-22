<?php
// File purpose: user profile update + admin user directory / creation.

namespace App\Http\Controllers\Api; // Namespace.

use App\Http\Controllers\Controller; // Base controller.
use App\Http\Requests\UpdateProfileRequest; // Profile update validation.
use App\Http\Resources\UserResource; // User JSON.
use App\Http\Responses\ApiResponse; // Response helper.
use App\Models\User; // User model.
use Illuminate\Http\JsonResponse; // Return type.
use Illuminate\Http\Request; // Request type.
use Illuminate\Support\Facades\Hash; // Password check.
use Illuminate\Validation\ValidationException; // For custom 422 error.

class UserController extends Controller // User endpoints.
{
    public function updateProfile(UpdateProfileRequest $request): JsonResponse // PATCH /users/profile.
    {
        $user = $request->user(); // The authenticated user.
        $data = $request->validated(); // Validated input.

        if (!empty($data['password'])) { // Password being changed?
            if (!Hash::check($data['current_password'] ?? '', $user->password)) { // Verify current password.
                throw ValidationException::withMessages([ // If wrong → 422.
                    'current_password' => ['Current password is incorrect.'],
                ]);
            }
            $user->password = $data['password']; // Assign new password (hashed by the model cast).
        }

        if (array_key_exists('name', $data)) $user->name = $data['name']; // Update name.
        if (array_key_exists('phone', $data)) $user->phone = $data['phone']; // Update phone.
        if (array_key_exists('company_name', $data)) $user->company_name = $data['company_name']; // Update company.

        $user->save(); // Persist changes.

        return ApiResponse::success(new UserResource($user->fresh()), 'Profile updated.'); // Return refreshed user.
    }

    public function adminIndex(Request $request): JsonResponse // GET /admin/users — paginated directory.
    {
        $query = User::withCount('bookings'); // Include booking count per user.

        if ($request->filled('role')) { // ?role=admin|client
            $query->where('role', $request->query('role')); // Filter by role.
        }

        if ($request->filled('search')) { // ?search=name/email/company
            $term = '%'.$request->query('search').'%'; // LIKE pattern.
            $query->where(function ($q) use ($term) { // Group OR conditions.
                $q->where('name', 'like', $term) // Match name.
                    ->orWhere('email', 'like', $term) // Or email.
                    ->orWhere('company_name', 'like', $term); // Or company name.
            });
        }

        $users = $query->orderByDesc('created_at')->paginate(15); // Newest first, paginated.

        $items = collect($users->items())->map(fn ($u) => [ // Shape each row for the table.
            'id' => $u->id, // User ID.
            'name' => $u->name, // Name.
            'email' => $u->email, // Email.
            'phone' => $u->phone, // Phone.
            'company_name' => $u->company_name, // Company.
            'role' => $u->role, // admin | client.
            'email_verified_at' => $u->email_verified_at?->toISOString(), // Verified timestamp.
            'bookings_count' => $u->bookings_count, // How many bookings.
            'created_at' => $u->created_at?->toISOString(), // Account created.
        ]);

        return ApiResponse::success([ // Return paginated payload.
            'items' => $items, // Current page rows.
            'meta' => [ // Pagination info.
                'current_page' => $users->currentPage(), // Current page number.
                'last_page' => $users->lastPage(), // Total pages.
                'per_page' => $users->perPage(), // Items per page.
                'total' => $users->total(), // Total matching rows.
            ],
        ], 'Users retrieved.');
    }

    public function adminStore(Request $request): JsonResponse // POST /admin/users — create a user directly.
    {
        $data = $request->validate([ // Validate fields.
            'name' => ['required', 'string', 'max:120'], // Required name.
            'email' => ['required', 'email', 'max:190', 'unique:users,email'], // Required, unique email.
            'password' => ['required', 'string', 'min:8'], // Required password.
            'role' => ['required', 'in:admin,client'], // Must be admin or client.
            'phone' => ['nullable', 'string', 'max:30'], // Optional phone.
            'company_name' => ['nullable', 'string', 'max:150'], // Optional company.
        ]);

        $user = User::create([ // Create user.
            'name' => $data['name'], // Name.
            'email' => strtolower($data['email']), // Normalized email.
            'password' => $data['password'], // Cast on the model hashes this.
            'role' => $data['role'], // Role.
            'phone' => $data['phone'] ?? null, // Optional phone.
            'company_name' => $data['company_name'] ?? null, // Optional company.
            'email_verified_at' => now(), // Admin-created accounts are pre-verified.
        ]);

        return ApiResponse::success(new UserResource($user), 'User created.', 201); // Return created user.
    }
}