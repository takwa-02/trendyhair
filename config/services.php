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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'wawp' => [
        'instance_id' => env('WAWP_INSTANCE_ID', '3A8430C0E496'),
        'access_token' => env('WAWP_ACCESS_TOKEN', 'rhS3eDMYV7goCg'),
    ],

    'shopify' => [
        'store_domain' => env('SHOPIFY_STORE_DOMAIN'),
        'admin_access_token' => env('SHOPIFY_ADMIN_ACCESS_TOKEN'),
        'api_version' => env('SHOPIFY_API_VERSION', '2024-10'),
        'location_id' => env('SHOPIFY_LOCATION_ID'),
    ],

];
