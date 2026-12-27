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
            'base_url' => env('NOON_BASE_URL', 'https://api.sa.noonpayments.com'),
            'business_id' => env('NOON_BUSINESS_ID'),
            'app_id' => env('NOON_APP_ID'),
            'app_key' => env('NOON_APP_KEY'),
            'category' => env('NOON_CATEGORY', 'pay'),
        ],
        'geidea' => [
            'base_url' => env('GEIDEA_BASE_URL', 'https://api.ksamerchant.geidea.net'),
            'checkout_url' => env('GEIDEA_CHECKOUT_URL', 'https://www.ksamerchant.geidea.net/hpp/checkout'),
            'public_key' => env('GEIDEA_PUBLIC_KEY'),
            'api_password' => env('GEIDEA_API_PASSWORD'),
        ],
    ],

];
