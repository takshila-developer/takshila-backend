<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Hub\BrowserEvents;
use App\Hub\HubEvents;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Relays a signed-in customer's page events to the hub. The page can't hold the hub key, so it
 * posts here and the server signs and sends. Only the events and properties BrowserEvents allows
 * get through, always for the signed-in user making the request.
 */
class HubEventController extends Controller
{
    /** The page batches its events every couple of seconds. */
    private const MAX_EVENTS = 20;

    public function store(Request $request, BrowserEvents $browserEvents, HubEvents $hub): JsonResponse
    {
        $validated = $request->validate([
            'events' => ['required', 'array', 'min:1', 'max:'.self::MAX_EVENTS],
            'events.*.event' => ['required', 'string', 'max:64'],
            'events.*.event_id' => ['required', 'uuid'],
            // How long ago it happened; the server's clock dates it, so a wrong browser clock doesn't matter.
            'events.*.ms_ago' => ['nullable', 'integer', 'min:0'],
            'events.*.properties' => ['nullable', 'array', 'max:30'],
            'attribution' => ['nullable', 'array:utm_source,utm_campaign,landing_page,gclid,fbclid'],
            'attribution.*' => ['nullable', 'string', 'max:300'],
        ]);

        $events = [];
        foreach ($validated['events'] as $item) {
            if (! BrowserEvents::allows($item['event'])) {
                continue;
            }

            $events[] = [
                'event' => $item['event'],
                'event_id' => $item['event_id'],
                'occurred_at' => now()->subMilliseconds(min((int) ($item['ms_ago'] ?? 0), 10 * 60 * 1000)),
                'properties' => $browserEvents->properties($item['event'], $item['properties'] ?? []),
            ];
        }

        $hub->sendMany($request->user(), $events, $request, array_filter($validated['attribution'] ?? []));

        return response()->json(['success' => true, 'accepted' => count($events)], 202);
    }
}
