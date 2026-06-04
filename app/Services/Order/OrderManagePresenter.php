<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Services\ImageUrlService;

class OrderManagePresenter
{
    public function __construct(
        private readonly ImageUrlService $imageUrls = new ImageUrlService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(OrderItem $orderItem, ?int $artisanUserId = null): array
    {
        $orderItem->load('order.user', 'order.items.product.user', 'product.user', 'stages', 'submissions.orderStage');
        $order = $orderItem->order;
        $orderItems = $order->items
            ->when($artisanUserId, fn ($items) => $items->filter(
                fn ($item) => $item->product && (int) $item->product->user_id === (int) $artisanUserId
            ))
            ->sortBy('id')
            ->values();
        $selectedOrderItem = $orderItem;

        app(OrderItemTrackingService::class)->initialize($selectedOrderItem);
        $selectedOrderItem->load(['orderedStages', 'stages', 'submissions.orderStage']);

        $pipeline = OrderTrackingPipeline::forOrderItem($selectedOrderItem);
        $stepBuilder = new OrderTrackingStepBuilder($pipeline);

        $customer = $this->decodeJson($order->customer_info);
        $shipping = $this->decodeJson($order->shipping_address);
        $billing = $this->decodeJson($order->billing_address);
        $attachments = $this->decodeJson($order->attachments);

        $attachmentUrls = [];
        foreach ($attachments as $attachment) {
            if (! is_string($attachment) || $attachment === '') {
                continue;
            }
            $attachmentUrls[] = [
                'url' => $this->imageUrls->getImageUrl($attachment),
                'path' => $attachment,
            ];
        }

        $images = [];
        if ($selectedOrderItem->product) {
            $selectedOrderItem->product->loadMissing('mediaItems');
            $rawImages = $selectedOrderItem->product->getLegacyMediaMap(\App\Models\Media::COLLECTION_PRODUCT);
            foreach ($rawImages as $key => $imagePath) {
                $images[$key] = $this->imageUrls->getImageUrl(
                    $this->imageUrls->resolveStoredPath($imagePath)
                );
            }
        }

        $availableSteps = $stepBuilder->buildForItem($selectedOrderItem);
        $stepOrder = $pipeline->stageKeys();

        $currentStage = $selectedOrderItem->stages()->where('is_active', true)->first();
        $currentStageName = $currentStage ? $currentStage->stage : null;

        $submissions = [];
        foreach ($pipeline->submissionTypes() as $type) {
            $submissions[$type] = $selectedOrderItem->submissions()
                ->where('type', $type)
                ->with('orderStage')
                ->orderBy('version', 'desc')
                ->get()
                ->map(fn ($submission) => $this->formatSubmission($submission));
        }

        foreach (array_unique(array_merge(['cad'], $pipeline->submissionTypes())) as $legacyType) {
            if (! isset($submissions[$legacyType])) {
                $submissions[$legacyType] = collect();
            }
        }

        $requiresCertification = $pipeline->includesCertificationStage();

        $stagesForPresenter = [];
        foreach ($pipeline->stageKeys() as $key) {
            $record = $selectedOrderItem->stages->firstWhere('stage', $key);
            $def = $pipeline->stage($key);
            if ($def) {
                $stagesForPresenter[$key] = [
                    'label' => $record?->label ?? $def['label'],
                    'order' => $record?->sort_order ?? $def['order'],
                    'view' => $def['view'],
                ];
            }
        }

        return [
            'order' => $order,
            'orderItems' => $orderItems,
            'selectedOrderItem' => $selectedOrderItem,
            'orderItemId' => $selectedOrderItem->id,
            'customer' => $customer,
            'shipping' => $shipping,
            'billing' => $billing,
            'attachmentUrls' => $attachmentUrls,
            'images' => $images,
            'trackingPipeline' => $pipeline->key,
            'trackingPipelineLabel' => $pipeline->label(),
            'requires_certification' => $requiresCertification,
            'includes_certification_stage' => $pipeline->includesCertificationStage(),
            'stages' => $stagesForPresenter,
            'stepOrder' => $stepOrder,
            'availableSteps' => $availableSteps,
            'currentStageName' => $currentStageName,
            'submissions' => $submissions,
            'imageUrlService' => $this->imageUrls,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSubmission($submission): array
    {
        $files = $submission->files ?? [];
        $filesWithUrls = [];
        if (is_array($files)) {
            foreach ($files as $file) {
                if (isset($file['path'])) {
                    $filesWithUrls[] = array_merge($file, [
                        'url' => $this->imageUrls->getImageUrl($file['path']),
                    ]);
                } else {
                    $filesWithUrls[] = $file;
                }
            }
        }

        return [
            'id' => $submission->id,
            'version' => $submission->version,
            'files' => $filesWithUrls,
            'notes' => $submission->notes,
            'status' => $submission->status,
            'feedback' => $submission->feedback,
            'submitted_at' => $submission->submitted_at,
            'reviewed_at' => $submission->reviewed_at,
        ];
    }

    /**
     * JSON-safe payload for the artisan dashboard API.
     *
     * @return array<string, mixed>
     */
    public function buildForApi(OrderItem $orderItem, int $artisanUserId): array
    {
        $payload = $this->build($orderItem, $artisanUserId);

        return json_decode(json_encode($payload), true) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            return json_decode($value, true) ?? [];
        }

        return [];
    }
}
