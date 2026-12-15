<?php

namespace Tests\Feature;

use App\Hub\GeoIp;
use App\Hub\HubClient;
use App\Hub\HubEvents;
use App\Hub\MarketingConsent;
use App\Jobs\SendToHub;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

/**
 * Sender for the Takshila hub: signing, retries, the event envelope, marketing consent and the
 * page relay. Nothing is written to the database (the person's address lookups only read).
 */
class HubTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'hub.key' => 'test-hub-key',
            'hub.enabled' => true,
            'hub.endpoint' => 'https://hub.test/wp-json/th/v1/sales/events',
            'hub.queue' => 'default',
            'queue.default' => 'sync',
            'cloudwatch.enabled' => false,
        ]);
    }

    public function test_a_batch_is_signed_over_the_exact_bytes_sent(): void
    {
        Http::fake(['hub.test/*' => Http::response(['ok' => true, 'results' => []], 200)]);

        (new SendToHub([$this->event(['properties' => ['path' => '/design-studio', 'name' => 'Rosé “Arch” ring']])]))
            ->handle(app(HubClient::class));

        Http::assertSent(function (Request $request) {
            preg_match('/^t=(\d+),v1=([0-9a-f]{64})$/', $request->header('X-TH-Signature')[0] ?? '', $signature);

            return $request->url() === 'https://hub.test/wp-json/th/v1/sales/events'
                && $signature !== []
                && abs(time() - (int) $signature[1]) < 60
                && hash_equals(hash_hmac('sha256', $signature[1].'.'.$request->body(), 'test-hub-key'), $signature[2])
                && str_contains($request->body(), '"path":"/design-studio"')
                && str_contains($request->body(), 'Rosé “Arch” ring')
                && $request['events'][0]['event'] === 'page_view';
        });
    }

    public function test_server_errors_are_retried(): void
    {
        Http::fake(['hub.test/*' => Http::response([], 503)]);

        $this->expectException(\RuntimeException::class);
        (new SendToHub([$this->event()]))->handle(app(HubClient::class));
    }

    public function test_a_refused_batch_is_logged_and_not_retried(): void
    {
        Http::fake(['hub.test/*' => Http::response(['ok' => false, 'error' => 'bad_signature'], 401)]);
        $job = new SendToHub([$this->event()]);
        $job->withFakeQueueInteractions();

        $job->handle(app(HubClient::class));

        $job->assertFailed();
    }

    public function test_rejected_events_are_logged(): void
    {
        Http::fake(['hub.test/*' => Http::response([
            'ok' => true,
            'results' => [['event_id' => 'evt-1', 'status' => 'rejected', 'error' => 'no_user']],
        ], 200)]);
        Log::spy();

        (new SendToHub([$this->event(['event_id' => 'evt-1'])]))->handle(app(HubClient::class));

        Log::shouldHaveReceived('warning')->with('Hub rejected an event', Mockery::on(
            fn (array $context) => $context['event'] === 'page_view' && $context['error'] === 'no_user',
        ));
    }

    public function test_an_event_carries_the_person_and_their_consent(): void
    {
        Queue::fake();
        $user = $this->user([
            'marketing_consent' => true,
            'marketing_consent_at' => '2026-11-29 18:02:11',
            'marketing_consent_source' => 'signup_form',
        ]);
        $request = \Illuminate\Http\Request::create('/api/v1/cart/add', 'POST', server: ['HTTP_X_TIMEZONE' => 'America/Chicago']);

        app(HubEvents::class)->send('cart_item_added', $user, ['product_id' => '12', 'name' => 'Arch ring', 'price' => 640.0, 'blank' => '', 'unknown' => null], $request);

        Queue::assertPushed(SendToHub::class, function (SendToHub $job) {
            $event = $job->events[0];

            return count($job->events) === 1
                && Str::isUuid($event['event_id'])
                && $event['event'] === 'cart_item_added'
                && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $event['occurred_at']) === 1
                && $event['user'] === [
                    'id' => '987654321',
                    'email' => 'emily@example.com',
                    'first_name' => 'Emily',
                    'last_name' => 'Carter',
                    'timezone' => 'America/Chicago',
                ]
                && $event['consent'] === ['marketing' => true, 'at' => '2026-11-29T18:02:11Z', 'source' => 'signup_form']
                && $event['properties'] === ['product_id' => '12', 'name' => 'Arch ring', 'price' => 640.0]
                && ! array_key_exists('attribution', $event);
        });
    }

    public function test_nothing_is_sent_without_a_key_or_for_unknown_names(): void
    {
        Queue::fake();

        app(HubEvents::class)->send('order_shipped', $this->user());
        config(['hub.key' => '']);
        app(HubEvents::class)->send('login', $this->user());

        Queue::assertNothingPushed();
    }

    public function test_nothing_is_sent_about_takshila_co_addresses(): void
    {
        Queue::fake();

        app(HubEvents::class)->send('login', $this->user(['email' => 'ana@takshila.co']));
        app(HubEvents::class)->sendForEmail('contact_form_submitted', 'Ops@Takshila.co', 'Ops', ['message' => 'Test']);

        Queue::assertNothingPushed();
    }

    public function test_addresses_become_a_country_code_and_state_name(): void
    {
        $place = new \ReflectionMethod(HubEvents::class, 'place');

        $this->assertSame(['country' => 'US', 'region' => 'Texas', 'city' => 'Austin'], $place->invoke(new HubEvents, 'United States', 'TX', 'Austin'));
        $this->assertSame(['country' => 'US', 'region' => 'Texas'], $place->invoke(new HubEvents, 'US', 'Texas', ' '));
        $this->assertSame(['region' => 'Gujarat', 'city' => 'Surat'], $place->invoke(new HubEvents, 'India', 'Gujarat', 'Surat'));
    }

    public function test_consent_changes_after_sign_up_are_sent(): void
    {
        Queue::fake();
        $user = new class extends User
        {
            public function save(array $options = []): bool
            {
                return true;
            }
        };
        $user->forceFill(['id' => 987654321, 'name' => 'Emily Carter', 'email' => 'emily@example.com']);

        app(MarketingConsent::class)->record($user, false, 'signup_form');
        Queue::assertNothingPushed();

        app(MarketingConsent::class)->record($user, true, 'profile');
        app(MarketingConsent::class)->record($user, true, 'checkout');

        $this->assertSame('profile', $user->marketing_consent_source);
        Queue::assertPushed(SendToHub::class, 1);
        Queue::assertPushed(SendToHub::class, fn (SendToHub $job) => $job->events[0]['event'] === 'consent_changed'
            && $job->events[0]['consent']['marketing'] === true
            && $job->events[0]['consent']['source'] === 'profile');
    }

    public function test_the_page_relays_only_browser_events_for_the_signed_in_user(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->user());

        $this->postJson('/api/v1/hub/events', [
            'events' => [
                ['event' => 'page_view', 'event_id' => (string) Str::uuid(), 'ms_ago' => 1500, 'properties' => ['page_path' => '/shop', 'page_title' => 'Shop']],
                ['event' => 'order_completed', 'event_id' => (string) Str::uuid(), 'properties' => ['revenue' => 99999]],
                ['event' => 'checkout_started', 'event_id' => (string) Str::uuid(), 'properties' => ['value' => 640, 'item_count' => 1, 'product_ids' => ['12']]],
                ['event' => 'cart_viewed', 'event_id' => (string) Str::uuid(), 'properties' => ['item_count' => 2, 'cart_value' => 1280.5]],
            ],
            'attribution' => ['utm_source' => 'instagram', 'landing_page' => '/design-studio'],
        ], ['X-Timezone' => 'America/New_York'])
            ->assertStatus(202)
            ->assertJson(['accepted' => 3]);

        Queue::assertPushed(SendToHub::class, function (SendToHub $job) {
            [$view, $checkout, $cart] = $job->events;

            return count($job->events) === 3
                && $view['event'] === 'page_view'
                && $view['properties'] === ['path' => '/shop']
                && $view['user']['id'] === '987654321'
                && $view['user']['timezone'] === 'America/New_York'
                && $view['attribution'] === ['utm_source' => 'instagram', 'landing_page' => '/design-studio']
                && $checkout['event'] === 'checkout_started'
                && $checkout['properties'] === ['cart_value' => 640, 'item_count' => 1]
                && $cart['event'] === 'cart_viewed'
                && $cart['properties'] === ['cart_value' => 1280.5, 'item_count' => 2];
        });
    }

    public function test_the_relay_needs_a_signed_in_user(): void
    {
        $this->postJson('/api/v1/hub/events', [
            'events' => [['event' => 'page_view', 'event_id' => (string) Str::uuid()]],
        ])->assertStatus(401);
    }

    public function test_a_guest_relays_only_visitor_events_under_an_anonymous_id(): void
    {
        Queue::fake();
        $visitorId = (string) Str::uuid();

        $this->postJson('/api/v1/hub/visitor-events', [
            'visitor_id' => $visitorId,
            'events' => [
                ['event' => 'page_view', 'event_id' => (string) Str::uuid(), 'properties' => ['page_path' => '/design-studio']],
                ['event' => 'cart_viewed', 'event_id' => (string) Str::uuid(), 'properties' => ['cart_value' => 100]],
                ['event' => 'auth_prompt_shown', 'event_id' => (string) Str::uuid(), 'properties' => ['reason' => 'save_design', 'target_path' => '/x']],
            ],
            'attribution' => ['utm_source' => 'pinterest'],
        ], ['X-Timezone' => 'Europe/London'])
            ->assertStatus(202)
            ->assertJson(['accepted' => 2]);

        Queue::assertPushed(SendToHub::class, function (SendToHub $job) use ($visitorId) {
            [$view, $prompt] = $job->events;

            return count($job->events) === 2
                && $view['user'] === ['id' => 'anon_'.$visitorId, 'timezone' => 'Europe/London']
                && ! array_key_exists('consent', $view)
                && $view['properties'] === ['path' => '/design-studio']
                && $view['attribution'] === ['utm_source' => 'pinterest']
                && $prompt['event'] === 'auth_prompt_shown'
                && $prompt['properties'] === ['reason' => 'save_design'];
        });
    }

    public function test_a_guest_and_a_customer_without_an_address_are_placed_by_their_ip(): void
    {
        Queue::fake();
        $this->mock(GeoIp::class)->shouldReceive('lookup')->with('203.0.113.7')
            ->andReturn(['country' => 'US', 'region' => 'Colorado', 'city' => 'Denver']);
        $visitorId = (string) Str::uuid();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->postJson('/api/v1/hub/visitor-events', [
            'visitor_id' => $visitorId,
            'events' => [['event' => 'page_view', 'event_id' => (string) Str::uuid(), 'properties' => ['page_path' => '/shop']]],
        ])->assertStatus(202);
        $request = \Illuminate\Http\Request::create('/api/v1/login', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']);
        app(HubEvents::class)->send('login', $this->user(), ['method' => 'email'], $request);

        $place = ['country' => 'US', 'region' => 'Colorado', 'city' => 'Denver'];
        Queue::assertPushed(SendToHub::class, fn (SendToHub $job) => $job->events[0]['user'] === ['id' => 'anon_'.$visitorId] + $place);
        Queue::assertPushed(SendToHub::class, fn (SendToHub $job) => $job->events[0]['event'] === 'login'
            && array_intersect_key($job->events[0]['user'], $place) === $place);
    }

    public function test_an_admin_request_does_not_place_the_customer(): void
    {
        Queue::fake();
        $this->mock(GeoIp::class)->shouldNotReceive('lookup');
        $admin = $this->user(['id' => 987654322, 'email' => 'admin@example.com']);
        $request = \Illuminate\Http\Request::create('/admin/users/1', 'DELETE', server: ['REMOTE_ADDR' => '203.0.113.7']);
        $request->setUserResolver(fn () => $admin);

        app(HubEvents::class)->send('account_deleted', $this->user(), [], $request);

        Queue::assertPushed(SendToHub::class, fn (SendToHub $job) => ! array_key_exists('country', $job->events[0]['user']));
    }

    public function test_geoip_skips_private_addresses_and_a_missing_database(): void
    {
        config(['hub.geoip_path' => storage_path('framework/testing/no-such.mmdb')]);
        GeoIp::forget();

        $this->assertSame([], (new GeoIp)->lookup('127.0.0.1'));
        $this->assertSame([], (new GeoIp)->lookup('10.1.2.3'));
        $this->assertSame([], (new GeoIp)->lookup(null));
        $this->assertSame([], (new GeoIp)->lookup('8.8.8.8'));
    }

    public function test_a_guest_relay_needs_a_uuid_visitor_id(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/hub/visitor-events', [
            'visitor_id' => 'not-a-uuid',
            'events' => [['event' => 'page_view', 'event_id' => (string) Str::uuid()]],
        ])->assertStatus(422);

        Queue::assertNothingPushed();
    }

    public function test_sign_up_and_login_carry_the_guest_anonymous_id(): void
    {
        Queue::fake();
        $visitorId = (string) Str::uuid();
        $request = \Illuminate\Http\Request::create('/api/v1/register', 'POST', server: ['HTTP_X_VISITOR_ID' => $visitorId]);

        app(HubEvents::class)->send('sign_up', $this->user(), ['method' => 'email'], $request);
        app(HubEvents::class)->send('cart_item_added', $this->user(), ['product_id' => '12'], $request);

        Queue::assertPushed(SendToHub::class, fn (SendToHub $job) => $job->events[0]['event'] === 'sign_up'
            && $job->events[0]['properties'] === ['method' => 'email', 'anon_id' => 'anon_'.$visitorId]);
        Queue::assertPushed(SendToHub::class, fn (SendToHub $job) => $job->events[0]['event'] === 'cart_item_added'
            && $job->events[0]['properties'] === ['product_id' => '12']);
    }

    private function user(array $attributes = []): User
    {
        return (new User)->forceFill(array_merge([
            'id' => 987654321,
            'name' => 'Emily Carter',
            'email' => 'emily@example.com',
        ], $attributes));
    }

    private function event(array $overrides = []): array
    {
        return array_merge([
            'event_id' => (string) Str::uuid(),
            'event' => 'page_view',
            'occurred_at' => '2026-12-05T10:00:00Z',
            'user' => ['id' => '42', 'email' => 'you@example.com'],
        ], $overrides);
    }
}
