<?php

namespace App\Jobs;

use App\Hub\HubClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sends one batch of events to the Takshila hub. Timeouts and 5xx are retried (the hub ignores an
 * event_id it already has); 400, 401 and 413 mean the request itself is wrong, so they are logged
 * and not retried.
 */
class SendToHub implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    /** Seconds between retries: 1 min, 5 min, 30 min, 2 h. */
    public array $backoff = [60, 300, 1800, 7200];

    /** @param  list<array<string, mixed>>  $events */
    public function __construct(public array $events) {}

    public function handle(HubClient $hub): void
    {
        try {
            $response = $hub->send($this->events);
        } catch (ConnectionException $e) {
            throw new \RuntimeException('Hub unreachable, will retry: '.$e->getMessage(), 0, $e);
        }

        if ($response->serverError() || $response->status() === 429) {
            throw new \RuntimeException('Hub HTTP '.$response->status().', will retry');
        }

        if (! $response->successful()) {
            Log::error('Hub refused the batch', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
                'events' => array_column($this->events, 'event', 'event_id'),
            ]);
            $this->fail(new \RuntimeException('Hub refused the batch with HTTP '.$response->status()));

            return;
        }

        $names = array_column($this->events, 'event', 'event_id');
        foreach ((array) $response->json('results', []) as $result) {
            if (($result['status'] ?? null) === 'rejected') {
                Log::warning('Hub rejected an event', [
                    'event_id' => $result['event_id'] ?? null,
                    'event' => $names[$result['event_id'] ?? ''] ?? null,
                    'error' => $result['error'] ?? null,
                ]);
            }
        }
    }
}
