<?php
// File purpose: bootstraps the Laravel app — routing, middleware aliases, exception handling.

use App\Enums\ErrorCode; // Canonical machine codes.
use App\Http\Middleware\EnsureUserIsAdmin; // Import our admin middleware.
use App\Http\Responses\ApiResponse; // Standard JSON response helper.
use Illuminate\Auth\Access\AuthorizationException; // From Policy / Gate denials.
use Illuminate\Auth\AuthenticationException; // From auth:sanctum failures.
use Illuminate\Database\Eloquent\ModelNotFoundException; // From findOrFail()/firstOrFail().
use Illuminate\Foundation\Application; // Base Application class.
use Illuminate\Foundation\Configuration\Exceptions; // Exceptions configuration class.
use Illuminate\Foundation\Configuration\Middleware; // Middleware configuration class.
use Illuminate\Http\Exceptions\ThrottleRequestsException; // From rate-limit middleware.
use Illuminate\Http\Request; // Request type hint.
use Illuminate\Validation\ValidationException; // From FormRequest / $request->validate().
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface; // Base for abort(4xx) / NotFoundHttpException.
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException; // Unknown route or Laravel-converted 404.

return Application::configure(basePath: dirname(__DIR__)) // Create app with project root as base path.
    ->withRouting( // Configure route files.
        web: __DIR__.'/../routes/web.php', // Web routes.
        api: __DIR__.'/../routes/api.php', // API routes (auto-prefixed with /api).
        commands: __DIR__.'/../routes/console.php', // Artisan console routes.
        health: '/up', // Health check endpoint.
    )
    ->withMiddleware(function (Middleware $middleware) { // Configure middleware.
        $middleware->alias([ // Register short middleware names.
            'admin' => EnsureUserIsAdmin::class, // "admin" → our custom admin-only middleware.
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) { // Configure exception handling.

        // Always reply JSON for /api/* — even if the client omits Accept: application/json.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $r) => $r->is('api/*') || $r->expectsJson()
        );

        // ── 422 validation ────────────────────────────────────────
        $exceptions->render(fn (ValidationException $e) => ApiResponse::error(
            'The given data was invalid.',
            422,
            $e->errors(),
            ErrorCode::ValidationFailed->value,
        ));

        // ── 401 unauthenticated ───────────────────────────────────
        $exceptions->render(fn (AuthenticationException $e) => ApiResponse::error(
            'You need to sign in to continue.',
            401,
            null,
            ErrorCode::Unauthenticated->value,
        ));

        // ── 403 from Policy / Gate ────────────────────────────────
        $exceptions->render(fn (AuthorizationException $e) => ApiResponse::error(
            $e->getMessage() ?: 'This action is unauthorized.',
            403,
            null,
            ErrorCode::Forbidden->value,
        ));

        // ── 404 from findOrFail() / firstOrFail() ─────────────────
        $exceptions->render(fn (ModelNotFoundException $e) => ApiResponse::error(
            'Resource not found.',
            404,
            null,
            ErrorCode::NotFound->value,
        ));

        // ── 404 from unknown route or Laravel's auto-converted 404 ─
        $exceptions->render(function (NotFoundHttpException $e) {
            // If Laravel converted a ModelNotFoundException, keep the friendlier message.
            $isResource = $e->getPrevious() instanceof ModelNotFoundException;
            return ApiResponse::error(
                $isResource ? 'Resource not found.' : 'Endpoint not found.',
                404,
                null,
                ErrorCode::NotFound->value,
            );
        });

        // ── 429 rate limited ──────────────────────────────────────
        $exceptions->render(fn (ThrottleRequestsException $e) => ApiResponse::error(
            'Too many requests. Please try again shortly.',
            429,
            null,
            ErrorCode::RateLimited->value,
        ));

        // ── Generic 4xx (abort(403, '…'), abort(404), etc.) ───────
        $exceptions->render(function (HttpExceptionInterface $e) {
            $status = $e->getStatusCode();
            return ApiResponse::error(
                $e->getMessage() ?: 'Request could not be processed.',
                $status,
                null,
                ApiResponse::defaultCodeForStatus($status),
            );
        });

        // ── Catch-all 500 — hide traces unless debug is on ────────
        $exceptions->render(function (Throwable $e, Request $r) {
            if (config('app.debug')) {
                return null; // let Laravel's debug page render
            }
            report($e);
            return ApiResponse::error(
                'Something went wrong on our end.',
                500,
                null,
                ErrorCode::ServerError->value,
            );
        });
    })->create(); // Build and return the Application instance.