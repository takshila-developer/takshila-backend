<?php

return [
    // Server-side API key of the Amplitude project. Use the dev project's key outside production.
    'api_key' => env('AMPLITUDE_API_KEY'),

    // Turn off in tests or local dev to skip sending entirely.
    'enabled' => (bool) env('AMPLITUDE_ENABLED', true),

    // https://api2.amplitude.com for US data centre, https://api.eu.amplitude.com for EU.
    'endpoint' => env('AMPLITUDE_ENDPOINT', 'https://api2.amplitude.com'),

    // Queue the send jobs run on. Analytics should never block a request or a payment callback.
    // 'default' is what `php artisan queue:work` processes; only use a dedicated queue
    // (e.g. 'analytics') once a worker runs it: `queue:work --queue=default,analytics`.
    'queue' => env('AMPLITUDE_QUEUE', 'default'),

    // Emails on these domains are flagged is_internal = true (User::isInternalForAnalytics).
    // Anyone holding a role on the admin guard (portal staff) is flagged as well.
    'internal_email_domains' => ['takshila.co'],
];
