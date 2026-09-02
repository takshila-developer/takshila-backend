@php
    $pricing = $pricing ?? app(\App\Services\Order\OrderItemPricingAllocator::class)->forItem($order, $item);
    $paid = (float) ($pricing['paid_amount'] ?? $item->amount ?? 0);
    $list = (float) ($pricing['list_amount'] ?? $item->amount ?? 0);
    $discount = (float) ($pricing['discount_share'] ?? 0);
@endphp

<span class="fw-semibold">${{ number_format($paid, 2) }}</span>
@if ($discount > 0)
    <br><small class="text-muted text-decoration-line-through">${{ number_format($list, 2) }}</small>
    <br><small class="text-success">{{ $order->discount_code ?: 'Promo' }} · −${{ number_format($discount, 2) }}</small>
@endif
