<?php

namespace App\Services\Ai;

/**
 * Time limits for provider calls. A deadline (unix seconds, float) caps every call made for
 * one image, so fallbacks and retries can never add up to minutes.
 */
final class RetryPolicy
{
    /** The fewest seconds worth starting a call with. */
    public const MIN_CALL_SECONDS = 5;

    /** Seconds for the next call: the configured timeout, cut to what is left; null when out of time. */
    public static function timeout(int $configured, ?float $deadline): ?int
    {
        $configured = max(1, $configured);
        if ($deadline === null || $deadline <= 0) {
            return $configured;
        }
        $left = (int) floor($deadline - microtime(true));
        if ($left < self::MIN_CALL_SECONDS) {
            return null;
        }

        return min($configured, $left);
    }

    /**
     * Sleeps before retry $attempt (1-based) with exponential backoff and jitter. Returns false,
     * without sleeping, when the pause and another call would not fit before the deadline.
     */
    public static function pause(int $attempt, ?float $deadline): bool
    {
        $base = min(4.0, 0.5 * (2 ** $attempt));
        $seconds = $base * (0.5 + mt_rand() / mt_getrandmax() / 2);
        if ($deadline !== null && $deadline > 0 && microtime(true) + $seconds + self::MIN_CALL_SECONDS > $deadline) {
            return false;
        }
        usleep((int) round($seconds * 1_000_000));

        return true;
    }

    public static function isTimeout(\Throwable $e): bool
    {
        $message = $e->getMessage();

        return str_contains($message, 'cURL error 28')
            || stripos($message, 'timed out') !== false
            || stripos($message, 'timeout') !== false;
    }
}
