<?php

namespace App\Services\Design\Studio;

use Illuminate\Support\Facades\Cache;

/**
 * Per-minute counters for the health check (how many chat replies came from the model and how
 * many from the keyword rules). Kept in the cache for 30 minutes; never throws.
 */
final class StudioMetrics
{
    private const PREFIX = 'studio-metric:';

    private const TTL_SECONDS = 1800;

    public static function count(string $name, ?int $now = null): void
    {
        $key = self::PREFIX.$name.':'.intdiv($now ?? time(), 60);
        try {
            if (! Cache::add($key, 1, self::TTL_SECONDS)) {
                Cache::increment($key);
            }
        } catch (\Throwable) {
        }
    }

    /** The total of the last $minutes whole and current minutes. */
    public static function sum(string $name, int $minutes = 15, ?int $now = null): int
    {
        $minute = intdiv($now ?? time(), 60);
        $total = 0;
        try {
            for ($i = 0; $i < $minutes; $i++) {
                $total += (int) Cache::get(self::PREFIX.$name.':'.($minute - $i), 0);
            }
        } catch (\Throwable) {
            return 0;
        }

        return $total;
    }
}
