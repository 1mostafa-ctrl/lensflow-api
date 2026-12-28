<?php
// File purpose: public package catalog + admin package CRUD (create, update, delete).

namespace App\Http\Controllers\Api; // Folder: app/Http/Controllers/Api.

use App\Enums\ErrorCode; // Canonical machine codes.
use App\Http\Controllers\Controller; // Laravel base controller.
use App\Http\Requests\Admin\StorePackageRequest; // Validation for creating a package.
use App\Http\Requests\Admin\UpdatePackageRequest; // Validation for updating a package.
use App\Http\Resources\PackageResource; // Converts Package model to JSON.
use App\Http\Responses\ApiResponse; // Standard response wrapper.
use App\Models\Booking; // Booking model (to check for active bookings before delete).
use App\Models\Package; // Package model.
use Illuminate\Http\JsonResponse; // Return type hint.
use Illuminate\Http\Request; // Request type hint.
use Illuminate\Support\Str; // Str helper for slug generation.

class PackageController extends Controller // Handles /packages and /admin/packages endpoints.
{
    public function index(Request $request): JsonResponse // GET /packages — public catalog.
    {
        $query = Package::query()->where('is_active', true); // Only show active packages publicly.

        if ($request->filled('category')) { // If ?category= is provided...
            $query->where('category', $request->query('category')); // ...filter by that category.
        }

        if ($request->filled('featured')) { // If ?featured= is provided...
            $query->where('is_featured', filter_var($request->query('featured'), FILTER_VALIDATE_BOOLEAN)); // ...filter featured flag.
        }

        if ($request->filled('max_price')) { // If ?max_price= is provided...
            $query->where('base_price', '<=', (float) $request->query('max_price')); // ...filter price <= value.
        }

        $paginator = $query->orderByDesc('is_featured') // Featured packages first.
            ->orderBy('base_price') // Then cheapest first.
            ->paginate(12); // 12 per page.

        return ApiResponse::success([ // Return wrapped payload.
            'items' => PackageResource::collection($paginator->items()), // Current page of packages.
            'meta' => [ // Simple pagination metadata.
                'current_page' => $paginator->currentPage(), // Current page number.
                'last_page' => $paginator->lastPage(), // Total pages.
                'per_page' => $paginator->perPage(), // Items per page.
                'total' => $paginator->total(), // Total matching packages.
            ],
        ], 'Packages retrieved.');
    }

    public function show(Package $package): JsonResponse // GET /packages/{slug} — public single package.
    {
        if (!$package->is_active) { // Public should not see deactivated packages.
            return ApiResponse::error('Package not found.', 404, null, ErrorCode::PackageInactive->value); // Treat inactive as missing.
        }

        return ApiResponse::success(new PackageResource($package), 'Package retrieved.'); // Return single package.
    }

    public function adminIndex(): JsonResponse // GET /admin/packages — all packages for the admin table.
    {
        $packages = Package::orderByDesc('is_active') // Active packages first.
            ->orderByDesc('created_at')               // Newest first within each group.
            ->get();                                  // Fetch every package.

        return ApiResponse::success(PackageResource::collection($packages), 'All packages retrieved.'); // Return list.
    }

    public function store(StorePackageRequest $request): JsonResponse // POST /admin/packages — create.
    {
        $data = $request->validated(); // Get validated fields.

        if (empty($data['slug'])) { // If no slug provided...
            $data['slug'] = $this->uniqueSlug(Str::slug($data['title'])); // ...generate unique slug from title.
        }

        if ($request->hasFile('cover_image')) { // If a cover image file was uploaded...
            $data['cover_image_path'] = $request->file('cover_image')->store('packages', 'public'); // ...store on public disk under packages/.
        } elseif (empty($data['cover_image_path'])) { // If neither file nor path provided...
            $data['cover_image_path'] = 'images/packages/default.jpg'; // ...use placeholder path.
        }

        unset($data['cover_image']); // Remove the file object key so it's not passed to Package::create.

        $package = Package::create($data); // Insert the new package row.

        return ApiResponse::success(new PackageResource($package), 'Package created.', 201); // 201 Created.
    }

    public function update(UpdatePackageRequest $request, int $id): JsonResponse // POST /admin/packages/{id} — update.
    {
        $package = Package::findOrFail($id); // Find package by ID or 404.

        $data = $request->validated(); // Get validated fields present in request.

        if (empty($data['slug']) && isset($data['title'])) { // If title changed but slug not sent...
            $data['slug'] = $this->uniqueSlug(Str::slug($data['title']), $package->id); // ...regenerate slug avoiding self.
        }

        if ($request->hasFile('cover_image')) { // If new cover image file uploaded...
            $data['cover_image_path'] = $request->file('cover_image')->store('packages', 'public'); // ...store and set path.
        }

        unset($data['cover_image']); // Remove the file object key so it's not passed to update().

        $package->update($data); // Apply only provided fields.

        return ApiResponse::success(new PackageResource($package->fresh()), 'Package updated.'); // Return refreshed package.
    }

    public function destroy(int $id): JsonResponse // DELETE /admin/packages/{id} — delete or archive.
    {
        $package = Package::findOrFail($id); // Find package by ID or 404.

        $activeStatuses = ['requested', 'confirmed', 'shoot_completed', 'proofs_ready', 'client_selected']; // Statuses considered "active".

        $hasActiveBookings = Booking::where('package_id', $package->id) // Bookings for this package...
            ->whereIn('status', $activeStatuses) // ...still in progress...
            ->exists(); // ...any? yes/no.

        if ($hasActiveBookings) { // If active bookings exist...
            return ApiResponse::error('Cannot delete a package with active bookings.', 409, null, ErrorCode::PackageHasActiveBookings->value); // ...block deletion.
        }

        $hasAnyBookings = Booking::where('package_id', $package->id)->exists(); // Any booking (even delivered/cancelled)?

        if ($hasAnyBookings) { // If historical bookings reference this package...
            $package->update(['is_active' => false]); // ...archive it (deactivate) instead of delete.
            return ApiResponse::success(null, 'Package archived (deactivated) because historical bookings reference it.'); // Inform admin.
        }

        $package->delete(); // No bookings at all — safe to delete.

        return ApiResponse::success(null, 'Package deleted.'); // Confirm deletion.
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string // Produce a unique slug, avoiding a given package ID.
    {
        $slug = $base ?: 'package'; // Fallback if base was empty.
        $suffix = 1; // Counter for collisions.

        while ( // Loop until we find a free slug.
            Package::where('slug', $slug) // A package with this slug exists...
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId)) // ...excluding the package being updated...
                ->exists() // ...yes/no?
        ) {
            $suffix++; // Increment counter.
            $slug = $base.'-'.$suffix; // Try base-2, base-3, ...
        }

        return $slug; // Return free slug.
    }
}