<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Remembers which AI accounts and models to skip for a while, so a dead provider costs one
 * failed call instead of a timeout on every request:
 *  - exhausted: an account answered "no credit" or refused its key (10 minutes by default);
 *  - open circuit: a model failed 3 times within 2 minutes (skipped for 2 minutes).
 * The state lives in the cache, so every web and worker process shares it.
 */
final class ProviderGate
{
    private const PREFIX = 'ai-gate:';

    private const INDEX = self::PREFIX.'index';

    public const EXHAUSTED_SECONDS = 600;

    public const FAILURE_THRESHOLD = 3;

    public const FAILURE_WINDOW_SECONDS = 120;

    public const OPEN_SECONDS = 120;

    public static function markExhausted(string $scope, string $label, string $reason, int $seconds = self::EXHAUSTED_SECONDS): void
    {
        $until = time() + $seconds;
        self::put(self::PREFIX.'exhausted:'.$scope, [
            'scope' => $scope,
            'label' => $label,
            'reason' => mb_substr($reason, 0, 200),
            'since' => time(),
            'until' => $until,
        ], $seconds);
        self::remember($scope, $label);
        Log::warning('AI account rested', ['scope' => $scope, 'label' => $label, 'reason' => $reason, 'seconds' => $seconds]);
    }

    /** @return array{scope: string, label: string, reason: string, since: int, until: int}|null */
    public static function exhausted(string $scope): ?array
    {
        $value = self::get(self::PREFIX.'exhausted:'.$scope);

        return is_array($value) && ($value['until'] ?? 0) > time() ? $value : null;
    }

    public static function clearExhausted(string $scope): void
    {
        self::forget(self::PREFIX.'exhausted:'.$scope);
    }

    /** One more failure of a model; the third within the window opens its circuit. */
    public static function failure(string $scope, string $label, string $reason = ''): void
    {
        $key = self::PREFIX.'fail:'.$scope;
        $count = (int) self::get($key, 0) + 1;
        self::put($key, $count, self::FAILURE_WINDOW_SECONDS);
        if ($count < self::FAILURE_THRESHOLD) {
            return;
        }
        self::forget($key);
        self::put(self::PREFIX.'open:'.$scope, [
            'scope' => $scope,
            'label' => $label,
            'reason' => mb_substr($reason, 0, 200),
            'since' => time(),
            'until' => time() + self::OPEN_SECONDS,
        ], self::OPEN_SECONDS);
        self::remember($scope, $label);
        Log::warning('AI circuit opened', ['scope' => $scope, 'label' => $label, 'reason' => $reason]);
    }

    public static function success(string $scope): void
    {
        if (self::get(self::PREFIX.'fail:'.$scope) !== null) {
            self::forget(self::PREFIX.'fail:'.$scope);
        }
    }

    /** @return array{scope: string, label: string, reason: string, since: int, until: int}|null */
    public static function open(string $scope): ?array
    {
        $value = self::get(self::PREFIX.'open:'.$scope);

        return is_array($value) && ($value['until'] ?? 0) > time() ? $value : null;
    }

    /** Skip this scope now (rested or circuit open). */
    public static function skip(string $scope): bool
    {
        return self::exhausted($scope) !== null || self::open($scope) !== null;
    }

    /**
     * Everything currently rested or open, for the health check.
     *
     * @return list<array{scope: string, label: string, state: string, reason: string, since: int, until: int}>
     */
    public static function snapshot(): array
    {
        $out = [];
        foreach ((array) self::get(self::INDEX, []) as $scope => $label) {
            foreach (['exhausted' => self::exhausted((string) $scope), 'open' => self::open((string) $scope)] as $state => $value) {
                if ($value !== null) {
                    $out[] = ['state' => $state] + $value;
                }
            }
        }

        return $out;
    }

    private static function remember(string $scope, string $label): void
    {
        $index = (array) self::get(self::INDEX, []);
        $index[$scope] = $label;
        self::put(self::INDEX, array_slice($index, -50, null, true), 86400);
    }

    // The gate must never break a request: a cache outage means "nothing is skipped".

    private static function get(string $key, mixed $default = null): mixed
    {
        try {
            return Cache::get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }

    private static function put(string $key, mixed $value, int $seconds): void
    {
        try {
            Cache::put($key, $value, $seconds);
        } catch (\Throwable) {
        }
    }

    private static function forget(string $key): void
    {
        try {
            Cache::forget($key);
        } catch (\Throwable) {
        }
    }
}
