<?php

// GENERATED FILE. Do not edit by hand.
// Source: analytics/new-site-events.json  ·  Regenerate: python3 analytics/build_tracking_sdk.py

namespace App\Analytics;

/**
 * Server-side Takshila events. Inject this class (or resolve it with app(ServerEvents::class))
 * and call it from the payment webhook, the CAD approval handler and account creation.
 * Everything is queued; nothing here blocks the request.
 */
class ServerEvents
{
    public function __construct(private Amplitude $amplitude) {}

    /**
     * **P0** · Payment succeeds. Send from the server once per order, with revenue, so Amplitude revenue charts work.
     *
     * @param  string  $orderId  Order number, e.g. ORD20261201…
     * @param  int|float  $revenue  Order total in USD
     * @param  string  $designId  Studio design of the first custom item
     * @param  string  $paymentMethod  Stripe payment method type: card, klarna, affirm, amazon_pay, afterpay_clearpay…
     * @param  list<string>  $productIds  Database ids (as strings) of the products, one per piece
     * @param  string  $productId  The main piece (the studio design, else the first piece); also sent as Amplitude's top-level productId
     */
    public function orderCompleted(
        Actor $actor,
        string $orderId,
        int|float $revenue,
        string $currency,
        int|float|null $itemCount = null,
        ?string $productTypeSlug = null,
        ?bool $hasCustomDesign = null,
        ?string $designId = null,
        ?bool $isFirstOrder = null,
        ?string $coupon = null,
        int|float|null $discountAmount = null,
        ?string $deliveryOption = null,
        ?string $paymentMethod = null,
        ?array $productIds = null,
        ?string $productId = null,
    ): void {
        $this->amplitude->track('order_completed', $actor, [
            'order_id' => $orderId,
            'revenue' => $revenue,
            'currency' => $currency,
            'item_count' => $itemCount,
            'product_type_slug' => $productTypeSlug,
            'has_custom_design' => $hasCustomDesign,
            'design_id' => $designId,
            'is_first_order' => $isFirstOrder,
            'coupon' => $coupon,
            'discount_amount' => $discountAmount,
            'delivery_option' => $deliveryOption,
            'payment_method' => $paymentMethod,
            'product_ids' => $productIds,
            'product_id' => $productId,
        ], [
            // Same id = same event: a retried request or a repeated click is counted once.
            'insert_id' => 'order_completed:'.$orderId,
            // Top-level revenue fields put the event in Amplitude revenue charts.
            'revenue' => $revenue,
            'price' => $revenue,
            'quantity' => 1,
            'revenueType' => 'purchase',
            'productId' => $productId,
        ]);
    }

    /**
     * **P0** · A payment attempt is declined or errors.
     *
     * @param  string  $failureCode  Stripe decline or error code
     */
    public function paymentFailed(
        Actor $actor,
        ?string $orderId = null,
        ?string $reason = null,
        ?string $paymentMethod = null,
        ?string $failureCode = null,
        int|float|null $value = null,
    ): void {
        $this->amplitude->track('payment_failed', $actor, [
            'order_id' => $orderId,
            'reason' => $reason,
            'payment_method' => $paymentMethod,
            'failure_code' => $failureCode,
            'value' => $value,
        ]);
    }

    /**
     * **P1** · The customer leaves the Stripe payment page with Back / cancel, and the order is marked cancelled.
     */
    public function checkoutPaymentCancelled(
        Actor $actor,
        string $orderId,
        int|float|null $value = null,
        ?string $currency = null,
    ): void {
        $this->amplitude->track('checkout_payment_cancelled', $actor, [
            'order_id' => $orderId,
            'value' => $value,
            'currency' => $currency,
        ]);
    }

    /**
     * **P1** · The first piece of an order ships. Once per order.
     *
     * @param  string  $carrier  From the tracking link: fedex, ups, usps, dhl… Not sent for a bare tracking number
     */
    public function orderShipped(
        Actor $actor,
        string $orderId,
        bool $hasTracking,
        ?string $carrier = null,
    ): void {
        $this->amplitude->track('order_shipped', $actor, [
            'order_id' => $orderId,
            'carrier' => $carrier,
            'has_tracking' => $hasTracking,
        ], [
            // Same id = same event: a retried request or a repeated click is counted once.
            'insert_id' => 'order_shipped:'.$orderId,
        ]);
    }

    /**
     * **P0** · The last piece of an order is delivered. Once per order.
     *
     * @param  bool  $isFirstOrder  The customer's first paid order
     */
    public function orderDelivered(
        Actor $actor,
        string $orderId,
        int|float|null $daysSinceOrder = null,
        ?bool $isFirstOrder = null,
    ): void {
        $this->amplitude->track('order_delivered', $actor, [
            'order_id' => $orderId,
            'days_since_order' => $daysSinceOrder,
            'is_first_order' => $isFirstOrder,
        ], [
            // Same id = same event: a retried request or a repeated click is counted once.
            'insert_id' => 'order_delivered:'.$orderId,
        ]);
    }

    /**
     * **P1** · A paid order is cancelled. An unpaid order the customer backs out of on Stripe sends checkout_payment_cancelled instead.
     */
    public function orderCancelled(
        Actor $actor,
        string $orderId,
        string $cancelledBy,
        ?string $reason = null,
    ): void {
        if ($cancelledBy !== null && ! in_array($cancelledBy, ['customer', 'admin'], true)) {
            throw new \InvalidArgumentException('cancelled_by must be one of: customer, admin');
        }
        $this->amplitude->track('order_cancelled', $actor, [
            'order_id' => $orderId,
            'reason' => $reason,
            'cancelled_by' => $cancelledBy,
        ], [
            // Same id = same event: a retried request or a repeated click is counted once.
            'insert_id' => 'order_cancelled:'.$orderId,
        ]);
    }

    /**
     * **P0** · An order's payment is refunded. Revenue is minus the refund, so revenue charts net it out; lifetime_revenue and, for a full refund, orders_count are updated.
     */
    public function orderRefunded(
        Actor $actor,
        string $orderId,
        int|float $refundAmount,
        string $currency,
        bool $isPartial,
    ): void {
        $this->amplitude->track('order_refunded', $actor, [
            'order_id' => $orderId,
            'refund_amount' => $refundAmount,
            'currency' => $currency,
            'is_partial' => $isPartial,
        ], [
            // Same id = same event: a retried request or a repeated click is counted once.
            'insert_id' => 'order_refunded:'.$orderId.':'.$refundAmount,
            // Top-level revenue fields put the event in Amplitude revenue charts.
            'revenue' => -$refundAmount,
            'price' => -$refundAmount,
            'quantity' => 1,
            'revenueType' => 'refund',
        ]);
    }

    /**
     * **P0** · The studio uploads a CAD for the customer to review. Each upload is a new revision.
     *
     * @param  string  $orderId  Order number
     * @param  string  $orderItemId  Order item database id
     * @param  int|float  $hoursSinceOrder  Hours since the order was placed
     */
    public function cadSubmitted(
        Actor $actor,
        string $orderId,
        string $orderItemId,
        int|float $revisionNumber,
        int|float|null $hoursSinceOrder = null,
    ): void {
        $this->amplitude->track('cad_submitted', $actor, [
            'order_id' => $orderId,
            'order_item_id' => $orderItemId,
            'revision_number' => $revisionNumber,
            'hours_since_order' => $hoursSinceOrder,
        ], [
            // Same id = same event: a retried request or a repeated click is counted once.
            'insert_id' => 'cad_submitted:'.$orderItemId.':'.$revisionNumber,
        ]);
    }

    /**
     * **P0** · The customer approves the CAD (production can start).
     *
     * @param  int|float  $hoursToApprove  Hours since the CAD was sent
     */
    public function cadApproved(
        Actor $actor,
        string $orderId,
        int|float $revisionNumber,
        int|float|null $hoursToApprove = null,
        ?string $designId = null,
        ?string $productTypeSlug = null,
    ): void {
        $this->amplitude->track('cad_approved', $actor, [
            'order_id' => $orderId,
            'revision_number' => $revisionNumber,
            'hours_to_approve' => $hoursToApprove,
            'design_id' => $designId,
            'product_type_slug' => $productTypeSlug,
        ]);
    }

    /**
     * **P0** · The customer asks for changes to the CAD.
     *
     * @param  int|float  $hoursToRespond  Hours since the CAD was sent
     */
    public function cadChangesRequested(
        Actor $actor,
        string $orderId,
        int|float $revisionNumber,
        int|float|null $hoursToRespond = null,
        ?string $designId = null,
    ): void {
        $this->amplitude->track('cad_changes_requested', $actor, [
            'order_id' => $orderId,
            'revision_number' => $revisionNumber,
            'hours_to_respond' => $hoursToRespond,
            'design_id' => $designId,
        ]);
    }

    /**
     * **P1** · A signed-in visitor subscribes and the subscription is saved (not when already subscribed). Never send the email.
     *
     * @param  string  $source  footer, popup, checkout
     */
    public function newsletterSignedUp(
        Actor $actor,
        string $source,
    ): void {
        $this->amplitude->track('newsletter_signed_up', $actor, [
            'source' => $source,
        ]);
    }

    /** Call after orderCompleted or orderRefunded with the customer's new totals from the database. */
    public function updateCustomerTotals(Actor $actor, int $ordersCount, int|float $lifetimeRevenue, ?string $country = null): void
    {
        $this->amplitude->identify($actor, [
            'orders_count' => $ordersCount,
            'lifetime_revenue' => $lifetimeRevenue,
            'country' => $country,
        ]);
    }

    /** Flag staff and test accounts so dashboards can exclude them. */
    public function setInternal(Actor $actor, bool $isInternal): void
    {
        $this->amplitude->identify($actor, ['is_internal' => $isInternal]);
    }

    /** Newsletter subscribe (true) and unsubscribe (false). */
    public function setMarketingOptIn(Actor $actor, bool $optedIn): void
    {
        $this->amplitude->identify($actor, ['marketing_opt_in' => $optedIn]);
    }
}
