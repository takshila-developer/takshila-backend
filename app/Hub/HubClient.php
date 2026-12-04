<?php

namespace App\Hub;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Posts event batches to the Takshila hub, signed with the hub key:
 * X-TH-Signature: t=<unix seconds>,v1=<hex HMAC-SHA256 of "<t>.<raw body>">.
 */
class HubClient
{
    /** The hub accepts at most 50 events (and 64 KB) per request. */
    public const MAX_EVENTS = 50;

    /** @param  list<array<string, mixed>>  $events */
    public function send(array $events): Response
    {
        // The hub refuses a body that changed after signing, so these exact bytes are signed and sent.
        $body = json_encode(['events' => $events], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, (string) config('hub.key'));

        return Http::timeout(10)
            ->acceptJson()
            ->withHeaders(['X-TH-Signature' => "t={$timestamp},v1={$signature}"])
            ->withBody($body, 'application/json')
            ->post((string) config('hub.endpoint'));
    }
}
