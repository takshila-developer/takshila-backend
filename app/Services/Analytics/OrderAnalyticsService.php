<?php

namespace App\Services\Analytics;

use App\Analytics\Actor;
use App\Analytics\ServerEvents;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Server-side Amplitude events for orders, payments and CAD reviews.
 *
 * Every method swallows its own errors: analytics must never break a payment
 * callback or a customer action. Sending itself is queued (SendToAmplitude).
 */
class OrderAnalyticsService
{
    /** Payment statuses that count as a real purchase for customer totals. */
    private const PURCHASED_STATUSES = ['paid', 'shipped', 'completed'];

    /** The only delivery option offered today (free insured shipping). */
    private const DELIVERY_OPTION = 'insured_standard';

    public function __construct(private ServerEvents $events) {}

    /**
     * order_completed + customer totals. Call once, when the order first becomes paid.
     *
     * @param  array<int, string>  $paymentMethodTypes  Stripe checkout session payment_method_types
     */
    public function orderPaid(Order $order, ?string $currency, array $paymentMethodTypes = []): void
    {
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
            );

            if ($order->user_id !== null) {
                $purchases = Order::query()
                    ->where('user_id', $order->user_id)
                    ->whereIn('payment_status', self::PURCHASED_STATUSES);

                $this->events->updateCustomerTotals(
                    $actor,
                    (clone $purchases)->count(),
                    round((float) (clone $purchases)->sum('amount'), 2),
                    $this->country($order),
                );
            }
        } catch (Throwable $e) {
            $this->logFailure('order_completed', $order, $e);
        }
    }

    /** checkout_payment_cancelled: the customer backed out of the Stripe payment page. */
    public function paymentCancelled(Order $order, ?string $currency): void
    {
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
