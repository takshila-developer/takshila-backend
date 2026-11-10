<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\Product;
use App\Services\ImageUrlService;
use App\Services\Order\OrderItemPricingAllocator;

class OrderItemDetailPresenter
{
    public function __construct(
        private readonly ImageUrlService $imageUrls = new ImageUrlService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(OrderItem $orderItem): array
    {
        $orderItem->load([
            'order.items',
            'order.user',
            'product.user',
            'product.category.parent',
            'product.mediaItems',
        ]);

        $order = $orderItem->order;
        $product = $orderItem->product;
        $options = $this->mergedOptions($orderItem, $product);
        $commission = (float) ($orderItem->commission ?? $options['commission'] ?? 0);
        $royalties = (float) ($orderItem->royalties ?? $options['royalties'] ?? 0);
        $listAmount = (float) ($orderItem->amount ?? 0);
        $paidAllocations = app(OrderItemPricingAllocator::class)->allocate($order);
        $pricing = $paidAllocations[(int) $orderItem->id] ?? [
            'list_amount' => $listAmount,
            'paid_amount' => $listAmount,
            'discount_share' => 0.0,
        ];
        $paidAmount = (float) $pricing['paid_amount'];

        $productTypeSlug = $product?->category?->slug ?? 'ring';

        return [
            'orderItem' => $orderItem,
            'order' => $order,
            'product' => $product,
            'customer' => $this->decodeJson($order->customer_info),
            'productImage' => $this->imageUrls->getProductImageUrl($product),
            'productImages' => array_values($this->imageUrls->getProductImageUrls($product)),
            'productSpecs' => $this->productSpecs($options, $productTypeSlug),
            'costBreakdown' => $this->costBreakdown($options, $listAmount, $commission, $royalties),
            'paidAmount' => $paidAmount,
            'itemPricing' => $pricing,
            'hasCostBreakdown' => $this->hasCostBreakdown($options),
            'designerName' => $product?->user?->name,
            'designerEmail' => $product?->user?->email,
            'productTypeLabel' => $product?->resolvedProductTypeLabel() ?? ucfirst($productTypeSlug),
        ];
    }

    /**
     * JSON-safe payload for artisan API / dashboard.
     *
     * @return array<string, mixed>
     */
    public function buildForApi(OrderItem $orderItem): array
    {
        $data = $this->build($orderItem);
        /** @var \App\Models\Order $order */
        $order = $data['order'];
        /** @var \App\Models\Product|null $product */
        $product = $data['product'];

        $pricing = $data['itemPricing'] ?? app(OrderItemPricingAllocator::class)->forItem($order, $orderItem);
        $paidAmount = (float) ($pricing['paid_amount'] ?? $data['paidAmount'] ?? 0);

        return [
            'orderItem' => [
                'id' => (int) $orderItem->id,
                'order_item_number' => (string) $orderItem->order_item_number,
                'amount' => round($paidAmount, 2),
                'list_amount' => round((float) $pricing['list_amount'], 2),
                'discount_share' => round((float) $pricing['discount_share'], 2),
                'commission' => (float) ($orderItem->commission ?? 0),
                'royalties' => (float) ($orderItem->royalties ?? 0),
                'created_at' => $orderItem->created_at?->format('Y-m-d H:i:s'),
            ],
            'order' => [
                'id' => (int) $order->id,
                'order_number' => (string) $order->order_number,
                'payment_status' => (string) $order->payment_status,
                'discount_code' => $order->discount_code,
            ],
            'product' => $product ? [
                'id' => (int) $product->id,
                'name' => (string) ($product->name ?? ''),
                'description' => (string) ($product->details ?? ''),
            ] : null,
            'customer' => $data['customer'],
            'productImage' => $data['productImage'],
            'productImages' => $data['productImages'],
            'productSpecs' => $data['productSpecs'],
            'costBreakdown' => $data['costBreakdown'],
            'hasCostBreakdown' => $data['hasCostBreakdown'],
            'designerName' => $data['designerName'],
            'designerEmail' => $data['designerEmail'],
            'productTypeLabel' => $data['productTypeLabel'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mergedOptions(OrderItem $orderItem, ?Product $product): array
    {
        $orderInfo = is_array($orderItem->order_info) ? $orderItem->order_info : [];
        $meta = [];

        if ($product) {
            $rawMeta = $product->meta_data;
            $meta = is_array($rawMeta)
                ? $rawMeta
                : (json_decode($rawMeta ?? '[]', true) ?: []);
            $meta = Product::metaDataForApiResponse($meta);
        }

        return array_merge($meta, $orderInfo);
    }

    /**
     * @param  array<string, mixed>  $spec
     * @return list<array{label: string, value: string}>
     */
    private function productSpecs(array $spec, string $productTypeSlug): array
    {
        $isRing = $productTypeSlug === 'ring';
        $rows = [];

        if (! empty($spec['metalType'])) {
            $rows[] = ['label' => 'Metal Type', 'value' => ucfirst((string) $spec['metalType'])];
        }

        if (($spec['metalType'] ?? '') === 'gold' && ! empty($spec['goldType'])) {
            $rows[] = ['label' => 'Metal Color', 'value' => ucfirst((string) $spec['goldType'])];
        }

        if (($spec['metalType'] ?? '') === 'gold' && ! empty($spec['goldKarat'])) {
            $karat = preg_replace('/k$/i', '', (string) $spec['goldKarat']);
            $rows[] = ['label' => 'Gold Karat', 'value' => $karat . 'K'];
        }

        if (($spec['metalType'] ?? '') === 'silver') {
            $plating = strtolower((string) ($spec['goldPlating'] ?? 'none'));
            $platingLabel = match ($plating) {
                'yellow' => 'Yellow Gold plating',
                'white' => 'White Gold plating',
                'rose' => 'Rose Gold plating',
                default => 'No plating',
            };
            $rows[] = ['label' => 'Gold Plating', 'value' => $platingLabel];
        }

        if ($isRing && isset($spec['ringSize']) && $spec['ringSize'] !== '') {
            $rows[] = ['label' => 'Ring Size', 'value' => 'US ' . $spec['ringSize']];
        } elseif (in_array($productTypeSlug, ['necklace', 'bracelet', 'anklet'], true)
            && isset($spec['lengthInches']) && $spec['lengthInches'] !== '') {
            $rows[] = ['label' => 'Length', 'value' => $spec['lengthInches'] . '"'];
        } elseif (! $isRing && isset($spec['weight']) && $spec['weight'] !== '') {
            $rows[] = ['label' => 'Weight', 'value' => $spec['weight'] . ' g'];
        }

        if (! empty($spec['stoneType'])) {
            $rows[] = ['label' => 'Stone Type', 'value' => ucfirst((string) $spec['stoneType'])];
        }

        if (! empty($spec['diamondShape'])) {
            $rows[] = ['label' => 'Stone Shape', 'value' => ucfirst((string) $spec['diamondShape'])];
        }

        if (in_array($spec['stoneType'] ?? '', ['diamond', 'sapphire'], true) && ! empty($spec['quality'])) {
            $rows[] = ['label' => 'Quality', 'value' => ucfirst((string) $spec['quality'])];
        }

        if (isset($spec['centerStoneCarat']) && $spec['centerStoneCarat'] !== '') {
            $rows[] = ['label' => 'Center Stone Carat', 'value' => $spec['centerStoneCarat'] . ' ct'];
        }

        if (! empty($spec['sideStoneCarat']) && (float) $spec['sideStoneCarat'] > 0) {
            $rows[] = ['label' => 'Side Stone Carat', 'value' => $spec['sideStoneCarat'] . ' ct'];
        }

        if (isset($spec['totalCaratWeight']) && $spec['totalCaratWeight'] !== '') {
            $rows[] = ['label' => 'Total Carat Weight', 'value' => $spec['totalCaratWeight'] . ' ct'];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $opts
     * @return array<string, float>
     */
    private function costBreakdown(array $opts, float $itemTotal, float $commission, float $royalties): array
    {
        $qualityCost = (float) ($opts['qualityCost'] ?? 0);
        $metalCost = (float) ($opts['metalCost'] ?? 0);
        $rodiumCost = (float) ($opts['rodiumCost'] ?? 0);
        $workingChargesCost = (float) ($opts['workingChargesCost'] ?? 0);
        $diamondSettingCost = (float) ($opts['diamondSettingCost'] ?? 0);
        $certificationCost = (float) ($opts['certificationCost'] ?? 0);
        $shipmentCost = (float) ($opts['shipmentCost'] ?? 0);

        $baseSubtotal = $qualityCost + $metalCost + $rodiumCost + $workingChargesCost + $diamondSettingCost;

        $markupAmount = isset($opts['markupAmount'])
            ? (float) $opts['markupAmount']
            : round($baseSubtotal * 0.1, 2);

        $storedPlatformFee = isset($opts['platformFee']) ? (float) $opts['platformFee'] : null;
        $platformFee = ($storedPlatformFee !== null && $storedPlatformFee >= 0)
            ? $storedPlatformFee
            : round($markupAmount, 2);

        $breakdownTotal = $qualityCost
            + $metalCost
            + $rodiumCost
            + $workingChargesCost
            + $diamondSettingCost
            + $certificationCost
            + $shipmentCost
            + $platformFee
            + $royalties
            + $commission;

        return [
            'qualityCost' => $qualityCost,
            'metalCost' => $metalCost,
            'rodiumCost' => $rodiumCost,
            'workingChargesCost' => $workingChargesCost,
            'diamondSettingCost' => $diamondSettingCost,
            'certificationCost' => $certificationCost,
            'shipmentCost' => $shipmentCost,
            'royalties' => $royalties,
            'commission' => $commission,
            'platformFee' => $platformFee,
            'breakdownTotal' => round($breakdownTotal, 2),
            'itemTotal' => round($itemTotal, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $opts
     */
    private function hasCostBreakdown(array $opts): bool
    {
        foreach (['qualityCost', 'metalCost', 'workingChargesCost', 'diamondSettingCost', 'certificationCost', 'shipmentCost'] as $key) {
            if ((float) ($opts[$key] ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return json_decode($value, true) ?: [];
        }

        return [];
    }
}
