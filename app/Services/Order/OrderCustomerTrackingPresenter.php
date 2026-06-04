<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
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
        $orderItem->loadMissing(['stages', 'submissions', 'product.category.parent']);

        if (! $orderItem->tracking_pipeline) {
            $this->trackingService->initialize($orderItem);
            $orderItem->load(['stages', 'submissions']);
        }

        $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);
        $steps = (new OrderTrackingStepBuilder($pipeline))->buildForItem($orderItem);

        $progress = [];

        foreach ($pipeline->stageKeys() as $stageKey) {
            $step = $steps[$stageKey] ?? null;
            if (! $step) {
                continue;
            }

            $def = $pipeline->stage($stageKey);
            /** @var \App\Models\OrderStage|null $stageRecord */
            $stageRecord = $step['stage_data'];
            $startedAt = $stageRecord?->started_at;
            $submissionTypes = $def['submission_types'] ?? [];

            if (! $startedAt && $submissionTypes !== []) {
                $firstSubmission = $orderItem->submissions
                    ->whereIn('type', $submissionTypes)
                    ->sortByDesc('submitted_at')
                    ->first();
                $startedAt = $firstSubmission?->submitted_at;
            }

            $progress[] = [
                'stage' => $stageKey,
                'view' => $def['view'] ?? $stageKey,
                'label' => $def['label'] ?? ucfirst(str_replace('_', ' ', $stageKey)),
                'tracking_pipeline' => $pipeline->key,
                'is_completed' => (bool) $step['is_completed'],
                'is_current' => (bool) $step['is_current'],
                'started_at' => $startedAt
                    ? $startedAt->format('Y-m-d H:i:s')
                    : null,
                'completed_at' => $stageRecord?->completed_at
                    ? $stageRecord->completed_at->format('Y-m-d H:i:s')
                    : null,
            ];
        }

        return $progress;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildStageDetail(OrderItem $orderItem, string $stageKey): array
    {
        $orderItem->loadMissing(['order', 'stages', 'submissions', 'product.category.parent']);

        if (! $orderItem->tracking_pipeline) {
            $this->trackingService->initialize($orderItem);
            $orderItem->load(['stages', 'submissions']);
        }

        $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

        if (! $pipeline->hasStage($stageKey)) {
            throw new \InvalidArgumentException(
                'Invalid stage for this product. Valid stages: '.implode(', ', $pipeline->stageKeys())
            );
        }

        $def = $pipeline->stage($stageKey);
        $order = $orderItem->order;
        $stageRecord = $orderItem->stages->firstWhere('stage', $stageKey);

        $stageData = [
            'stage' => $stageKey,
            'view' => $def['view'] ?? $stageKey,
            'label' => $def['label'] ?? ucfirst(str_replace('_', ' ', $stageKey)),
            'tracking_pipeline' => $pipeline->key,
            'status' => $stageRecord ? ($stageRecord->is_active ? 'in_progress' : 'completed') : 'pending',
            'is_current' => (bool) ($stageRecord?->is_active),
            'started_at' => $stageRecord?->started_at?->toIso8601String(),
            'completed_at' => $stageRecord?->completed_at?->toIso8601String(),
        ];

        if ($stageKey === 'order_placed') {
            $stageData['details'] = [
                'order_amount' => (float) ($orderItem->amount ?? 0),
                'order_number' => $orderItem->order_number ?? $order->order_number,
            ];

            return $stageData;
        }

        if ($stageKey === 'cad_approved') {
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

            return $stageData;
        }

        $submissionTypes = $def['submission_types'] ?? [];
        if ($submissionTypes !== []) {
            $latestSubmission = $orderItem->submissions()
                ->whereIn('type', $submissionTypes)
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

            return $stageData;
        }

        if (in_array($stageKey, ['shipping', 'delivered'], true)) {
            $stageData['details'] = $this->shippingDetails($orderItem, $order, $stageKey);

            return $stageData;
        }

        return $stageData;
    }

    public function assertStageAllowed(OrderItem $orderItem, string $stageKey): void
    {
        $orderItem->loadMissing(['product.category.parent']);

        if (! $orderItem->tracking_pipeline) {
            $this->trackingService->initialize($orderItem);
            $orderItem->refresh();
        }

        $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

        if (! $pipeline->hasStage($stageKey)) {
            throw new \InvalidArgumentException(
                'Invalid stage for this product. Valid stages: '.implode(', ', $pipeline->stageKeys())
            );
        }
    }

    /**
     * @return list<string>
     */
    public function validStageKeys(OrderItem $orderItem): array
    {
        $orderItem->loadMissing(['product.category.parent']);

        if (! $orderItem->tracking_pipeline) {
            $this->trackingService->initialize($orderItem);
            $orderItem->refresh();
        }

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

        return [
            'tracking_number' => $trackingInfo['tracking_number'] ?? $order->tracking_number ?? null,
            'tracking_details' => $trackingInfo['tracking_details'] ?? null,
            'shipping_status' => $stageKey === 'delivered' ? 'Delivered to customer' : 'Preparing for shipment',
            'estimated_delivery' => null,
            'shipping_address' => $shippingAddress,
            'delivery_notes' => null,
        ];
    }
}
