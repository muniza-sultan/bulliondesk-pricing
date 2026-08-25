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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Real market data for the "live" pricing driver (PRICING_DRIVER=live)
    // — see App\Services\MetalPriceApiProvider and config/pricing.php.
    // Free key: https://metalpriceapi.com (100 requests/month on the free
    // tier, which is why that driver caches aggressively).
    'metalpriceapi' => [
        'key' => env('METALPRICEAPI_KEY'),
        'url' => env('METALPRICEAPI_URL', 'https://api.metalpriceapi.com/v1/latest'),
    ],

];
