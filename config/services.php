<?php

declare(strict_types=1);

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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ideal_postcodes' => [
        'key' => env('IDEAL_POSTCODES_API_KEY'),
        'base_url' => env('IDEAL_POSTCODES_BASE_URL', 'https://api.ideal-postcodes.co.uk/v1'),
        'timeout_seconds' => (int) env('IDEAL_POSTCODES_TIMEOUT_SECONDS', 2),
    ],

    'shippo' => [
        'key' => env('SHIPPO_API_KEY'),
        'base_url' => env('SHIPPO_BASE_URL', 'https://api.goshippo.com'),
        'timeout_seconds' => (int) env('SHIPPO_TIMEOUT_SECONDS', 3),
        'webhook_secret' => env('SHIPPO_WEBHOOK_SECRET'),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

];
