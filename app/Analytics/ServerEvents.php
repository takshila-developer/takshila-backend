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
     * @param  string  $designId  Studio design of the first custom item
     * @param  string  $paymentMethod  Stripe payment method type: card, klarna, affirm, amazon_pay, afterpay_clearpay…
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
        ], [
            // Same order id = same event: a webhook delivered twice is counted once.
            'insert_id' => 'order_completed:'.$orderId,
            // Top-level revenue fields make the order appear in Amplitude revenue charts.
            'revenue' => $revenue,
            'price' => $revenue,
            'quantity' => 1,
            'revenueType' => 'purchase',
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

    /** Call right after orderCompleted with the customer's new totals from the database. */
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
}
