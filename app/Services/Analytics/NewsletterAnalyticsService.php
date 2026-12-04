<?php

namespace App\Services\Analytics;

use App\Analytics\Actor;
use App\Analytics\ServerEvents;
use App\Hub\HubEvents;
use App\Models\NewsletterSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * newsletter_signed_up (Amplitude and the hub) and the marketing_opt_in user property. Errors are
 * logged, never thrown: analytics must not break a subscription.
 */
class NewsletterAnalyticsService
{
    public function __construct(private ServerEvents $events, private HubEvents $hub) {}

    public function subscribed(Request $request, string $source): void
    {
        if ($request->user() !== null) {
            $this->hub->send('newsletter_signed_up', $request->user(), [], $request);
        }

        try {
            $actor = Actor::fromRequest($request);
            $this->events->newsletterSignedUp($actor, source: $source);
            $this->events->setMarketingOptIn($actor, true);
        } catch (Throwable $e) {
            $this->logFailure('newsletter_signed_up', $request->user()?->getAuthIdentifier(), $e);
        }
    }

    public function unsubscribed(NewsletterSubscription $subscription): void
    {
        if ($subscription->user_id === null) {
            return;
        }

        try {
            $this->events->setMarketingOptIn(Actor::user($subscription->user_id), false);
        } catch (Throwable $e) {
            $this->logFailure('marketing_opt_in', $subscription->user_id, $e);
        }
    }

    private function logFailure(string $event, int|string|null $userId, Throwable $e): void
    {
        Log::warning('Amplitude event not queued', [
            'event' => $event,
            'user_id' => $userId,
            'error' => $e->getMessage(),
        ]);
    }
}
