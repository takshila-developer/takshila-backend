<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;

class OrderItemPricingAllocator
{
    /**
     * Split order-level discount across line items proportionally.
     *
     * @return array<int, array{list_amount: float, paid_amount: float, discount_share: float}>
     */
    public function allocate(Order $order, ?Collection $items = null): array
    {
        $items = $items ?? $order->items;

        if ($items->isEmpty()) {
            return [];
        }

        $listSubtotal = round($items->sum(fn (OrderItem $item) => (float) ($item->amount ?? 0)), 2);
        $orderSubtotal = round(
            (float) ($order->subtotal_amount ?? $listSubtotal ?: $order->amount ?? 0),
            2
        );
        $orderPaid = round((float) ($order->amount ?? $orderSubtotal), 2);
        $orderDiscount = max(0, round($orderSubtotal - $orderPaid, 2));

        if ($listSubtotal <= 0 || $orderDiscount <= 0) {
            return $items->mapWithKeys(fn (OrderItem $item) => [
                (int) $item->id => [
                    'list_amount' => round((float) ($item->amount ?? 0), 2),
                    'paid_amount' => round((float) ($item->amount ?? 0), 2),
                    'discount_share' => 0.0,
                ],
            ])->all();
        }

        $allocations = [];
        $allocatedDiscount = 0.0;
        $itemList = $items->values();
        $lastIndex = $itemList->count() - 1;

        foreach ($itemList as $index => $item) {
            $listAmount = round((float) ($item->amount ?? 0), 2);

            if ($index === $lastIndex) {
                $discountShare = round($orderDiscount - $allocatedDiscount, 2);
            } else {
                $discountShare = round($orderDiscount * ($listAmount / $listSubtotal), 2);
                $allocatedDiscount += $discountShare;
            }

            $allocations[(int) $item->id] = [
                'list_amount' => $listAmount,
                'paid_amount' => round(max(0, $listAmount - $discountShare), 2),
                'discount_share' => $discountShare,
            ];
        }

        return $allocations;
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     */
    public function sumPaidAmounts(Order $order, Collection $items): float
    {
        $allocations = $this->allocate($order, $items);

        return round(collect($allocations)->sum('paid_amount'), 2);
    }

    /**
     * @return array{list_amount: float, paid_amount: float, discount_share: float}
     */
    public function forItem(Order $order, OrderItem $item): array
    {
        $order->loadMissing('items');

        return $this->allocate($order)[(int) $item->id] ?? [
            'list_amount' => round((float) ($item->amount ?? 0), 2),
            'paid_amount' => round((float) ($item->amount ?? 0), 2),
            'discount_share' => 0.0,
        ];
    }

    public function formatOrderAmountHtml(Order $order): string
    {
        $paid = number_format((float) ($order->amount ?? 0), 2);
        $discount = (float) ($order->discount_amount ?? 0);

        if ($discount <= 0) {
            return '$'.$paid;
        }

        $subtotal = number_format((float) ($order->subtotal_amount ?? 0), 2);
        $code = e($order->discount_code ?: 'Promo');

        return '$'.$paid
            .'<br><small class="text-muted text-decoration-line-through">$'.$subtotal.'</small>'
            .'<br><small class="text-success">'.$code.' · -$'.number_format($discount, 2).'</small>';
    }

    /**
     * @param  array{list_amount: float, paid_amount: float, discount_share: float}  $pricing
     */
    public function formatItemAmountHtml(Order $order, array $pricing): string
    {
        $paid = number_format((float) ($pricing['paid_amount'] ?? 0), 2);

        if ((float) ($pricing['discount_share'] ?? 0) <= 0) {
            return '$'.$paid;
        }

        $list = number_format((float) ($pricing['list_amount'] ?? 0), 2);
        $discount = number_format((float) ($pricing['discount_share'] ?? 0), 2);
        $code = e($order->discount_code ?: 'Promo');

        return '$'.$paid
            .'<br><small class="text-muted text-decoration-line-through">$'.$list.'</small>'
            .'<br><small class="text-success">'.$code.' · -$'.$discount.'</small>';
    }
}
