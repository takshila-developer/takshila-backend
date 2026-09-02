<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Services\ImageUrlService;
use App\Services\Order\OrderItemPricingAllocator;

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
        $selectedOrderItem->load(['orderedStages', 'stages', 'submissions.orderStage', 'product.user']);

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
        $displayBuilder = new OrderTrackingDisplayBuilder;
        $stepOrder = $displayBuilder->orderedStageKeys($selectedOrderItem, $pipeline);

        $trackingService = app(OrderItemTrackingService::class);
        $productionGateOpen = $trackingService->isProductionGateOpen($selectedOrderItem);

        $finalRecord = $selectedOrderItem->stages->first(
            fn (OrderStage $s) => ! $s->isCustomProduction() && $s->systemKey() === OrderStage::KEY_FINAL_PRODUCT
        );
        $finalKey = $finalRecord?->stage ?? OrderStage::KEY_FINAL_PRODUCT;

        $canAddProductionStage = $productionGateOpen
            && ! $trackingService->isProductionHubComplete($selectedOrderItem)
            && ! ($availableSteps[$finalKey]['is_completed'] ?? false);

        $manageSections = $displayBuilder->buildManageSections(
            $selectedOrderItem,
            $pipeline,
            $availableSteps,
            $canAddProductionStage,
        );

        $submissions = [];
        foreach ($pipeline->submissionTypesForOrderItem($selectedOrderItem) as $type) {
            $submissions[$type] = $selectedOrderItem->submissions()
                ->where('type', $type)
                ->with('orderStage')
                ->orderBy('version', 'desc')
                ->get()
                ->map(fn ($submission) => $this->formatSubmission($submission));
        }

        foreach (['cad', 'final_product', 'product_verified', 'shipping', 'delivered'] as $legacyType) {
            if (! isset($submissions[$legacyType])) {
                $submissions[$legacyType] = collect();
            }
        }
        foreach ($selectedOrderItem->stages as $stageRecord) {
            if ($stageRecord->isCustomProduction()) {
                $type = $stageRecord->submissionType();
                if (! isset($submissions[$type])) {
                    $submissions[$type] = $selectedOrderItem->submissions()
                        ->where('type', $type)
                        ->orderBy('version', 'desc')
                        ->get()
                        ->map(fn ($submission) => $this->formatSubmission($submission));
                }
            }
        }
        $submissions['certification'] = $submissions['product_verified'];

        $requiresCertification = $pipeline->includesCertificationStage();

        $stagesForPresenter = [];
        foreach ($pipeline->stageKeys() as $key) {
            $record = $selectedOrderItem->stages->firstWhere('stage', $key);
            if (! $record) {
                continue;
            }
            $meta = OrderStageMetadata::forRecord($record, $pipeline);
            $stagesForPresenter[$key] = [
                'label' => $meta['label'],
                'order' => $meta['order'],
                'view' => $meta['view'],
            ];
        }

        $currentStage = $selectedOrderItem->stages()->where('is_active', true)->first();
        $currentStageName = $currentStage ? $currentStage->stage : null;
        $trackingInfo = is_array($selectedOrderItem->tracking_info)
            ? $selectedOrderItem->tracking_info
            : [];

        $order->loadMissing('items');
        $itemPricing = app(OrderItemPricingAllocator::class)->forItem($order, $selectedOrderItem);

        return [
            'order' => $order,
            'orderItems' => $orderItems,
            'selectedOrderItem' => $selectedOrderItem,
            'itemPricing' => $itemPricing,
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
            'manageSections' => $manageSections,
            'availableSteps' => $availableSteps,
            'currentStageName' => $currentStageName,
            'submissions' => $submissions,
            'canAddProductionStage' => $canAddProductionStage,
            'tracking_number' => $trackingInfo['tracking_number'] ?? null,
            'tracking_info' => $trackingInfo,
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

        unset($payload['imageUrlService']);

        $encoded = json_encode($payload);
        if ($encoded === false) {
            throw new \RuntimeException('Failed to serialize order manage payload: '.json_last_error_msg());
        }

        $decoded = json_decode($encoded, true) ?? [];

        $orderItem->loadMissing('order.items');
        $paidAllocations = app(OrderItemPricingAllocator::class)->allocate($orderItem->order);
        $itemId = (int) ($decoded['selectedOrderItem']['id'] ?? $orderItem->id);

        if (isset($paidAllocations[$itemId])) {
            $decoded['selectedOrderItem']['amount'] = $paidAllocations[$itemId]['paid_amount'];
            $decoded['selectedOrderItem']['list_amount'] = $paidAllocations[$itemId]['list_amount'];
            $decoded['selectedOrderItem']['discount_share'] = $paidAllocations[$itemId]['discount_share'];
            $decoded['selectedOrderItem']['discount_code'] = $orderItem->order->discount_code;
        }

        return $decoded;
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
