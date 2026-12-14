<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Hub\BrowserEvents;
use App\Hub\HubEvents;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
        $validated = $request->validate(self::rules());
        $events = $this->events($validated['events'], $browserEvents, BrowserEvents::allows(...));

        $hub->sendMany($request->user(), $events, $request, array_filter($validated['attribution'] ?? []));

        return response()->json(['success' => true, 'accepted' => count($events)], 202);
    }

    /** A signed-out visitor's page events, known to the hub only by the browser's anonymous id. */
    public function storeForVisitor(Request $request, BrowserEvents $browserEvents, HubEvents $hub): JsonResponse
    {
        $validated = $request->validate(self::rules() + ['visitor_id' => ['required', 'uuid']]);
        $events = $this->events($validated['events'], $browserEvents, BrowserEvents::allowsGuest(...));

        $hub->sendForVisitor($validated['visitor_id'], $events, $request, array_filter($validated['attribution'] ?? []));

        return response()->json(['success' => true, 'accepted' => count($events)], 202);
    }

    /** @return array<string, list<string>> */
    private static function rules(): array
    {
        return [
            'events' => ['required', 'array', 'min:1', 'max:'.self::MAX_EVENTS],
            'events.*.event' => ['required', 'string', 'max:64'],
            'events.*.event_id' => ['required', 'uuid'],
            // How long ago it happened; the server's clock dates it, so a wrong browser clock doesn't matter.
            'events.*.ms_ago' => ['nullable', 'integer', 'min:0'],
            'events.*.properties' => ['nullable', 'array', 'max:30'],
            'attribution' => ['nullable', 'array:utm_source,utm_campaign,landing_page,gclid,fbclid'],
            'attribution.*' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  callable(string): bool  $allows
     * @return list<array{event: string, event_id: string, occurred_at: Carbon, properties: array<string, scalar>}>
     */
    private function events(array $items, BrowserEvents $browserEvents, callable $allows): array
    {
        $events = [];
        foreach ($items as $item) {
            if (! $allows($item['event'])) {
                continue;
            }

            $events[] = [
                'event' => $item['event'],
                'event_id' => $item['event_id'],
                'occurred_at' => now()->subMilliseconds(min((int) ($item['ms_ago'] ?? 0), 10 * 60 * 1000)),
                'properties' => $browserEvents->properties($item['event'], $item['properties'] ?? []),
            ];
        }

        return $events;
    }
}
