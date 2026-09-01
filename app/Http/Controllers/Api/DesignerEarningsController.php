<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesignerEarningsController extends Controller
{
    /**
     * Accrued designer commission + royalties from sold products.
     * Sourced from order_items where the product belongs to the auth user.
     */
    public function earnings(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->get('per_page', 15)));

        $paidStatuses = ['paid', 'completed', 'shipped', 'success'];

        $baseQuery = OrderItem::query()
            ->whereHas('product', fn ($q) => $q->where('user_id', $user->id))
            ->whereHas('order', fn ($q) => $q->whereIn('payment_status', $paidStatuses));

        $totals = (clone $baseQuery)
            ->selectRaw('
                count(*) as sales_count,
                coalesce(sum(amount), 0) as sales_amount,
                coalesce(sum(commission), 0) as commission,
                coalesce(sum(royalties), 0) as royalties
            ')
            ->first();

        $commission = (float) ($totals->commission ?? 0);
        $royalties = (float) ($totals->royalties ?? 0);

        $items = (clone $baseQuery)
            ->with([
                'order:id,order_number,payment_status,created_at',
                'product:id,name,user_id',
            ])
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Designer earnings retrieved',
            'data' => [
                'totals' => [
                    'commission' => $commission,
                    'royalties' => $royalties,
                    'total_earned' => round($commission + $royalties, 2),
                    'sales_count' => (int) ($totals->sales_count ?? 0),
                    'sales_amount' => (float) ($totals->sales_amount ?? 0),
                ],
                'items' => $items->getCollection()->map(function (OrderItem $item) {
                    $commission = (float) ($item->commission ?? 0);
                    $royalties = (float) ($item->royalties ?? 0);

                    return [
                        'id' => $item->id,
                        'order_id' => $item->order_id,
                        'order_number' => $item->order?->order_number
                            ?? $item->order_number
                            ?? null,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product?->name,
                        'amount' => (float) ($item->amount ?? 0),
                        'commission' => $commission,
                        'royalties' => $royalties,
                        'total_earned' => round($commission + $royalties, 2),
                        'payment_status' => $item->order?->payment_status,
                        'created_at' => $item->created_at,
                    ];
                }),
                'pagination' => [
                    'current_page' => $items->currentPage(),
                    'last_page' => $items->lastPage(),
                    'per_page' => $items->perPage(),
                    'total' => $items->total(),
                ],
            ],
        ]);
    }
}
