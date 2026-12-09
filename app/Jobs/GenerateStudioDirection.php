<?php

namespace App\Jobs;

use App\Models\DesignCandidate;
use App\Services\Design\Studio\StudioSessionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Makes one Design Studio direction image for a pending candidate (async directions). A failure
 * a retry may fix (provider 5xx, rate limit, a crashed worker) is tried once more; anything else
 * fails the candidate and the round goes on with the other images.
 */
class GenerateStudioDirection implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    /** The image budget (90 s) plus saving; below the studio connection's retry_after (180 s). */
    public int $timeout = 150;

    public int $backoff = 5;

    public bool $failOnTimeout = true;

    public function __construct(public int $candidateId, public string $key, public int $index) {}

    public function handle(StudioSessionService $studio): void
    {
        $studio->runQueuedDirection($this->candidateId, $this->key, $this->index);
    }

    public function failed(?\Throwable $e): void
    {
        $candidate = DesignCandidate::query()->find($this->candidateId);
        if ($candidate && $candidate->status === DesignCandidate::STATUS_PENDING) {
            app(StudioSessionService::class)->failQueuedDirection($candidate, $e?->getMessage() ?? 'The image job failed.');
        }
    }
}
