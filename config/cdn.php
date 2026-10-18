<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bunny CDN
    |--------------------------------------------------------------------------
    |
    | Pull Zone configured with the existing AWS S3 bucket (config/filesystems.php
    | "s3" disk) as its origin -- Bunny lazily pulls + caches objects from S3 on
    | first request, no separate upload step needed. When enabled, every S3-backed
    | file URL built by S3StorageService is served through this CDN domain instead
    | of the raw S3 endpoint. Leave BUNNY_CDN_ENABLED=false (or url empty) to keep
    | returning raw S3 URLs, e.g. for local/dev environments without a Pull Zone.
    |
    */

    'bunny' => [
        'enabled' => env('BUNNY_CDN_ENABLED', false),
        'url' => env('BUNNY_CDN_URL'),
    ],

];
