<?php

namespace App\Services\Analytics;

use App\Analytics\Actor;
use App\Analytics\ServerEvents;
use App\Hub\HubEvents;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Models\OrderSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Server-side Amplitude events for orders, payments, CAD reviews and delivery, and the
 * order moments the Takshila hub needs.
 *
 * Every method swallows its own errors: analytics must never break a payment
 * callback or a customer action. Sending itself is queued (SendToAmplitude, SendToHub).
 * Events about an order belong to its customer, never to the admin or artisan
 * whose request triggered them.
 */
class OrderAnalyticsService
{
    /** Payment statuses that count as a real purchase for customer totals. */
    private const PURCHASED_STATUSES = ['paid', 'shipped', 'completed'];

    /** The only delivery option offered today (free insured shipping). */
    private const DELIVERY_OPTION = 'insured_standard';

    /** Checkout charges in USD only. */
    private const CURRENCY = 'USD';

    /** Carriers recognised in tracking links (order_shipped.carrier). */
    private const CARRIERS = ['fedex', 'ups', 'usps', 'dhl', 'bluedart', 'delhivery', 'dtdc', 'aramex', 'indiapost'];

    public function __construct(private ServerEvents $events, private HubEvents $hub) {}

    /**
     * order_completed + customer totals. Call once, when the order first becomes paid.
     *
     * @param  array<int, string>  $paymentMethodTypes  Stripe checkout session payment_method_types
     */
    public function orderPaid(Order $order, ?string $currency, array $paymentMethodTypes = []): void
    {
        $this->toHub('order_completed', $order, ['value' => round((float) $order->amount, 2)]);

        try {
            $actor = $this->actorForOrder($order);
            if ($actor === null) {
                return;
            }

            $order->loadMissing('items.product.category', 'items.product.designSession');
            $items = $order->items;
            $designItem = $items->first(fn (OrderItem $item) => $item->product?->designSession !== null);
            $firstItem = $designItem ?? $items->first();

            $isFirstOrder = $order->user_id === null
                ? null
                : ! Order::query()
                    ->where('user_id', $order->user_id)
                    ->where('id', '!=', $order->id)
                    ->whereIn('payment_status', self::PURCHASED_STATUSES)
                    ->exists();

            $this->events->orderCompleted(
                actor: $actor,
                orderId: (string) $order->order_number,
                revenue: round((float) $order->amount, 2),
                currency: strtoupper($currency ?: 'usd'),
                itemCount: $items->count(),
                productTypeSlug: $this->productTypeSlug($firstItem),
                hasCustomDesign: $designItem !== null,
                designId: $designItem?->product?->analyticsDesignId(),
                isFirstOrder: $isFirstOrder,
                coupon: $order->discount_code ?: null,
                discountAmount: $order->discount_amount !== null ? round((float) $order->discount_amount, 2) : null,
                deliveryOption: self::DELIVERY_OPTION,
                paymentMethod: count($paymentMethodTypes) === 1 ? (string) $paymentMethodTypes[0] : null,
                productIds: $this->productIds($order),
                productId: $firstItem?->product_id !== null ? (string) $firstItem->product_id : null,
            );

            $this->updateTotals($order, $actor, $this->country($order));
        } catch (Throwable $e) {
            $this->logFailure('order_completed', $order, $e);
        }
    }

    /** checkout_payment_cancelled: the customer backed out of the Stripe payment page. */
    public function paymentCancelled(Order $order, ?string $currency): void
    {
        $this->toHub('checkout_payment_cancelled', $order, ['reason' => 'left_payment_page']);

        try {
            $actor = $this->actorForOrder($order);
            if ($actor === null) {
                return;
            }

            $this->events->checkoutPaymentCancelled(
                actor: $actor,
                orderId: (string) $order->order_number,
                value: round((float) $order->amount, 2),
                currency: strtoupper($currency ?: 'usd'),
            );
        } catch (Throwable $e) {
            $this->logFailure('checkout_payment_cancelled', $order, $e);
        }
    }

    /** cad_approved / cad_changes_requested, sent from the customer's review request. */
    public function cadReviewed(Request $request, Order $order, OrderSubmission $submission, ?OrderItem $item, bool $approved): void
    {
        try {
            $actor = $this->actorForOrder($order, $request);
            if ($actor === null) {
                return;
            }

            $item?->loadMissing('product.category', 'product.designSession');
            $sentAt = $submission->submitted_at ?? $submission->created_at;
            $sentAt = $sentAt ? Carbon::parse($sentAt) : null;
            $hours = $sentAt ? round($sentAt->diffInMinutes(now(), true) / 60, 1) : null;
            $revision = (int) ($submission->version ?: 1);
            $designId = $item?->product?->analyticsDesignId();

            if ($approved) {
                $this->events->cadApproved(
                    actor: $actor,
                    orderId: (string) $order->order_number,
                    revisionNumber: $revision,
                    hoursToApprove: $hours,
                    designId: $designId,
                    productTypeSlug: $this->productTypeSlug($item),
                );

                return;
            }

            $this->events->cadChangesRequested(
                actor: $actor,
                orderId: (string) $order->order_number,
                revisionNumber: $revision,
                hoursToRespond: $hours,
                designId: $designId,
            );
        } catch (Throwable $e) {
            $this->logFailure($approved ? 'cad_approved' : 'cad_changes_requested', $order, $e);
        }
    }

    /** cad_submitted: the studio or the artisan uploaded a CAD revision for the customer to review. */
    public function cadSubmitted(Order $order, OrderItem $item, OrderSubmission $submission): void
    {
        try {
            $actor = $this->actorForOrder($order);
            if ($actor === null) {
                return;
            }

            $this->events->cadSubmitted(
                actor: $actor,
                orderId: (string) $order->order_number,
                orderItemId: (string) $item->id,
                revisionNumber: (int) ($submission->version ?: 1),
                hoursSinceOrder: $order->created_at ? round(Carbon::parse($order->created_at)->diffInMinutes(now(), true) / 60, 1) : null,
            );
        } catch (Throwable $e) {
            $this->logFailure('cad_submitted', $order, $e);
        }
    }

    /**
     * order_shipped, once per order: when its first piece ships. Pass the item with a fresh `order`
     * relation (its other items are loaded here).
     */
    public function itemShipped(OrderItem $item, ?string $trackingNumber = null): void
    {
        $order = $item->order;
        if ($order === null) {
            return;
        }

        try {
            $actor = $this->actorForOrder($order);
            if ($actor === null) {
                return;
            }

            $order->loadMissing('items.stages');
            if ($order->items->contains(fn (OrderItem $other) => $other->id !== $item->id && $this->hasShipped($other))) {
                return;
            }

            $tracking = trim((string) ($trackingNumber ?: (is_array($item->tracking_info) ? ($item->tracking_info['tracking_number'] ?? '') : '')));

            $this->events->orderShipped(
                actor: $actor,
                orderId: (string) $order->order_number,
                hasTracking: $tracking !== '',
                carrier: $this->carrier($tracking),
            );
        } catch (Throwable $e) {
            $this->logFailure('order_shipped', $order, $e);
        }
    }

    /**
     * order_delivered, once per order: when its last piece is delivered. Pass the item with a
     * fresh `order` relation (its items are loaded here).
     */
    public function itemDelivered(OrderItem $item): void
    {
        $order = $item->order;
        if ($order === null) {
            return;
        }

        try {
            $actor = $this->actorForOrder($order);
            if ($actor === null) {
                return;
            }

            $order->loadMissing('items.stages');
            $stillOnTheWay = $order->items->contains(fn (OrderItem $piece) => $piece->stages->contains(
                fn (OrderStage $stage) => $stage->systemKey() === OrderStage::KEY_DELIVERED && $stage->status !== 'completed',
            ));
            if ($stillOnTheWay) {
                return;
            }

            $this->toHub('order_delivered', $order);

            $this->events->orderDelivered(
                actor: $actor,
                orderId: (string) $order->order_number,
                daysSinceOrder: $order->created_at ? (int) Carbon::parse($order->created_at)->diffInDays(now(), true) : null,
                isFirstOrder: $order->user_id === null
                    ? null
                    : ! Order::query()
                        ->where('user_id', $order->user_id)
                        ->where('id', '<', $order->id)
                        ->whereIn('payment_status', self::PURCHASED_STATUSES)
                        ->exists(),
            );
        } catch (Throwable $e) {
            $this->logFailure('order_delivered', $order, $e);
        }
    }

    /**
     * order_cancelled, only for an order that had been paid: an unpaid order abandoned on Stripe
     * already sent checkout_payment_cancelled.
     */
    public function orderCancelled(Order $order, ?string $previousStatus, string $cancelledBy, ?string $reason = null): void
    {
        if (! in_array($previousStatus, self::PURCHASED_STATUSES, true)) {
            return;
        }

        $this->toHub('order_cancelled', $order);

        try {
            $actor = $this->actorForOrder($order);
            if ($actor === null) {
                return;
            }

            $this->events->orderCancelled(
                actor: $actor,
                orderId: (string) $order->order_number,
                cancelledBy: $cancelledBy,
                reason: $reason,
            );
        } catch (Throwable $e) {
            $this->logFailure('order_cancelled', $order, $e);
        }
    }

    /**
     * order_refunded (negative revenue) and the customer's totals without the order. Sent when an
     * order's payment_status becomes refunded, which is a full refund.
     */
    public function orderRefunded(Order $order): void
    {
        $this->toHub('order_refunded', $order, ['value' => round((float) $order->amount, 2)]);

        try {
            $actor = $this->actorForOrder($order);
            if ($actor === null) {
                return;
            }

            $this->events->orderRefunded(
                actor: $actor,
                orderId: (string) $order->order_number,
                refundAmount: round((float) $order->amount, 2),
                currency: self::CURRENCY,
                isPartial: false,
            );

            $this->updateTotals($order, $actor);
        } catch (Throwable $e) {
            $this->logFailure('order_refunded', $order, $e);
        }
    }

    /** orders_count and lifetime_revenue from the customer's paid orders in the database. */
    private function updateTotals(Order $order, Actor $actor, ?string $country = null): void
    {
        if ($order->user_id === null) {
            return;
        }

        $purchases = Order::query()
            ->where('user_id', $order->user_id)
            ->whereIn('payment_status', self::PURCHASED_STATUSES);

        $this->events->updateCustomerTotals(
            $actor,
            (clone $purchases)->count(),
            round((float) (clone $purchases)->sum('amount'), 2),
            $country,
        );
    }

    /** A piece has shipped once it has tracking, its shipping step is done or its delivery has started. */
    private function hasShipped(OrderItem $item): bool
    {
        if (! empty($item->tracking_info)) {
            return true;
        }

        return $item->stages->contains(fn (OrderStage $stage) => match ($stage->systemKey()) {
            OrderStage::KEY_SHIPPING => $stage->status === 'completed',
            OrderStage::KEY_DELIVERED => $stage->status !== 'pending',
            default => false,
        });
    }

    /** Carrier from a tracking link (fedex, ups…, else the link's host); null for a bare tracking number. */
    private function carrier(string $tracking): ?string
    {
        $host = strtolower((string) parse_url($tracking, PHP_URL_HOST));
        if ($host === '') {
            return null;
        }

        $labels = explode('.', $host);
        foreach (self::CARRIERS as $carrier) {
            if (in_array($carrier, $labels, true)) {
                return $carrier;
            }
        }

        return preg_replace('/^www\./', '', $host);
    }

    /** @return list<string> product ids as strings, one per piece */
    private function productIds(Order $order): array
    {
        return $order->items
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();
    }

    /**
     * The same moment for the Takshila hub, about the order's customer.
     *
     * @param  array<string, scalar>  $properties
     */
    private function toHub(string $event, Order $order, array $properties = []): void
    {
        if (! HubEvents::enabled() || $order->user_id === null) {
            return;
        }

        try {
            $user = $order->user;
            if ($user !== null) {
                $this->hub->send($event, $user, ['order_id' => (string) $order->order_number, ...$properties]);
            }
        } catch (Throwable $e) {
            Log::warning('Hub event not queued', ['event' => $event, 'order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * The order's customer, plus the browser device id: from the current request when
     * the browser made it, otherwise the one stored at checkout (Stripe redirects
     * carry no app headers).
     */
    private function actorForOrder(Order $order, ?Request $request = null): ?Actor
    {
        $deviceId = $request?->header('X-Amplitude-Device-Id') ?: $order->amplitude_device_id;
        $userId = $order->user_id !== null ? (string) $order->user_id : null;

        if ($userId === null && ! $deviceId) {
            return null;
        }

        return new Actor($userId, $deviceId ?: null);
    }

    private function productTypeSlug(?OrderItem $item): ?string
    {
        $product = $item?->product;
        if ($product === null) {
            return null;
        }

        $meta = is_array($product->meta_data)
            ? $product->meta_data
            : (json_decode((string) $product->meta_data, true) ?: []);

        return $meta['product_type_slug'] ?? $product->category?->slug;
    }

    private function country(Order $order): ?string
    {
        $address = $order->shipping_address;
        if (is_string($address)) {
            $address = json_decode($address, true);
        }

        $country = is_array($address) ? ($address['country'] ?? null) : null;

        return $country !== null && $country !== '' ? (string) $country : null;
    }

    private function logFailure(string $event, Order $order, Throwable $e): void
    {
        Log::warning('Amplitude event not queued', [
            'event' => $event,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'error' => $e->getMessage(),
        ]);
    }
}
