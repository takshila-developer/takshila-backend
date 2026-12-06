<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\IssueOrderCertificateJob;
use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Services\Analytics\OrderAnalyticsService;
use App\Services\BlockchainApiService;
use App\Services\Order\OrderItemTrackingService;
use App\Services\Order\OrderTrackingPipeline;
use App\Services\Order\OrderTrackingStepBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class OrderStatusController extends Controller
{
    public function __construct(
        private readonly OrderItemTrackingService $trackingService,
    ) {}

    /**
     * Update order status using the order stages system (pipeline-aware).
     */
    public function updateStatus(Request $request, $orderItemId)
    {
        try {
            $orderItem = OrderItem::with(['order', 'product.category.parent', 'stages', 'submissions'])
                ->findOrFail($orderItemId);

            $this->trackingService->initialize($orderItem);
            $orderItem->refresh();

            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);
            $stepBuilder = new OrderTrackingStepBuilder($pipeline);

            $request->validate([
                'status' => ['required', Rule::in($pipeline->stageKeys())],
            ]);

            $newStatus = $request->status;

            if ($pipeline->requiresCustomerApproval($newStatus)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This stage cannot be manually completed. It requires customer approval after submission.',
                ], 400);
            }

            if ($newStatus === OrderStage::KEY_ORDER_CONFIRMED || $newStatus === 'order_placed') {
                $existing = $orderItem->stages()
                    ->whereIn('stage', [OrderStage::KEY_ORDER_CONFIRMED, 'order_placed'])
                    ->where('is_active', true)
                    ->first();

                if ($existing) {
                    $this->trackingService->completeStage($existing);

                    return response()->json([
                        'success' => true,
                        'message' => 'Order confirmed successfully',
                        'item' => $orderItem->fresh('stages'),
                    ]);
                }
            }

            if (! $stepBuilder->canTransitionTo($orderItem, $newStatus)) {
                $previous = $pipeline->previousStageKey($newStatus);
                $previousLabel = $previous ? ($pipeline->stage($previous)['label'] ?? $previous) : 'previous stage';
                $hubIncomplete = ! app(OrderItemTrackingService::class)->isProductionHubComplete($orderItem);

                if ($newStatus === OrderStage::KEY_FINAL_PRODUCT && $hubIncomplete) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot proceed. Complete In Production first to unlock Final Product.',
                    ], 400);
                }

                if ($newStatus === OrderStage::KEY_FINAL_PRODUCT && $pipeline->hasStage(OrderStage::KEY_PRODUCT_APPROVAL)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot proceed. Product approval must be completed by the customer first.',
                    ], 400);
                }

                if ($newStatus === 'diamond_sourced' && $pipeline->hasStage(OrderStage::KEY_PRODUCT_APPROVAL)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot proceed. CAD must be approved by the customer before moving to Diamond Sourced.',
                    ], 400);
                }

                return response()->json([
                    'success' => false,
                    'message' => "Cannot proceed to this step. Please complete \"{$previousLabel}\" first.",
                ], 400);
            }

            $this->trackingService->transitionToStage(
                $orderItem,
                $newStatus,
                $newStatus === 'delivered'
            );

            if ($newStatus === OrderStage::KEY_SHIPPING || $newStatus === 'shipping') {
                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->orderItemShipped($orderItem->fresh(['order.user']));
                app(OrderAnalyticsService::class)->itemShipped($orderItem->fresh('order'));
            }

            if ($newStatus === OrderStage::KEY_DELIVERED || $newStatus === 'delivered') {
                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->orderItemDelivered($orderItem->fresh(['order.user']));
                app(OrderAnalyticsService::class)->itemDelivered($orderItem->fresh('order'));
            }

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully',
                'item' => $orderItem->fresh('stages'),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update order status', [
                'order_item_id' => $orderItemId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark order as ring in production (blockchain status 3).
     */
    public function markAsProcessing($orderItemId)
    {
        try {
            $orderItem = OrderItem::with(['order', 'product.category.parent', 'stages'])->findOrFail($orderItemId);
            $this->trackingService->initialize($orderItem);
            $orderItem->refresh();
            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);
            $stage = $pipeline->hasStage('ring_in_production') ? 'ring_in_production' : 'in_production';

            // Keep the local stage transition from blocking the on-chain update:
            // if the pipeline has no in-production stage, the transition throws,
            // which previously skipped the blockchain call and left the on-chain
            // status stuck at the previous value (e.g. DesignApproved).
            try {
                $this->trackingService->transitionToStage($orderItem, $stage);
            } catch (\Exception $e) {
                Log::warning('Local stage transition to in-production failed; continuing with on-chain update', [
                    'order_item_id' => $orderItemId,
                    'stage'         => $stage,
                    'error'         => $e->getMessage(),
                ]);
            }

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 3);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (processing)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as in production',
                'item' => $orderItem->fresh('stages'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark order as shipped.
     */
    public function markAsShipped(Request $request, $orderItemId)
    {
        $request->validate([
            'tracking_number' => 'nullable|string|max:2048',
            'tracking_details' => 'nullable|string|max:1000',
        ]);

        try {
            $orderItem = OrderItem::with(['order', 'stages'])->findOrFail($orderItemId);
            $this->trackingService->initialize($orderItem);
            $orderItem->refresh();
            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);
            $stepBuilder = new OrderTrackingStepBuilder($pipeline);

            if (! $pipeline->hasStage('shipping')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Shipping is not part of this product tracking workflow.',
                ], 400);
            }

            if (! $stepBuilder->canTransitionTo($orderItem, 'shipping')) {
                $prev = $pipeline->previousStageKey('shipping');
                $prevLabel = $prev ? ($pipeline->stage($prev)['label'] ?? $prev) : 'previous step';

                return response()->json([
                    'success' => false,
                    'message' => "Cannot ship yet. Please complete \"{$prevLabel}\" first.",
                ], 400);
            }

            $this->trackingService->transitionToStage($orderItem, 'shipping');

            $trackingInfo = [];
            if ($request->tracking_number) {
                $trackingInfo['tracking_number'] = $request->tracking_number;
            }
            if ($request->tracking_details) {
                $trackingInfo['tracking_details'] = $request->tracking_details;
            }

            if ($trackingInfo !== []) {
                $orderItem->update(['tracking_info' => $trackingInfo]);
            }

            app(\App\Services\PlatformNotificationDispatcher::class)
                ->orderItemShipped(
                    $orderItem->fresh(['order.user']),
                    $request->tracking_number
                );
            app(OrderAnalyticsService::class)->itemShipped($orderItem->fresh('order'), $request->tracking_number);

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 5);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (shipped)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as shipped',
                'item' => $orderItem->fresh('stages'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark order as completed (delivered).
     */
    public function markAsCompleted($orderItemId)
    {
        try {
            $orderItem = OrderItem::with(['order', 'stages'])->findOrFail($orderItemId);
            $this->trackingService->initialize($orderItem);
            $orderItem->refresh();
            $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

            if (! $pipeline->hasStage('delivered')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Delivered stage is not part of this workflow.',
                ], 400);
            }

            $this->trackingService->transitionToStage($orderItem, 'delivered', true);

            app(\App\Services\PlatformNotificationDispatcher::class)
                ->orderItemDelivered($orderItem->fresh(['order.user']));
            app(OrderAnalyticsService::class)->itemDelivered($orderItem->fresh('order'));

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 6);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (completed)', ['error' => $e->getMessage()]);
            }

            // Mint the certificate of authenticity / digital twin NFT in the
            // background so this request returns without waiting on IPFS + chain.
            IssueOrderCertificateJob::dispatch($orderItem->order);

            return response()->json([
                'success' => true,
                'message' => 'Order marked as delivered',
                'item' => $orderItem->fresh('stages'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark order as cancelled (deprecated - using old payment_status system)
     */
    public function markAsCancelled($orderItemId)
    {
        try {
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);
            $previousStatus = $orderItem->order->payment_status;
            $orderItem->order->update(['payment_status' => 'cancelled']);
            app(OrderAnalyticsService::class)->orderCancelled($orderItem->order, $previousStatus, 'admin');

            try {
                (new BlockchainApiService())->updateOrderStatus($orderItem->order->order_number, 7);
            } catch (\Exception $e) {
                Log::error('Blockchain status update failed (cancelled)', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order marked as cancelled',
                'item' => $orderItem,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send status update email manually
     */
    public function sendStatusEmail($orderItemId)
    {
        try {
            $orderItem = OrderItem::with('order')->findOrFail($orderItemId);
            $orderItem->order->sendStatusUpdateEmail();

            return response()->json([
                'success' => true,
                'message' => 'Status update email sent successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send email: '.$e->getMessage(),
            ], 500);
        }
    }
}
