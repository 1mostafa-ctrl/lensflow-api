<?php
// File purpose: bootstraps the Laravel app — routing, middleware aliases, exception handling.

use App\Http\Middleware\EnsureUserIsAdmin; // Import our admin middleware.
use Illuminate\Foundation\Application; // Base Application class.
use Illuminate\Foundation\Configuration\Exceptions; // Exceptions configuration class.
use Illuminate\Foundation\Configuration\Middleware; // Middleware configuration class.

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
        // Default behavior is fine for now.
    })->create(); // Build and return the Application instance.