<?php
// File purpose: blocks non-admin users from admin-only API routes.

namespace App\Http\Middleware; // Lives in App\Http\Middleware.

use App\Enums\ErrorCode; // Canonical machine codes.
use App\Http\Responses\ApiResponse; // Standard JSON response helper.
use Closure; // Type hint for the next handler in the middleware chain.
use Illuminate\Http\Request; // Current HTTP request.
use Symfony\Component\HttpFoundation\Response; // Response type hint.

class EnsureUserIsAdmin // Middleware that checks the authenticated user's role.
{
    public function handle(Request $request, Closure $next): Response // Runs before the controller.
    {
        $user = $request->user(); // Get the authenticated user (Sanctum already verified the token).

        if (!$user || !$user->isAdmin()) { // If no user OR user is not an admin...
            return ApiResponse::error('Admin access required.', 403, null, ErrorCode::Forbidden->value); // ...return 403 Forbidden with a machine code.
        }

        return $next($request); // User is admin — continue to the controller.
    }
}