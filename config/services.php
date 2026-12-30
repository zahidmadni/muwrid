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

    // The default gateway is chosen in the payment_methods table; only the keys live here.
    'payment' => [
        'tap' => [
            'base_url' => env('TAP_BASE_URL', 'https://api.tap.company/v2'),
            'secret_key' => env('TAP_SECRET_KEY'),
        ],
        'noon' => [
            // Noon has a separate Saudi server for live and for test keys.
            'base_url' => env('NOON_BASE_URL') ?: (strtolower((string) env('NOON_PAYMENTS_MODE', 'Live')) === 'live'
                ? 'https://api-test.sa.noonpayments.com' : 'https://api-test.sa.noonpayments.com'),
            // Noon's ready-made authorization value, or its short key together with the two names.
            'business' => env('NOON_PAYMENTS_BUSINESS'),
            'application' => env('NOON_PAYMENTS_APPLICATION'),
            'auth_key' => env('NOON_PAYMENTS_AUTH_KEY_KSA'),
            'category' => env('NOON_PAYMENTS_CATEGORY', 'pay'),
        ],
        'geidea' => [
            'base_url' => env('GEIDEA_BASE_URL', 'https://api.ksamerchant.geidea.net'),
            'checkout_url' => env('GEIDEA_CHECKOUT_URL', 'https://www.ksamerchant.geidea.net/hpp/checkout'),
            'public_key' => env('GEIDEA_PUBLIC_KEY'),
            'api_password' => env('GEIDEA_API_PASSWORD'),
        ],
    ],

];
