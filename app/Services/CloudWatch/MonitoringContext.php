<?php

namespace App\Services\CloudWatch;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Request-scoped collector for API monitoring data.
 * Integrations (S3, OpenAI, Redis, etc.) increment counters via public methods.
 */
class MonitoringContext
{
    public string $requestId = '';

    public string $requestIdSource = 'generated';

    public readonly float $requestStartTime;

    public int $queryCount = 0;

    public float $totalQueryTimeMs = 0;

    /** @var array<int, array{sql: string, time_ms: float, connection: string|null}> */
    public array $slowQueries = [];

    public int $cacheHits = 0;

    public int $cacheMisses = 0;

    public int $dispatchedJobs = 0;

    public int $s3Uploads = 0;

    public int $openaiCalls = 0;

    public ?string $openaiModel = null;

    public int $openaiTokensIn = 0;

    public int $openaiTokensOut = 0;

    public float $openaiCost = 0.0;

    public float $externalApiTimeMs = 0.0;

    public ?Throwable $exception = null;

    public bool $exceptionPublished = false;

    private bool $bootstrapped = false;

    public function __construct()
    {
        $this->requestStartTime = microtime(true);
    }

    public function bootstrap(Request $request): void
    {
        if ($this->bootstrapped) {
            return;
        }

        [$this->requestId, $this->requestIdSource] = $this->resolveRequestId($request);
        $this->bootstrapped = true;
    }

    public function ensureBootstrapped(): void
    {
        if ($this->bootstrapped) {
            return;
        }

        $this->requestId = (string) str()->uuid();
        $this->requestIdSource = 'generated';
        $this->bootstrapped = true;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveRequestId(Request $request): array
    {
        foreach ((array) config('cloudwatch.request_id_headers', ['X-Request-Id']) as $header) {
            $value = $request->headers->get($header);

            if (! is_string($value)) {
                continue;
            }

            $sanitized = $this->sanitizeRequestId($value);

            if ($sanitized !== '') {
                return [$sanitized, 'incoming'];
            }
        }

        return [(string) str()->uuid(), 'generated'];
    }

    private function sanitizeRequestId(string $id): string
    {
        $sanitized = preg_replace('/[^a-zA-Z0-9._-]/', '', trim($id)) ?? '';

        return substr($sanitized, 0, 128);
    }

    public function recordQuery(string $sql, float $timeMs, ?string $connection = null): void
    {
        $this->queryCount++;
        $this->totalQueryTimeMs += $timeMs;

        $threshold = (int) config('cloudwatch.slow_query_threshold_ms', 200);

        if ($timeMs >= $threshold) {
            $this->slowQueries[] = [
                'sql' => $this->sanitizeSql($sql),
                'time_ms' => round($timeMs, 2),
                'connection' => $connection,
            ];
        }
    }

    public function recordCacheHit(): void
    {
        $this->cacheHits++;
    }

    public function recordCacheMiss(): void
    {
        $this->cacheMisses++;
    }

    public function recordDispatchedJob(): void
    {
        $this->dispatchedJobs++;
    }

    public function recordS3Upload(): void
    {
        $this->s3Uploads++;
    }

    public function recordOpenAiCall(
        ?string $model = null,
        int $tokensIn = 0,
        int $tokensOut = 0,
        float $cost = 0.0,
        float $durationMs = 0.0,
    ): void {
        $this->openaiCalls++;
        $this->openaiModel = $model ?? $this->openaiModel;
        $this->openaiTokensIn += $tokensIn;
        $this->openaiTokensOut += $tokensOut;
        $this->openaiCost += $cost;
        $this->externalApiTimeMs += $durationMs;
    }

    public function setException(Throwable $exception): void
    {
        $this->exception = $exception;
    }

    /**
     * Attach a caught exception to the current request log and ship details
     * through the application log channel (CloudWatch when enabled).
     */
    public function reportHandledException(Throwable $exception, string $message = 'Handled exception'): void
    {
        $this->setException($exception);

        try {
            $details = ExceptionLogFormatter::format($exception) ?? [];
            $details['request_id'] = $this->requestId !== '' ? $this->requestId : null;

            Log::error($message, $details);
        } catch (Throwable) {
            // Logging must never break the request.
        }
    }

    private function sanitizeSql(string $sql): string
    {
        return preg_replace('/\s+/', ' ', trim($sql)) ?? $sql;
    }
}
