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

    'frontend' => [
        'url' => env('API_FRONTEND_URL', 'https://takshila.co'),
    ],

    'product_import' => [
        'key' => env('PRODUCT_IMPORT_KEY'),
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

    'discord' => [
        'community_webhook_url' => env('DISCORD_COMMUNITY_WEBHOOK_URL'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URL'), // Web redirect URL
    ],

    'api_google' => [
        'client_id' => env('API_GOOGLE_CLIENT_ID', env('GOOGLE_CLIENT_ID')),
        'client_secret' => env('API_GOOGLE_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET')),
        'redirect' => env('API_GOOGLE_REDIRECT_URL', env('API_BASE_URL') . '/api/v1/auth/google/callback'), // API redirect URL
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI'), // Web redirect URL
    ],

    'api_facebook' => [
        'client_id' => env('API_FACEBOOK_CLIENT_ID', env('FACEBOOK_CLIENT_ID')),
        'client_secret' => env('API_FACEBOOK_CLIENT_SECRET', env('FACEBOOK_CLIENT_SECRET')),
        'redirect' => env('API_FACEBOOK_REDIRECT_URL', env('API_BASE_URL') . '/api/v1/auth/facebook/callback'), // API redirect URL
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY', '6Lfiux4sAAAAAI9MG8IGL-_Zq5ZaJPNfZvdzPko4'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY', '6Lfiux4sAAAAAJts8D16VMgoKheRhxE6PFh1l2Oc'),
    ],

    'api_base_url' => env('API_BASE_URL', env('APP_URL')),

    'product_tagging' => [
        'enabled' => env('PRODUCT_TAGGING_ENABLED', false),
        'endpoint' => env('PRODUCT_TAGGING_ENDPOINT', 'http://127.0.0.1:8001/tags'),
        'timeout' => env('PRODUCT_TAGGING_TIMEOUT', 10),
    ],

];
