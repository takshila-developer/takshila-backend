<?php

return [
    // Key made in the hub (Sales → Connect → Make the key). Server only: never in the browser or git.
    'key' => env('TAKSHILA_HUB_KEY'),

    'endpoint' => env('TAKSHILA_HUB_URL', 'https://takshila.digital/wp-json/th/v1/sales/events'),

    // Off without a key, so local and test environments send nothing.
    'enabled' => (bool) env('TAKSHILA_HUB_ENABLED', true),

    // Same queue as Amplitude: the one `php artisan queue:work` processes.
    'queue' => env('TAKSHILA_HUB_QUEUE', 'default'),

    // DB-IP City Lite database (php artisan hub:update-geoip): a visitor's place when no address is saved.
    'geoip_path' => env('TAKSHILA_HUB_GEOIP_PATH', storage_path('app/geoip/dbip-city-lite.mmdb')),
];
