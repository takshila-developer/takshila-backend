<?php

namespace App\Logging;

use App\Services\CloudWatch\LogsService;
use App\Services\CloudWatch\SensitiveDataMasker;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Throwable;

class CloudWatchLogHandler extends AbstractProcessingHandler
{
    public function __construct(
        private readonly LogsService $logs,
        private readonly SensitiveDataMasker $masker,
        int|string|Level $level = Level::Error,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        try {
            $payload = [
                'event' => 'application_log',
                'level' => $record->level->getName(),
                'channel' => $record->channel,
                'message' => $record->message,
                'context' => $this->masker->mask($record->context),
                'environment' => app()->environment(),
                'datetime' => $record->datetime->format(DATE_ATOM),
            ];

            if ($record->extra !== []) {
                $payload['extra'] = $this->masker->mask($record->extra);
            }

            if ((bool) config('cloudwatch.log_sync', false)) {
                $this->sendSynchronously($payload);

                return;
            }

            $this->logs->send($payload);
        } catch (Throwable $e) {
            // Logging must never break the request, and we deliberately avoid the
            // Log facade here to prevent recursion back into this handler.
            error_log('CloudWatchLogHandler failed: '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendSynchronously(array $payload): void
    {
        $message = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($message === false) {
            return;
        }

        $this->logs->sendSynchronously(
            (string) config('cloudwatch.log_group'),
            $this->logs->resolveLogStream(),
            $message,
            (int) round(microtime(true) * 1000),
        );
    }
}
