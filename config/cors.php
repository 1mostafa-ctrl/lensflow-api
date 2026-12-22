<?php
// File purpose: allows the React frontend (different port) to call this API.

return [ // Laravel's CORS configuration array.

    'paths' => ['api/*', 'sanctum/csrf-cookie'], // Which URL paths get CORS headers.

    'allowed_methods' => ['*'], // Allow any HTTP method (GET, POST, PATCH, DELETE, etc.).

    'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:5173')], // Which origins may call the API (from .env).

    'allowed_origins_patterns' => [], // Regex patterns for dynamic origins (not needed).

    'allowed_headers' => ['*'], // Allow any request headers (Authorization, Content-Type, etc.).

    'exposed_headers' => [], // Headers the browser is allowed to read from responses.

    'max_age' => 0, // Cache preflight results in seconds (0 = re-check every request).

    'supports_credentials' => false, // Using bearer tokens in localStorage, not cookies.
];