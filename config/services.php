<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'brevo' => [
        'key' => env('BREVO_API_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'stripe' => [ // Stripe payment settings read from .env.
        'key' => env('STRIPE_KEY'),                       // Publishable key (safe for frontend).
        'secret' => env('STRIPE_SECRET'),                 // Secret key (server-side only).
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'), // Signing secret for webhook verification.
    ], // End stripe config.

        'brevo' => [ // Brevo (HTTP API) mail settings.
        'key' => env('BREVO_API_KEY'), // API key (xkeysib-...) from Brevo dashboard.
    ],
];
