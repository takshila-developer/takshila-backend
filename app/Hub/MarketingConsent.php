<?php

namespace App\Hub;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * "Send me design ideas and offers": stored on the user and sent to the hub as consent on every
 * event. The hub emails nobody without it.
 */
class MarketingConsent
{
    /** Where the customer answered. */
    public const SOURCES = ['signup_form', 'newsletter', 'checkout', 'profile'];

    public function __construct(private HubEvents $hub) {}

    /** Saves the answer. A change after sign-up also sends consent_changed (sign_up carries the first answer). */
    public function record(User $user, bool $consent, string $source, ?Request $request = null): void
    {
        if (! in_array($source, self::SOURCES, true)) {
            throw new \InvalidArgumentException("Unknown marketing consent source {$source}");
        }

        if ($user->recordMarketingConsent($consent, $source) && $source !== 'signup_form') {
            $this->hub->send('consent_changed', $user, [], $request);
        }
    }
}
