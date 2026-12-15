<?php

namespace App\Hub;

use Illuminate\Support\Facades\Log;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Country, state and city for a visitor's IP address, read from the local DB-IP City Lite
 * database (CC BY 4.0, https://db-ip.com), refreshed by `php artisan hub:update-geoip`. The
 * address never leaves this server, and without the database file every lookup is empty.
 */
class GeoIp
{
    private static ?Reader $reader = null;

    private static ?string $readerPath = null;

    public static function path(): string
    {
        return (string) config('hub.geoip_path');
    }

    /** @return array{country?: string, region?: string, city?: string} */
    public function lookup(?string $ip): array
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return [];
        }

        try {
            $reader = self::reader();
            $record = $reader?->get($ip);
        } catch (Throwable $e) {
            Log::warning('GeoIP lookup failed', ['error' => $e->getMessage()]);

            return [];
        }
        if (! is_array($record)) {
            return [];
        }

        return array_filter([
            'country' => (string) ($record['country']['iso_code'] ?? ''),
            'region' => (string) ($record['subdivisions'][0]['names']['en'] ?? ''),
            'city' => (string) ($record['city']['names']['en'] ?? ''),
        ]);
    }

    /** Drops the open database, so the next lookup reads a freshly downloaded file. */
    public static function forget(): void
    {
        self::$reader?->close();
        self::$reader = null;
        self::$readerPath = null;
    }

    private static function reader(): ?Reader
    {
        $path = self::path();
        if (self::$reader !== null && self::$readerPath === $path) {
            return self::$reader;
        }
        if (! is_file($path)) {
            return null;
        }
        self::$reader = new Reader($path);
        self::$readerPath = $path;

        return self::$reader;
    }
}
