<?php
// File purpose: helper that builds consistent JSON responses across the whole API.

namespace App\Http\Responses; // Lives in App\Http\Responses namespace.

use App\Enums\ErrorCode; // Canonical error codes.
use Illuminate\Http\JsonResponse; // Return type hint.

class ApiResponse // Small helper class with static methods.
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse // Standard success response.
    {
        return response()->json([ // Build the JSON response...
            'success' => true,        // Always true on success.
            'message' => $message,    // Short human-readable message.
            'data' => $data,          // Actual payload (resource, array, etc.).
        ], $status);                  // HTTP status code (default 200).
    }

    public static function error(string $message, int $status = 400, ?array $errors = null, ?string $code = null): JsonResponse // Standard error response.
    {
        $body = [ // Build the response body array...
            'success' => false,                           // Always false on error.
            'message' => $message,                        // Short error message.
            'code' => $code ?? self::defaultCodeForStatus($status), // Machine code — explicit or derived from status.
        ];

        if ($errors !== null) { // If validation errors were passed...
            $body['errors'] = $errors; // ...include them in the response.
        }

        return response()->json($body, $status); // Return the JSON with the given HTTP status.
    }

    public static function defaultCodeForStatus(int $status): string // Fallback machine code derived from HTTP status.
    {
        return match ($status) {
            400 => ErrorCode::BadRequest->value,
            401 => ErrorCode::Unauthenticated->value,
            403 => ErrorCode::Forbidden->value,
            404 => ErrorCode::NotFound->value,
            409 => ErrorCode::Conflict->value,
            422 => ErrorCode::Unprocessable->value,
            429 => ErrorCode::RateLimited->value,
            default => $status >= 500 ? ErrorCode::ServerError->value : 'UNKNOWN',
        };
    }
}