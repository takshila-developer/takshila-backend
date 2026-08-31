<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Services\ImageUrlService;

class OrderCustomerTrackingPresenter
{
    public function __construct(
        private readonly OrderItemTrackingService $trackingService = new OrderItemTrackingService,
        private readonly ImageUrlService $imageUrlService = new ImageUrlService,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function buildProgress(OrderItem $orderItem): array
    {
        $orderItem->loadMissing(['orderedStages', 'submissions']);

        $this->trackingService->initialize($orderItem);
        $orderItem->load(['orderedStages', 'submissions']);

        $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

        return (new OrderTrackingDisplayBuilder)->buildCustomerProgress($orderItem, $pipeline);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildStageDetail(OrderItem $orderItem, string $stageKey): array
    {
        $orderItem->loadMissing(['order', 'orderedStages', 'submissions']);

        $this->trackingService->initialize($orderItem);
        $orderItem->load(['orderedStages', 'submissions']);

        $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

        if ($stageKey === OrderTrackingDisplayBuilder::SECTION_IN_PRODUCTION) {
            throw new \InvalidArgumentException(
                'Open a specific production step. Valid stages: '.implode(', ', $pipeline->stageKeys())
            );
        }

        if (! $pipeline->hasStage($stageKey)) {
            throw new \InvalidArgumentException(
                'Invalid stage for this order item. Valid stages: '.implode(', ', $pipeline->stageKeys())
            );
        }

        $stageRecord = $orderItem->stages->firstWhere('stage', $stageKey);
        $def = $stageRecord
            ? OrderStageMetadata::forRecord($stageRecord, $pipeline)
            : ($pipeline->stage($stageKey) ?? []);

        $stageData = [
            'stage' => $stageKey,
            'view' => $def['view'] ?? $stageKey,
            'label' => $stageRecord?->label ?? $def['label'] ?? ucfirst(str_replace('_', ' ', $stageKey)),
            'status' => $stageRecord?->status ?? 'pending',
            'tracking_pipeline' => $pipeline->key,
            'is_current' => (bool) ($stageRecord?->is_active),
            'started_at' => $stageRecord?->started_at?->toIso8601String(),
            'completed_at' => $stageRecord?->completed_at?->toIso8601String(),
        ];

        $systemKey = $stageRecord?->systemKey() ?? OrderStage::normalizeSystemKey($stageKey) ?? $stageKey;

        if (in_array($systemKey, [OrderStage::KEY_ORDER_CONFIRMED, 'order_placed'], true)) {
            $order = $orderItem->order;
            $stageData['details'] = [
                'item_amount' => (float) ($orderItem->amount ?? 0),
                'order_amount' => (float) ($order->amount ?? $orderItem->amount ?? 0),
                'subtotal_amount' => $order->subtotal_amount !== null
                    ? (float) $order->subtotal_amount
                    : (float) ($order->amount ?? $orderItem->amount ?? 0),
                'discount_code' => $order->discount_code,
                'discount_amount' => (float) ($order->discount_amount ?? 0),
                'order_number' => $orderItem->order_number ?? $order->order_number,
            ];

            return $stageData;
        }

        if (in_array($systemKey, [OrderStage::KEY_PRODUCT_APPROVAL, 'cad_approved', 'product_approval'], true)) {
            $cadSubmissions = $orderItem->submissions()
                ->where('type', 'cad')
                ->orderBy('version', 'desc')
                ->get()
                ->map(fn ($submission) => [
                    'id' => $submission->id,
                    'version' => $submission->version,
                    'status' => $submission->status,
                    'notes' => $submission->notes,
                    'feedback' => $submission->feedback,
                    'files' => $this->formatSubmissionFiles($submission->files),
                    'submitted_at' => $submission->submitted_at?->toIso8601String(),
                    'reviewed_at' => $submission->reviewed_at?->toIso8601String(),
                    'can_approve' => in_array($submission->status, ['pending', 'under_review'], true),
                ])
                ->values();

            $stageData['submissions'] = $cadSubmissions;
            $stageData['submissions_count'] = $cadSubmissions->count();
            if ($cadSubmissions->isNotEmpty()) {
                $stageData['submission'] = $cadSubmissions->first();
            }

            return $stageData;
        }

        if ($stageRecord && ($def['submission_types'] ?? []) !== [] || $stageRecord->isCustomProduction()) {
            $type = $stageRecord->submissionType();
            $latestSubmission = $orderItem->submissions()
                ->where('type', $type)
                ->orderBy('version', 'desc')
                ->first();

            if ($latestSubmission) {
                $stageData['submission'] = [
                    'id' => $latestSubmission->id,
                    'version' => $latestSubmission->version,
                    'notes' => $latestSubmission->notes,
                    'files' => $this->formatSubmissionFiles($latestSubmission->files),
                    'submitted_at' => $latestSubmission->submitted_at?->toIso8601String(),
                ];
            }

            if (in_array($systemKey, [OrderStage::KEY_SHIPPING, OrderStage::KEY_DELIVERED], true)) {
                $stageData['details'] = $this->shippingDetails($orderItem, $orderItem->order, $systemKey);
            }

            return $stageData;
        }

        if (in_array($systemKey, [OrderStage::KEY_SHIPPING, OrderStage::KEY_DELIVERED], true)) {
            $stageData['details'] = $this->shippingDetails($orderItem, $orderItem->order, $systemKey);

            return $stageData;
        }

        return $stageData;
    }

    public function assertStageAllowed(OrderItem $orderItem, string $stageKey): void
    {
        $this->trackingService->initialize($orderItem);
        $orderItem->refresh();

        $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

        if (! $pipeline->hasStage($stageKey)) {
            throw new \InvalidArgumentException(
                'Invalid stage for this order item. Valid stages: '.implode(', ', $pipeline->stageKeys())
            );
        }
    }

    /**
     * @return list<string>
     */
    public function validStageKeys(OrderItem $orderItem): array
    {
        $this->trackingService->initialize($orderItem);
        $orderItem->refresh();

        return OrderTrackingPipeline::forOrderItem($orderItem)->stageKeys();
    }

    /**
     * @param  mixed  $files
     * @return list<array<string, mixed>>
     */
    private function formatSubmissionFiles($files): array
    {
        $files = is_string($files) ? (json_decode($files, true) ?? []) : ($files ?? []);
        if (! is_array($files)) {
            return [];
        }

        return collect($files)->map(function ($file) {
            if (is_string($file)) {
                $file = ['path' => $file];
            }

            if (! is_array($file)) {
                return $file;
            }

            if (! isset($file['url']) && isset($file['path'])) {
                $file['url'] = $this->imageUrlService->getImageUrl($file['path']);
            }
            if (! isset($file['name']) && isset($file['path'])) {
                $file['name'] = basename($file['path']);
            }
            if (! isset($file['extension']) && isset($file['path'])) {
                $file['extension'] = pathinfo($file['path'], PATHINFO_EXTENSION);
            }

            return $file;
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function shippingDetails(OrderItem $orderItem, Order $order, string $stageKey): array
    {
        $trackingInfo = is_array($orderItem->tracking_info)
            ? $orderItem->tracking_info
            : (json_decode($orderItem->tracking_info ?? '[]', true) ?: []);

        if ($trackingInfo === []) {
            $trackingInfo = is_array($order->tracking_info)
                ? $order->tracking_info
                : (json_decode($order->tracking_info ?? '[]', true) ?: []);
        }

        $shippingAddress = is_array($order->shipping_address)
            ? $order->shipping_address
            : (json_decode($order->shipping_address ?? '[]', true) ?: []);

        $orderInfo = is_array($order->order_info)
            ? $order->order_info
            : (json_decode($order->order_info ?? '[]', true) ?: []);

        $estimatedDelivery = $order->estimated_delivery
            ?? $order->delivery_eta
            ?? ($orderInfo['deliveryDate'] ?? null);

        if ($estimatedDelivery && ! is_string($estimatedDelivery)) {
            $estimatedDelivery = date('Y-m-d', strtotime((string) $estimatedDelivery));
        }

        $stageRecord = $orderItem->stages->first(
            fn (OrderStage $s) => ($s->systemKey() === $stageKey) || ($s->stage === $stageKey)
        );

        $trackingNumber = $trackingInfo['tracking_number'] ?? $order->tracking_number ?? null;

        if ($stageRecord?->status === 'completed' && $stageKey === OrderStage::KEY_DELIVERED) {
            $shippingStatus = 'Delivered to customer';
        } elseif ($trackingNumber) {
            $shippingStatus = $order->shipping_status ?? 'Shipped';
        } else {
            $shippingStatus = $order->shipping_status ?? (
                $stageKey === OrderStage::KEY_DELIVERED ? 'Delivered to customer' : 'Preparing for shipment'
            );
        }

        $submissionType = $stageKey === OrderStage::KEY_DELIVERED ? 'delivered' : 'shipping';
        $latestSubmission = $orderItem->submissions()
            ->where('type', $submissionType)
            ->orderBy('version', 'desc')
            ->first();

        $deliveryNotes = $latestSubmission?->notes
            ?? ($orderInfo['deliveryNotes'] ?? null)
            ?? $order->shipping_notes
            ?? null;

        return [
            'tracking_number' => $trackingNumber,
            'tracking_details' => $trackingInfo['tracking_details'] ?? null,
            'shipping_status' => $shippingStatus,
            'estimated_delivery' => $estimatedDelivery,
            'shipping_address' => $shippingAddress,
            'delivery_notes' => $deliveryNotes,
        ];
    }
}
