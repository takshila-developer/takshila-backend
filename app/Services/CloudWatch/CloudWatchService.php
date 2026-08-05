<?php

namespace App\Services\CloudWatch;

use Aws\CloudWatch\CloudWatchClient;
use Aws\CloudWatchLogs\CloudWatchLogsClient;
use Aws\Exception\AwsException;
use Illuminate\Support\Facades\Log;
use Throwable;

class CloudWatchService
{
    private ?CloudWatchClient $metricsClient = null;

    private ?CloudWatchLogsClient $logsClient = null;

    public function isEnabled(): bool
    {
        return (bool) config('cloudwatch.enabled', false);
    }

    public function isConfigured(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        return ! empty(config('cloudwatch.credentials.key'))
            && ! empty(config('cloudwatch.credentials.secret'))
            && ! empty(config('cloudwatch.region'));
    }

    public function metricsClient(): ?CloudWatchClient
    {
        if (! $this->isConfigured()) {
            return null;
        }

        if ($this->metricsClient === null) {
            $this->metricsClient = new CloudWatchClient($this->clientConfig());
        }

        return $this->metricsClient;
    }

    public function logsClient(): ?CloudWatchLogsClient
    {
        if (! $this->isConfigured()) {
            return null;
        }

        if ($this->logsClient === null) {
            $this->logsClient = new CloudWatchLogsClient($this->clientConfig());
        }

        return $this->logsClient;
    }

    /**
     * @return array{connected: bool, metrics: bool, logs: bool, error: string|null}
     */
    public function healthCheck(): array
    {
        if (! $this->isEnabled()) {
            return [
                'connected' => false,
                'metrics' => false,
                'logs' => false,
                'error' => 'CloudWatch monitoring is disabled.',
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'connected' => false,
                'metrics' => false,
                'logs' => false,
                'error' => 'AWS credentials or region are not configured.',
            ];
        }

        $metricsOk = false;
        $logsOk = false;
        $error = null;

        try {
            $this->metricsClient()?->listMetrics([
                'Namespace' => config('cloudwatch.namespace'),
                'MaxResults' => 1,
            ]);
            $metricsOk = true;
        } catch (Throwable $e) {
            $error = $this->formatError($e);
        }

        try {
            $this->logsClient()?->describeLogGroups([
                'logGroupNamePrefix' => config('cloudwatch.log_group'),
                'limit' => 1,
            ]);
            $logsOk = true;
        } catch (Throwable $e) {
            $error ??= $this->formatError($e);
        }

        return [
            'connected' => $metricsOk || $logsOk,
            'metrics' => $metricsOk,
            'logs' => $logsOk,
            'error' => $error,
        ];
    }

    public function safely(callable $callback, string $operation): mixed
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            return $callback();
        } catch (Throwable $e) {
            // Log to the local file channel only; routing through the default
            // stack could re-enter the CloudWatch log channel and loop.
            Log::channel('single')->warning("CloudWatch {$operation} failed.", [
                'error' => $this->formatError($e),
            ]);

            return null;
        }
    }

    public function formatError(Throwable $e): string
    {
        if ($e instanceof AwsException) {
            return $e->getAwsErrorMessage() ?: $e->getMessage();
        }

        return $e->getMessage();
    }

    /**
     * @return array<string, mixed>
     */
    private function clientConfig(): array
    {
        return [
            'version' => 'latest',
            'region' => config('cloudwatch.region'),
            'credentials' => [
                'key' => config('cloudwatch.credentials.key'),
                'secret' => config('cloudwatch.credentials.secret'),
            ],
        ];
    }
}
