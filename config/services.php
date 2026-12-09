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
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    'api_base_url' => env('API_BASE_URL', env('APP_URL')),

    'product_tagging' => [
        'enabled' => env('PRODUCT_TAGGING_ENABLED', false),
        'endpoint' => env('PRODUCT_TAGGING_ENDPOINT', 'http://127.0.0.1:8001/tags'),
        'timeout' => env('PRODUCT_TAGGING_TIMEOUT', 10),
    ],

    'studio' => [
        // Three direction images at once, each in its own `studio:generate-variant` process.
        'parallel_images' => (bool) env('STUDIO_PARALLEL_IMAGES', true),
        // POST /studio/directions answers 202 and queued jobs make the images. Needs a worker on
        // the studio queue: php artisan queue:work --queue=studio
        'async_directions' => (bool) env('STUDIO_ASYNC_DIRECTIONS', false),
        'queue_connection' => env('STUDIO_QUEUE_CONNECTION', 'studio'),
        'queue' => env('STUDIO_QUEUE', 'studio'),
        // One provider call never runs longer than this...
        'image_call_seconds' => (int) env('STUDIO_IMAGE_CALL_SECONDS', 45),
        // ...and one image, fallbacks and retries included, never longer than this.
        'image_budget_seconds' => (int) env('STUDIO_IMAGE_BUDGET_SECONDS', 90),
        // The text model (chat reading, plans, descriptions).
        'text_timeout_seconds' => (int) env('STUDIO_TEXT_TIMEOUT_SECONDS', 8),
        'plan_timeout_seconds' => (int) env('STUDIO_PLAN_TIMEOUT_SECONDS', 5),
    ],

    // GET /api/health: a caller signing with this key (the Takshila hub) also gets the studio's AI state.
    'health' => [
        'key' => env('HEALTH_CHECK_KEY', env('TAKSHILA_HUB_KEY')),
        // Alert when more than this share of chat replies in 15 minutes came from the keyword rules.
        'rules_share_alert' => (float) env('HEALTH_RULES_SHARE_ALERT', 0.5),
        'failure_share_alert' => (float) env('HEALTH_FAILURE_SHARE_ALERT', 0.3),
    ],

];
