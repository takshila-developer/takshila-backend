<?php

namespace Tests\Feature;

use App\Analytics\Actor;
use App\Analytics\ServerEvents;
use App\Http\Middleware\CaptureAmplitudeDevice;
use App\Jobs\SendToAmplitude;
use App\Models\NewsletterSubscription;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Models\OrderSubmission;
use App\Models\User;
use App\Services\Analytics\NewsletterAnalyticsService;
use App\Services\Analytics\OrderAnalyticsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AmplitudeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'amplitude.api_key' => 'test-key',
            'amplitude.enabled' => true,
            'amplitude.endpoint' => 'https://api2.amplitude.com',
            'amplitude.queue' => 'default',
            'queue.default' => 'sync',
        ]);
    }

    public function test_order_completed_is_queued_on_the_configured_queue(): void
    {
        Queue::fake();

        app(ServerEvents::class)->orderCompleted(Actor::user(987654321, 'device-abc123'), orderId: 'TKS-2026-0157', revenue: 2313, currency: 'USD');

        Queue::assertPushedOn('default', SendToAmplitude::class, fn ($job) => $job->event['event_type'] === 'order_completed');
    }

    public function test_order_completed_sends_revenue_and_dedup_id(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);

        app(ServerEvents::class)->orderCompleted(
            Actor::user(987654321, 'device-abc123'),
            orderId: 'TKS-2026-0157',
            revenue: 2313,
            currency: 'USD',
            itemCount: 1,
            hasCustomDesign: true,
            coupon: 'SPELL13',
            productId: '3794',
        );

        Http::assertSent(function (Request $request) {
            $e = $request['events'][0];

            return $request->url() === 'https://api2.amplitude.com/2/httpapi'
                && $request['api_key'] === 'test-key'
                && $e['event_type'] === 'order_completed'
                && $e['user_id'] === '987654321'
                && $e['device_id'] === 'device-abc123'
                && $e['insert_id'] === 'order_completed:TKS-2026-0157'
                && $e['revenue'] === 2313
                && $e['price'] === 2313
                && $e['quantity'] === 1
                && $e['productId'] === '3794'
                && $e['revenueType'] === 'purchase'
                && $e['event_properties']['coupon'] === 'SPELL13'
                && $e['event_properties']['has_custom_design'] === true
                && ! array_key_exists('payment_method', $e['event_properties']); // nulls are dropped
        });
    }

    public function test_identify_sets_user_properties(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);

        app(ServerEvents::class)->setInternal(Actor::user(7), true);

        Http::assertSent(fn (Request $r) => $r['events'][0]['event_type'] === '$identify'
            && $r['events'][0]['user_properties'] === ['$set' => ['is_internal' => true]]);
    }

    public function test_invalid_payload_is_logged_and_not_retried(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['error' => 'Invalid field'], 400)]);
        $job = new SendToAmplitude(['event_type' => 'order_completed', 'user_id' => '1']);
        $job->withFakeQueueInteractions();

        $job->handle();

        $job->assertFailed();
    }

    public function test_rate_limit_throws_so_the_queue_retries(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response([], 429)]);

        $this->expectException(\RuntimeException::class);
        (new SendToAmplitude(['event_type' => 'order_completed', 'user_id' => '1']))->handle();
    }

    public function test_nothing_is_sent_when_disabled(): void
    {
        config(['amplitude.enabled' => false]);
        Http::fake();

        app(ServerEvents::class)->cadApproved(Actor::user(1), orderId: 'TKS-1', revisionNumber: 1);

        Http::assertNothingSent();
    }

    public function test_staff_and_portal_roles_are_internal(): void
    {
        $role = fn (string $guard) => (new Role)->forceFill(['name' => 'x', 'guard_name' => $guard]);
        $user = fn (string $email, array $roles) => (new User)
            ->forceFill(['email' => $email])
            ->setRelation('roles', collect($roles));

        $this->assertTrue($user('ana@takshila.co', [])->isInternalForAnalytics());
        $this->assertTrue($user('ana@TAKSHILA.CO', [])->isInternalForAnalytics());
        $this->assertTrue($user('ops@gmail.com', [$role('admin')])->isInternalForAnalytics());
        $this->assertFalse($user('maya@gmail.com', [$role('web')])->isInternalForAnalytics());
        $this->assertFalse($user('maya@takshila.co.evil.com', [])->isInternalForAnalytics());
    }

    public function test_nothing_is_sent_about_takshila_co_accounts(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);
        $this->assertTrue(User::isStaffEmail(' Ana@Takshila.co '));
        $this->assertFalse(User::isStaffEmail('ana@takshila.co.uk'));
        $this->assertFalse(User::isStaffEmail(null));

        DB::beginTransaction();
        try {
            $staff = User::factory()->create(['email' => 'qa-'.Str::random(8).'@takshila.co']);
            app(ServerEvents::class)->orderCompleted(Actor::user($staff->id, 'device-abc123'), orderId: 'TKS-1', revenue: 900, currency: 'USD');
            app(ServerEvents::class)->setInternal(Actor::user($staff->id), true);
        } finally {
            DB::rollBack();
        }

        Http::assertNothingSent();
    }

    public function test_invalid_device_header_is_dropped(): void
    {
        $request = \Illuminate\Http\Request::create('/api/x', 'GET', server: ['HTTP_X_AMPLITUDE_DEVICE_ID' => '<script>']);
        (new CaptureAmplitudeDevice)->handle($request, fn () => response('ok'));
        $this->assertNull($request->header('X-Amplitude-Device-Id'));

        $request = \Illuminate\Http\Request::create('/api/x', 'GET', server: ['HTTP_X_AMPLITUDE_DEVICE_ID' => 'a1b2c3d4-e5f6']);
        (new CaptureAmplitudeDevice)->handle($request, fn () => response('ok'));
        $this->assertSame('a1b2c3d4-e5f6', $request->header('X-Amplitude-Device-Id'));
    }

    public function test_actor_needs_an_identity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Actor;
    }

    public function test_order_completed_sends_product_ids_as_a_list(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);

        app(ServerEvents::class)->orderCompleted(Actor::user(987654321), orderId: 'TKS-1', revenue: 900, currency: 'USD', productIds: ['12', '12', '40']);

        Http::assertSent(fn (Request $r) => $r['events'][0]['event_properties']['product_ids'] === ['12', '12', '40']
            && ! array_key_exists('productId', $r['events'][0])); // a null top-level field is not sent
    }

    public function test_order_refunded_sends_negative_revenue(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);

        app(ServerEvents::class)->orderRefunded(Actor::user(987654321), orderId: 'TKS-1', refundAmount: 120.5, currency: 'USD', isPartial: false);

        Http::assertSent(function (Request $r) {
            $e = $r['events'][0];

            return $e['event_type'] === 'order_refunded'
                && $e['revenue'] == -120.5
                && $e['price'] == -120.5
                && $e['revenueType'] === 'refund'
                && $e['insert_id'] === 'order_refunded:TKS-1:120.5'
                && $e['event_properties']['is_partial'] === false;
        });
    }

    public function test_cad_submitted_belongs_to_the_customer(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);
        $order = $this->order(['created_at' => now()->subHours(30)]);
        $item = (new OrderItem)->forceFill(['id' => 77]);

        app(OrderAnalyticsService::class)->cadSubmitted($order, $item, (new OrderSubmission)->forceFill(['version' => 2]));

        Http::assertSent(function (Request $r) {
            $e = $r['events'][0];

            return $e['event_type'] === 'cad_submitted'
                && $e['user_id'] === '987654321'
                && $e['device_id'] === 'device-abc123'
                && $e['insert_id'] === 'cad_submitted:77:2'
                && $e['event_properties']['order_id'] === 'ORD-TEST-1'
                && $e['event_properties']['order_item_id'] === '77'
                && $e['event_properties']['revision_number'] === 2
                && abs($e['event_properties']['hours_since_order'] - 30) < 0.2;
        });
    }

    public function test_order_shipped_is_sent_for_the_first_piece_only(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);
        $order = $this->order();
        $first = $this->piece($order, 1, ['shipping' => 'in_progress', 'delivered' => 'pending']);
        $this->piece($order, 2, ['shipping' => 'pending', 'delivered' => 'pending']);

        app(OrderAnalyticsService::class)->itemShipped($first, 'https://www.fedex.com/fedextrack/?trknbr=7712');

        Http::assertSent(function (Request $r) {
            $e = $r['events'][0];

            return $e['event_type'] === 'order_shipped'
                && $e['insert_id'] === 'order_shipped:ORD-TEST-1'
                && $e['event_properties'] === ['order_id' => 'ORD-TEST-1', 'carrier' => 'fedex', 'has_tracking' => true];
        });

        Http::fake();
        $order = $this->order();
        $this->piece($order, 1, ['shipping' => 'completed', 'delivered' => 'in_progress']);
        $second = $this->piece($order, 2, ['shipping' => 'in_progress', 'delivered' => 'pending']);

        app(OrderAnalyticsService::class)->itemShipped($second, '1Z999AA10123456784');

        Http::assertNothingSent();
    }

    public function test_order_delivered_waits_for_the_last_piece(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);
        // No user id: is_first_order needs the database, the rest doesn't.
        $order = $this->order(['user_id' => null]);
        $first = $this->piece($order, 1, ['shipping' => 'completed', 'delivered' => 'completed']);
        $second = $this->piece($order, 2, ['shipping' => 'completed', 'delivered' => 'in_progress']);

        app(OrderAnalyticsService::class)->itemDelivered($first);
        Http::assertNothingSent();

        $second->stages->firstWhere('stage', 'delivered')->status = 'completed';
        app(OrderAnalyticsService::class)->itemDelivered($second);

        Http::assertSent(fn (Request $r) => $r['events'][0]['event_type'] === 'order_delivered'
            && $r['events'][0]['device_id'] === 'device-abc123'
            && $r['events'][0]['insert_id'] === 'order_delivered:ORD-TEST-1'
            && $r['events'][0]['event_properties']['days_since_order'] === 20);
    }

    public function test_order_cancelled_only_for_paid_orders(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);

        app(OrderAnalyticsService::class)->orderCancelled($this->order(), 'pending', 'admin');
        Http::assertNothingSent();

        app(OrderAnalyticsService::class)->orderCancelled($this->order(), 'paid', 'admin');
        Http::assertSent(fn (Request $r) => $r['events'][0]['event_type'] === 'order_cancelled'
            && $r['events'][0]['insert_id'] === 'order_cancelled:ORD-TEST-1'
            && $r['events'][0]['event_properties'] === ['order_id' => 'ORD-TEST-1', 'cancelled_by' => 'admin']);
    }

    public function test_newsletter_subscribe_and_unsubscribe_set_marketing_opt_in(): void
    {
        Http::fake(['api2.amplitude.com/*' => Http::response(['code' => 200], 200)]);
        $request = \Illuminate\Http\Request::create('/api/v1/newsletter', 'POST', server: ['HTTP_X_AMPLITUDE_DEVICE_ID' => 'device-abc123']);
        $request->setUserResolver(fn () => (new User)->forceFill(['id' => 987654321]));

        app(NewsletterAnalyticsService::class)->subscribed($request, 'footer');
        app(NewsletterAnalyticsService::class)->unsubscribed((new NewsletterSubscription)->forceFill(['user_id' => 987654321]));

        Http::assertSent(fn (Request $r) => $r['events'][0]['event_type'] === 'newsletter_signed_up'
            && $r['events'][0]['user_id'] === '987654321'
            && $r['events'][0]['device_id'] === 'device-abc123'
            && $r['events'][0]['event_properties'] === ['source' => 'footer']);
        Http::assertSent(fn (Request $r) => $r['events'][0]['event_type'] === '$identify'
            && $r['events'][0]['user_properties'] === ['$set' => ['marketing_opt_in' => true]]);
        Http::assertSent(fn (Request $r) => $r['events'][0]['event_type'] === '$identify'
            && $r['events'][0]['user_properties'] === ['$set' => ['marketing_opt_in' => false]]);
    }

    private function order(array $attributes = []): Order
    {
        $order = (new Order)->forceFill(array_merge([
            'id' => 900001,
            'user_id' => 987654321,
            'order_number' => 'ORD-TEST-1',
            'amplitude_device_id' => 'device-abc123',
            'created_at' => now()->subDays(20),
        ], $attributes));
        $order->setRelation('items', collect());

        return $order;
    }

    /** An order item with its stages (stage key => status), added to the order's items. */
    private function piece(Order $order, int $id, array $stages): OrderItem
    {
        $item = (new OrderItem)->forceFill(['id' => $id, 'order_id' => $order->id]);
        $item->setRelation('order', $order);
        $item->setRelation('stages', collect($stages)->map(
            fn (string $status, string $stage) => (new OrderStage)->forceFill(['stage' => $stage, 'status' => $status]),
        )->values());
        $order->setRelation('items', $order->items->push($item));

        return $item;
    }
}
