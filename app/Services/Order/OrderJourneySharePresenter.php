<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\ImageUrlService;

/**
 * Public order-journey payload. Omits prices, payment, order numbers,
 * addresses, tracking, and other customer details.
 */
class OrderJourneySharePresenter
{
    /**
     * Spec keys that identify the buyer, the price, or a personal inscription.
     *
     * @var list<string>
     */
    private const SENSITIVE_SPEC_KEYS = [
        'engraving',
        'engravingtext',
        'engravingfont',
        'engrave',
        'personalization',
        'personalisedmessage',
        'personalizedmessage',
        'giftmessage',
        'giftnote',
        'giftoptions',
        'recipient',
        'recipientname',
        'email',
        'phone',
        'mobile',
        'telephone',
        'address',
        'address1',
        'address2',
        'street',
        'city',
        'state',
        'zip',
        'zipcode',
        'postalcode',
        'postcode',
        'country',
        'price',
        'calculatedprice',
        'amount',
        'total',
        'subtotal',
        'cost',
        'commission',
        'royalties',
        'royalty',
        'discount',
        'discountcode',
        'discountamount',
        'credentialid',
        'firstname',
        'lastname',
        'fullname',
        'customername',
        'customeremail',
        'customerphone',
        'notes',
        'additionaldetails',
        'prompt',
        'story',
        'designsessionid',
        'designcandidateid',
        'candidateid',
        'sessionid',
        'trackingnumber',
        'tracking',
        'payment',
        'paymentstatus',
        'stripepaymentid',
    ];

    public function __construct(
        private readonly OrderCustomerTrackingPresenter $tracking = new OrderCustomerTrackingPresenter,
        private readonly ImageUrlService $imageUrlService = new ImageUrlService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function orderPayload(Order $order): array
    {
        $order->loadMissing([
            'items.product.user',
            'items.product.category.parent',
            'items.stages',
            'items.submissions',
        ]);

        return [
            'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
            // Non-sensitive: share page can show "Customer Attention Required" without payment details.
            'customer_attention_required' => strtolower((string) ($order->payment_status ?? '')) !== 'paid',
            'items' => $order->items->map(fn (OrderItem $item) => $this->itemPayload($item))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function stagePayload(OrderItem $item, string $stageKey): array
    {
        $stage = $this->tracking->buildStageDetail($item, $stageKey);

        return $this->sanitizeStage($stage);
    }

    /**
     * @param  array<string, mixed>  $stage
     * @return array<string, mixed>
     */
    public function sanitizeStage(array $stage): array
    {
        if (isset($stage['details']) && is_array($stage['details'])) {
            $details = array_intersect_key($stage['details'], array_flip([
                'shipping_status',
                'estimated_delivery',
            ]));
            if ($details === []) {
                unset($stage['details']);
            } else {
                $stage['details'] = $details;
            }
        }

        if (isset($stage['submissions']) && is_array($stage['submissions'])) {
            $stage['submissions'] = array_values(array_map(
                fn ($submission) => $this->publicSubmission(is_array($submission) ? $submission : []),
                $stage['submissions']
            ));
        }

        if (isset($stage['submission']) && is_array($stage['submission'])) {
            $stage['submission'] = $this->publicSubmission($stage['submission']);
        }

        unset(
            $stage['order_number'],
            $stage['order_id'],
            $stage['order_item_id'],
            $stage['tracking_pipeline'],
        );

        return $stage;
    }

    /**
     * @return array<string, mixed>
     */
    private function itemPayload(OrderItem $item): array
    {
        $product = $item->product;
        $meta = [];
        if ($product) {
            $raw = is_array($product->meta_data)
                ? $product->meta_data
                : (json_decode($product->meta_data ?? '[]', true) ?: []);
            $meta = $this->sanitizeSpecs(Product::metaDataForApiResponse($raw));
        }

        $category = $product ? Product::categoryForApi($product->category) : null;
        $productType = $product ? Product::productTypeForApi($product->category) : null;

        $description = $product?->description;
        if ((! is_string($description) || trim($description) === '') && $product) {
            $rawMeta = is_array($product->meta_data)
                ? $product->meta_data
                : (json_decode($product->meta_data ?? '[]', true) ?: []);
            $description = is_string($rawMeta['description'] ?? null) ? $rawMeta['description'] : null;
        }

        return [
            'item_id' => $item->id,
            'product' => [
                'name' => $product?->name,
                'image' => $product ? $this->imageUrlService->getProductImageUrl($product) : null,
                'description' => $this->scrubText(is_string($description) ? $description : null),
                'designer_name' => $product?->user?->name,
                'product_type' => $productType ? [
                    'slug' => $productType['slug'] ?? null,
                    'name' => $productType['name'] ?? null,
                ] : null,
                'category' => $category ? [
                    'slug' => $category['slug'] ?? null,
                    'name' => $category['name'] ?? null,
                ] : null,
                'meta_data' => $meta,
            ],
            'order_info' => $this->sanitizeSpecs($item->order_info),
            'progress' => $this->publicProgress($this->tracking->buildProgress($item)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @return list<array<string, mixed>>
     */
    private function publicProgress(array $steps): array
    {
        return array_map(function ($step) {
            if (! is_array($step)) {
                return $step;
            }
            unset($step['tracking_pipeline'], $step['stage_type']);
            if (isset($step['sub_stages']) && is_array($step['sub_stages'])) {
                $step['sub_stages'] = $this->publicProgress($step['sub_stages']);
            }

            return $step;
        }, $steps);
    }

    /**
     * @param  array<string, mixed>  $submission
     * @return array<string, mixed>
     */
    private function publicSubmission(array $submission): array
    {
        $files = $submission['files'] ?? [];
        if (! is_array($files)) {
            $files = [];
        }

        return [
            'id' => $submission['id'] ?? null,
            'version' => $submission['version'] ?? null,
            'status' => $submission['status'] ?? null,
            'notes' => $this->scrubText(isset($submission['notes']) ? (string) $submission['notes'] : null),
            'files' => array_values(array_map(fn ($file) => $this->publicFile($file), $files)),
            'submitted_at' => $submission['submitted_at'] ?? null,
            'reviewed_at' => $submission['reviewed_at'] ?? null,
            'can_approve' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function publicFile(mixed $file): array
    {
        if (! is_array($file)) {
            return [];
        }

        $name = isset($file['name']) ? basename((string) $file['name']) : null;

        return array_filter([
            'id' => $file['id'] ?? null,
            'url' => $file['url'] ?? null,
            'name' => $name,
            'extension' => $file['extension'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizeSpecs(mixed $specs): array
    {
        if (! is_array($specs)) {
            $decoded = json_decode(is_string($specs) ? $specs : '', true);
            $specs = is_array($decoded) ? $decoded : [];
        }

        $clean = [];
        foreach ($specs as $key => $value) {
            if (! is_string($key) || $this->isSensitiveSpecKey($key)) {
                continue;
            }
            if (is_array($value)) {
                $nested = $this->sanitizeSpecs($value);
                if ($nested !== []) {
                    $clean[$key] = $nested;
                }
                continue;
            }
            if (is_string($value)) {
                $value = $this->scrubText($value);
                if ($value === null || $value === '') {
                    continue;
                }
            }
            $clean[$key] = $value;
        }

        return $clean;
    }

    private function isSensitiveSpecKey(string $key): bool
    {
        $normalized = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $key));

        return in_array($normalized, self::SENSITIVE_SPEC_KEYS, true);
    }

    private function scrubText(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return $text === null ? null : '';
        }

        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '', $text) ?? $text;
        $text = preg_replace('/\+?\d[\d\s().\-]{7,}\d/', '', $text) ?? $text;

        return trim($text);
    }
}
