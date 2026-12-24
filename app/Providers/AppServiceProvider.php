<?php
// File purpose: register a custom Brevo HTTP-API mail transport (works on Railway — port 443).

namespace App\Providers; // Providers namespace.

use Illuminate\Support\Facades\Mail; // Mail facade for extending transports.
use Illuminate\Support\ServiceProvider; // Base service provider.
use Symfony\Component\Mailer\Transport; // DSN-based transport factory.

class AppServiceProvider extends ServiceProvider // Application service provider.
{
    public function register(): void // Register bindings.
    {
        // No bindings required.
    }

    public function boot(): void // Boot-time setup.
    {
        Mail::extend('brevo', function () { // Register a custom "brevo" mail transport.
            $key = config('services.brevo.key'); // Read the API key from config/env.

            if (!$key) { // Missing key → fail loud so logs show why mail isn't sending.
                throw new \RuntimeException('BREVO_API_KEY is not set.');
            }

            // Symfony Mailer DSN for Brevo HTTP API (uses HTTPS port 443 — not blocked by Railway).
            return Transport::fromDsn('brevo+api://'.urlencode($key).'@default');
        });
    }
}
