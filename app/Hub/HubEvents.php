<?php

namespace App\Hub;

use App\Jobs\SendToHub;
use App\Models\CustomerInfo;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Events for the Takshila hub (takshila.digital), which turns them into leads and sends the
 * automatic emails. Each event carries the person (id, email, name, place, time zone) and their
 * marketing consent. Sending is queued, and nothing here throws: the hub must never break a
 * sign-up, a cart or a payment.
 */
class HubEvents
{
    /** The names the hub accepts; any other comes back as unknown_event. */
    public const EVENTS = [
        'sign_up', 'login', 'newsletter_signed_up', 'consent_changed', 'account_deleted', 'auth_prompt_shown',
        'cart_item_added', 'buy_now_clicked', 'cart_item_removed', 'cart_viewed', 'checkout_started', 'payment_started',
        'checkout_payment_cancelled', 'checkout_failed', 'payment_failed', 'order_payment_retry_clicked',
        'order_completed', 'order_refunded', 'order_cancelled', 'order_delivered',
        'contact_form_submitted', 'message_sent',
        'studio_opened', 'design_batch_generated', 'design_generation_failed', 'design_direction_chosen',
        'design_version_created', 'design_finalize_started', 'community_design_customised',
        'page_view', 'product_viewed', 'size_guide_opened', 'delivery_estimate_checked', 'price_breakdown_viewed',
        'wishlist_item_added', 'wishlist_item_removed', 'referral_link_shared', 'faq_opened',
        'process_stage_viewed', 'community_post_opened', 'user_followed', 'cad_review_opened',
    ];

    /** Events that may tie a guest's activity (X-Visitor-Id) to the account they sign up or sign in to. */
    private const MERGES_VISITOR = ['sign_up', 'login'];

    /** The hub keeps at most 40 properties per event, strings up to 2,000 characters. */
    private const MAX_PROPERTIES = 40;

    private const MAX_STRING = 2000;

    /** Checkout stores the state code; the hub filters people by state name. */
    private const US_STATES = [
        'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California',
        'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware', 'DC' => 'District of Columbia',
        'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii', 'ID' => 'Idaho', 'IL' => 'Illinois',
        'IN' => 'Indiana', 'IA' => 'Iowa', 'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana',
        'ME' => 'Maine', 'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota',
        'MS' => 'Mississippi', 'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada',
        'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico', 'NY' => 'New York',
        'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio', 'OK' => 'Oklahoma', 'OR' => 'Oregon',
        'PA' => 'Pennsylvania', 'RI' => 'Rhode Island', 'SC' => 'South Carolina', 'SD' => 'South Dakota',
        'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia',
        'WA' => 'Washington', 'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
    ];

    /** Off until the hub key is set on the server. */
    public static function enabled(): bool
    {
        return (bool) config('hub.enabled') && (string) config('hub.key') !== '';
    }

    /**
     * Queues an event about a signed-in customer. Pass the request when the customer made it,
     * so the event carries their time zone.
     *
     * @param  array<string, scalar|null>  $properties
     */
    public function send(string $event, User $user, array $properties = [], ?Request $request = null): void
    {
        $this->sendMany($user, [['event' => $event, 'properties' => $properties]], $request);
    }

    /**
     * Queues several events about one customer as one batch.
     *
     * @param  list<array{event: string, properties?: array<string, mixed>, event_id?: string, occurred_at?: Carbon}>  $events
     * @param  array<string, string>  $attribution  utm_source, utm_campaign, landing_page, gclid, fbclid
     */
    public function sendMany(User $user, array $events, ?Request $request = null, array $attribution = []): void
    {
        if (! self::enabled() || $events === [] || User::isStaffEmail($user->email)) {
            return;
        }

        $visitorId = $this->visitorId($request);
        if ($visitorId !== null) {
            $events = array_map(function (array $event) use ($visitorId): array {
                if (in_array($event['event'], self::MERGES_VISITOR, true)) {
                    $event['properties'] = ($event['properties'] ?? []) + ['anon_id' => self::anonId($visitorId)];
                }

                return $event;
            }, $events);
        }

        try {
            $this->queue($events, $this->person($user, $request), $this->consent($user), $attribution);
        } catch (Throwable $e) {
            $this->logFailure($events, $e);
        }
    }

    /**
     * Queues a signed-out visitor's page events. The hub knows them only by their browser's
     * anonymous id (no email), so they show as New visitors until they sign up.
     *
     * @param  list<array{event: string, properties?: array<string, mixed>, event_id?: string, occurred_at?: Carbon}>  $events
     * @param  array<string, string>  $attribution
     */
    public function sendForVisitor(string $visitorId, array $events, ?Request $request = null, array $attribution = []): void
    {
        if (! self::enabled() || $events === [] || ! Str::isUuid($visitorId)) {
            return;
        }

        try {
            $person = array_filter([
                'id' => self::anonId($visitorId),
                ...$this->ipPlace($request),
                'timezone' => $this->timezone($request),
            ]);
            $this->queue($events, $person, null, $attribution);
        } catch (Throwable $e) {
            $this->logFailure($events, $e);
        }
    }

    /** The hub's id for a browser's anonymous visitor id. */
    public static function anonId(string $visitorId): string
    {
        return 'anon_'.strtolower($visitorId);
    }

    /**
     * Queues an event about someone without an account who gave their email (the contact form).
     *
     * @param  array<string, scalar|null>  $properties
     */
    public function sendForEmail(string $event, string $email, ?string $name, array $properties = [], ?Request $request = null): void
    {
        if (! self::enabled() || User::isStaffEmail($email)) {
            return;
        }

        $events = [['event' => $event, 'properties' => $properties]];
        try {
            [$firstName, $lastName] = $this->splitName($name);
            $person = array_filter([
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'timezone' => $this->timezone($request),
            ]);
            $this->queue($events, $person, null, []);
        } catch (Throwable $e) {
            $this->logFailure($events, $e);
        }
    }

    /**
     * @param  list<array{event: string, properties?: array<string, mixed>, event_id?: string, occurred_at?: Carbon}>  $events
     * @param  array<string, string>  $person
     * @param  array<string, bool|string>|null  $consent
     * @param  array<string, string>  $attribution
     */
    private function queue(array $events, array $person, ?array $consent, array $attribution): void
    {
        $envelopes = [];
        foreach ($events as $event) {
            if (! in_array($event['event'], self::EVENTS, true)) {
                Log::warning('Not a hub event name; not sent', ['event' => $event['event']]);

                continue;
            }

            $envelopes[] = array_filter([
                'event_id' => $event['event_id'] ?? (string) Str::uuid(),
                'event' => $event['event'],
                'occurred_at' => ($event['occurred_at'] ?? now())->copy()->toIso8601ZuluString(),
                'user' => $person,
                'consent' => $consent,
                'attribution' => $attribution ?: null,
                'properties' => $this->properties($event['properties'] ?? []) ?: null,
            ], fn ($value) => $value !== null);
        }

        foreach (array_chunk($envelopes, HubClient::MAX_EVENTS) as $batch) {
            SendToHub::dispatch($batch)->onQueue(config('hub.queue'));
        }
    }

    /** @return array<string, string> */
    private function person(User $user, ?Request $request): array
    {
        [$firstName, $lastName] = $this->splitName($user->name);

        return array_filter([
            'id' => (string) $user->id,
            'email' => $user->email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            ...($this->location($user) ?: $this->ipPlace($request, $user)),
            'timezone' => $this->timezone($request),
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Where the request came from (local GeoIP database), for people with no saved address.
     * Skipped when someone else (an admin) made the request about this customer.
     *
     * @return array<string, string>
     */
    private function ipPlace(?Request $request, ?User $user = null): array
    {
        if ($request === null || ($user !== null && $request->user() !== null && ! $request->user()->is($user))) {
            return [];
        }
        $geo = app(GeoIp::class)->lookup($request->ip());

        return $geo === [] ? [] : $this->place($geo['country'] ?? null, $geo['region'] ?? null, $geo['city'] ?? null);
    }

    /**
     * Country, state and city from the customer's saved checkout details, else their latest order.
     * Billing is preferred: a gift's shipping address is the recipient's.
     *
     * @return array<string, string>
     */
    private function location(User $user): array
    {
        $info = CustomerInfo::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();
        if ($info !== null) {
            $billing = ! $info->same_address && $info->billing_country;

            return $this->place(
                $billing ? $info->billing_country : $info->shipping_country,
                $billing ? $info->billing_state : $info->shipping_state,
                $billing ? $info->billing_city : $info->shipping_city,
            );
        }

        $order = Order::query()->where('user_id', $user->id)->latest('id')->first(['id', 'billing_address', 'shipping_address']);
        $address = $order?->billing_address ?: $order?->shipping_address;

        return is_array($address) ? $this->place($address['country'] ?? null, $address['state'] ?? null, $address['city'] ?? null) : [];
    }

    /** @return array<string, string> two-letter country, state name, city */
    private function place(?string $country, ?string $state, ?string $city): array
    {
        $country = trim((string) $country);
        $code = match (true) {
            in_array(strtolower($country), ['united states', 'united states of america', 'usa', 'us'], true) => 'US',
            (bool) preg_match('/^[A-Za-z]{2}$/', $country) => strtoupper($country),
            default => null,
        };
        $state = trim((string) $state);

        return array_filter([
            'country' => $code,
            'region' => $code === 'US' ? (self::US_STATES[strtoupper($state)] ?? $state) : $state,
            'city' => trim((string) $city),
        ]);
    }

    /** @return array<string, bool|string>|null */
    private function consent(User $user): ?array
    {
        if ($user->marketing_consent === null) {
            return null;
        }

        return array_filter([
            'marketing' => $user->marketing_consent,
            'at' => $user->marketing_consent_at?->copy()->toIso8601ZuluString(),
            'source' => $user->marketing_consent_source,
        ], fn ($value) => $value !== null);
    }

    /** The browser's IANA time zone (X-Timezone header), so automatic emails arrive from 10 am theirs. */
    private function timezone(?Request $request): ?string
    {
        $timezone = $request?->header('X-Timezone');

        return is_string($timezone) && in_array($timezone, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)
            ? $timezone
            : null;
    }

    /** The browser's anonymous visitor id (X-Visitor-Id header), set once analytics are allowed. */
    private function visitorId(?Request $request): ?string
    {
        $visitorId = $request?->header('X-Visitor-Id');

        return is_string($visitorId) && Str::isUuid($visitorId) ? $visitorId : null;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, scalar>
     */
    private function properties(array $properties): array
    {
        $clean = [];
        foreach ($properties as $name => $value) {
            if (is_string($value)) {
                $value = mb_substr(trim($value), 0, self::MAX_STRING);
            }
            if (is_scalar($value) && $value !== '') {
                $clean[(string) $name] = $value;
            }
        }

        return array_slice($clean, 0, self::MAX_PROPERTIES, true);
    }

    /** @return array{0: ?string, 1: ?string} first name, then the rest */
    private function splitName(?string $name): array
    {
        $parts = preg_split('/\s+/u', trim((string) $name), 2) ?: [];

        return [($parts[0] ?? '') ?: null, ($parts[1] ?? '') ?: null];
    }

    /** @param  list<array{event: string}>  $events */
    private function logFailure(array $events, Throwable $e): void
    {
        Log::warning('Hub event not queued', [
            'events' => array_column($events, 'event'),
            'error' => $e->getMessage(),
        ]);
    }
}
