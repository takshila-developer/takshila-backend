<?php

namespace App\Jobs\CloudWatch;

use App\Services\CloudWatch\LogsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendLogEventJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly string $logGroup,
        public readonly string $logStream,
        public readonly string $message,
        public readonly int $timestamp,
    ) {}

    public function handle(LogsService $logsService): void
    {
        $logsService->sendSynchronously(
            $this->logGroup,
            $this->logStream,
            $this->message,
            $this->timestamp,
        );
    }
}
