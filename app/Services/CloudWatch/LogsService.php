<?php

namespace App\Services\CloudWatch;

use App\Jobs\CloudWatch\SendLogEventJob;
use Illuminate\Support\Facades\Cache;
use Throwable;

class LogsService
{
    public function __construct(
        private readonly CloudWatchService $cloudWatch,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(array $payload): void
    {
        if (! $this->cloudWatch->isConfigured()) {
            return;
        }

        $message = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($message === false) {
            return;
        }

        SendLogEventJob::dispatch(
            logGroup: (string) config('cloudwatch.log_group'),
            logStream: $this->resolveLogStream(),
            message: $message,
            timestamp: (int) round(microtime(true) * 1000),
        )->onQueue((string) config('cloudwatch.queue', 'default'));
    }

    public function sendSynchronously(string $logGroup, string $logStream, string $message, int $timestamp): void
    {
        $client = $this->cloudWatch->logsClient();

        if ($client === null) {
            return;
        }

        $this->cloudWatch->safely(function () use ($client, $logGroup, $logStream, $message, $timestamp) {
            $this->ensureLogGroupExists($client, $logGroup);
            $this->ensureLogStreamExists($client, $logGroup, $logStream);

            $sequenceToken = $this->getSequenceToken($logGroup, $logStream);

            $params = [
                'logGroupName' => $logGroup,
                'logStreamName' => $logStream,
                'logEvents' => [
                    [
                        'message' => $message,
                        'timestamp' => $timestamp,
                    ],
                ],
            ];

            if ($sequenceToken !== null) {
                $params['sequenceToken'] = $sequenceToken;
            }

            try {
                $result = $client->putLogEvents($params);
                $this->storeSequenceToken($logGroup, $logStream, $result->get('nextSequenceToken'));
            } catch (Throwable $e) {
                if (method_exists($e, 'getAwsErrorCode') && $e->getAwsErrorCode() === 'InvalidSequenceTokenException') {
                    $expected = $this->extractExpectedSequenceToken($e->getMessage());
                    $params['sequenceToken'] = $expected;
                    $result = $client->putLogEvents($params);
                    $this->storeSequenceToken($logGroup, $logStream, $result->get('nextSequenceToken'));

                    return;
                }

                if (method_exists($e, 'getAwsErrorCode') && $e->getAwsErrorCode() === 'DataAlreadyAcceptedException') {
                    $expected = $this->extractExpectedSequenceToken($e->getMessage());
                    $this->storeSequenceToken($logGroup, $logStream, $expected);

                    return;
                }

                throw $e;
            }
        }, 'putLogEvents');
    }

    public function resolveLogStream(): string
    {
        $base = (string) config('cloudwatch.log_stream', 'application');
        $host = gethostname() ?: 'unknown';
        $date = now()->format('Y-m-d');

        return "{$base}-{$host}-{$date}";
    }

    private function ensureLogGroupExists($client, string $logGroup): void
    {
        try {
            $client->createLogGroup(['logGroupName' => $logGroup]);
        } catch (Throwable $e) {
            if (! method_exists($e, 'getAwsErrorCode') || $e->getAwsErrorCode() !== 'ResourceAlreadyExistsException') {
                throw $e;
            }
        }
    }

    private function ensureLogStreamExists($client, string $logGroup, string $logStream): void
    {
        try {
            $client->createLogStream([
                'logGroupName' => $logGroup,
                'logStreamName' => $logStream,
            ]);
            $this->storeSequenceToken($logGroup, $logStream, null);
        } catch (Throwable $e) {
            if (! method_exists($e, 'getAwsErrorCode') || $e->getAwsErrorCode() !== 'ResourceAlreadyExistsException') {
                throw $e;
            }
        }
    }

    private function getSequenceToken(string $logGroup, string $logStream): ?string
    {
        return Cache::get($this->sequenceTokenCacheKey($logGroup, $logStream));
    }

    private function storeSequenceToken(string $logGroup, string $logStream, ?string $token): void
    {
        Cache::put(
            $this->sequenceTokenCacheKey($logGroup, $logStream),
            $token,
            now()->addDay(),
        );
    }

    private function sequenceTokenCacheKey(string $logGroup, string $logStream): string
    {
        return 'cloudwatch:sequence_token:'.md5($logGroup.'|'.$logStream);
    }

    private function extractExpectedSequenceToken(string $message): ?string
    {
        if (preg_match('/sequenceToken(?: is)?:?\s*([A-Za-z0-9+/=]+)/', $message, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
