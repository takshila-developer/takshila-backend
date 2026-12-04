<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CloudWatch Monitoring
    |--------------------------------------------------------------------------
    |
    | Structured logs and custom metrics for AWS CloudWatch. Reuses the same
    | AWS credentials as S3 (AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY,
    | AWS_DEFAULT_REGION). Set CLOUDWATCH_ENABLED=false to disable entirely.
    |
    */

    'enabled' => env('CLOUDWATCH_ENABLED', false),

    'namespace' => env('CLOUDWATCH_NAMESPACE', 'Laravel/API'),

    'log_group' => env('CLOUDWATCH_LOG_GROUP', 'laravel-api'),

    'log_stream' => env('CLOUDWATCH_LOG_STREAM', 'application'),

    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),

    'queue' => env('CLOUDWATCH_QUEUE', 'default'),

    /*
    | When true, records sent through the "cloudwatch" log channel are shipped
    | synchronously in-request (guaranteed delivery without a queue worker, at
    | the cost of added latency). When false they are dispatched via the queue
    | and require a running `php artisan queue:work`.
    */
    'log_sync' => (bool) env('CLOUDWATCH_LOG_SYNC', false),

    'credentials' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
    ],

    'slow_query_threshold_ms' => (int) env('CLOUDWATCH_SLOW_QUERY_THRESHOLD_MS', 200),

    'max_payload_bytes' => (int) env('CLOUDWATCH_MAX_PAYLOAD_BYTES', 65536),

    /*
    | When true, structured request logs include a masked/truncated copy of the
    | API JSON response body for successful requests. Error responses (4xx/5xx)
    | are always included (masked). HTML success pages and binary downloads are omitted.
    */
    'log_response_body' => (bool) env('CLOUDWATCH_LOG_RESPONSE_BODY', false),

    'application_name' => env('CLOUDWATCH_APPLICATION_NAME', env('APP_NAME', 'Laravel')),

    /*
    | Default structured-log event name for non-portal API traffic.
    | Admin /portal requests are tagged as portal_request automatically.
    */
    'event_name' => env('CLOUDWATCH_EVENT_NAME', 'api_request'),

    'release_version' => env('APP_RELEASE_VERSION'),

    'git_commit' => env('GIT_COMMIT'),

    'sensitive_fields' => [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'cookie',
        'secret',
        'api_key',
        'credit_card',
        'card_number',
        'cvv',
        // Personal data (keys are matched case-insensitively, ignoring - and _, and as substrings).
        'email',
        'phone',
        'address',
        'first_name',
        'last_name',
        'full_name',
        'customer_name',
        'customer_info',
        'billing_details',
        'postal_code',
        'zip',
        'dob',
        'birth',
        'otp',
        'recaptcha',
        'signature',
        'credential',
    ],

    'http_status_metrics' => [200, 201, 400, 401, 403, 404, 422, 429, 500, 503],

    /*
    |--------------------------------------------------------------------------
    | Request ID headers
    |--------------------------------------------------------------------------
    |
    | Incoming headers checked in order. First non-empty value is used as the
    | request/trace ID. A UUID is generated when none are present.
    |
    */
    'request_id_headers' => [
        'X-Request-Id',
        'X-Correlation-Id',
        'Request-Id',
    ],

];
