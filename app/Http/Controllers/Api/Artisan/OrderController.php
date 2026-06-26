<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Concerns\AuthorizesArtisanOrderItem;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Order\OrderItemDetailPresenter;
use App\Services\Order\OrderManagePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use AuthorizesArtisanOrderItem;

    public function index(): JsonResponse
    {
        $userId = auth()->id();

        $orders = Order::query()
            ->whereHas('items.product', fn ($q) => $q->where('user_id', $userId))
            ->withCount([
                'items as artisan_items_count' => fn ($q) => $q->whereHas(
                    'product',
                    fn ($p) => $p->where('user_id', $userId)
                ),
            ])
            ->latest()
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'payment_status' => $order->payment_status,
                'artisan_items_count' => $order->artisan_items_count,
                'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
                'customer_name' => $this->customerName($order),
                'customer_email' => $this->customerEmail($order),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => ['orders' => $orders],
        ]);
    }

    public function items(int $orderId): JsonResponse
    {
        $userId = auth()->id();

        $order = Order::query()
            ->whereHas('items.product', fn ($q) => $q->where('user_id', $userId))
            ->findOrFail($orderId);

        $items = $order->items()
            ->whereHas('product', fn ($q) => $q->where('user_id', $userId))
            ->with('product')
            ->latest()
            ->get()
            ->map(function (OrderItem $item) {
                app(\App\Services\Order\OrderItemTrackingService::class)->initialize($item);
                $item->load('stages');
                $pipeline = \App\Services\Order\OrderTrackingPipeline::forOrderItem($item);

                return [
                    'id' => $item->id,
                    'order_item_number' => $item->order_item_number,
                    'product_name' => $item->product?->name ?? 'N/A',
                    'amount' => (float) ($item->amount ?? 0),
                    'commission' => (float) ($item->commission ?? 0),
                    'royalties' => (float) ($item->royalties ?? 0),
                    'tracking_pipeline' => $pipeline->key,
                    'tracking_pipeline_label' => $pipeline->label(),
                    'current_stage' => $item->stages()->where('is_active', true)->value('stage'),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'payment_status' => $order->payment_status,
                ],
                'items' => $items,
            ],
        ]);
    }

    public function manage(int $orderItemId): JsonResponse
    {
        $orderItem = $this->findArtisanOrderItem($orderItemId);
        $payload = app(OrderManagePresenter::class)->buildForApi($orderItem, (int) auth()->id());

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    public function show(int $orderItemId): JsonResponse
    {
        $orderItem = $this->findArtisanOrderItem($orderItemId);
        $payload = app(OrderItemDetailPresenter::class)->buildForApi($orderItem);

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    private function customerName(Order $order): string
    {
        $info = is_array($order->customer_info)
            ? $order->customer_info
            : (json_decode((string) $order->customer_info, true) ?? []);

        return trim(($info['firstName'] ?? '').' '.($info['lastName'] ?? ''));
    }

    private function customerEmail(Order $order): string
    {
        $info = is_array($order->customer_info)
            ? $order->customer_info
            : (json_decode((string) $order->customer_info, true) ?? []);

        return (string) ($info['email'] ?? '');
    }
}
