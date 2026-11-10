<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Services\Artisan\PostService;
use App\Services\ImageUrlService;
use App\Services\JewelryCalculationService;
use App\Services\ProductMediaStorage;
use Illuminate\Http\Request;

class ProductService
{
    /** @var array<string, string> */
    private const ROOT_ICONS = [
        'furniture' => 'mdi-sofa-outline',
        'textiles' => 'mdi-rug',
        'jewellery' => 'mdi-diamond-stone',
        'handicraft' => 'mdi-hammer-wrench',
        'home_decor' => 'mdi-flower-outline',
        'apparel' => 'mdi-tshirt-crew-outline',
        'accessories' => 'mdi-handbag',
        'ceramics' => 'mdi-bowl-outline',
        'art' => 'mdi-palette-outline',
    ];

    public function __construct(
        private readonly ImageUrlService $imageUrls,
        private readonly JewelryCalculationService $jewelryCalc,
    ) {}

    /**
     * Other listings with exactly the same title (case/whitespace-insensitive). Duplicate titles look like
     * near-copies to search engines, so the admin is warned to make the title unique per seller.
     */
    public function duplicateTitleCount(string $name, ?int $exceptProductId = null): int
    {
        $normalized = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name) ?? $name));
        if ($normalized === '') {
            return 0;
        }

        return Product::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalized])
            ->when($exceptProductId !== null, fn ($query) => $query->whereKeyNot($exceptProductId))
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    public function formViewData(?Product $product): array
    {
        $tree = Category::treeForApi();
        $catalog = $this->catalogFromTree($tree);
        $selection = $this->selectionForProduct($product, $catalog['subtypeMap']);

        $meta = [];
        $productImageUrls = [];
        $storyFields = [
            'product_story' => '',
            'story_media' => [],
            'story_media_input' => 'image',
            'publish_to_feed' => false,
        ];

        if ($product) {
            $product->loadMissing(['post.mediaItems', 'mediaItems']);
            $meta = is_string($product->meta_data)
                ? (json_decode($product->meta_data, true) ?? [])
                : ($product->meta_data ?? []);

            $productImageUrls = array_column(
                ProductMediaStorage::entriesForApi($product->getLegacyMediaMap(Media::COLLECTION_PRODUCT)),
                'url'
            );

            $storyFields = PostService::storyFieldsForForm($product);
        }

        return array_merge($catalog, $selection, [
            'product' => $product,
            'meta' => $meta,
            'jewelleryCategories' => Category::jewelleryTypeOptions()
                ->map(fn (Category $c) => Category::forApi($c))
                ->values()
                ->all(),
            'listingType' => old(
                'listing_type',
                $product ? $product->resolvedListingType() : ''
            ),
            'defaultCategoryId' => $selection['resolvedCategoryId'],
            'productImageUrls' => $productImageUrls,
            'storyMediaUrls' => $storyFields['story_media'],
            'productMediaInput' => old('product_media_input', $product?->mediaItems->first()?->type ?? 'image'),
            'storyMediaInput' => old('story_media_input', $storyFields['story_media_input']),
            'productStory' => old('product_story', $storyFields['product_story']),
            'storyContentType' => old('story_content_type', $storyFields['story_content_type'] ?? config('story_content_types.default', 'product_story')),
        ]);
    }

    /**
     * Merge picker fields into the request. Returns validation errors or null.
     *
     * @return array<string, string>|null
     */
    public function applyCategoryPicker(Request $request): ?array
    {
        $rootId = (int) $request->input('root_category_id');
        if ($rootId < 1) {
            return ['root_category_id' => 'Please select a product category.'];
        }

        $catalog = $this->catalogFromTree(Category::treeForApi());
        $root = collect($catalog['rootCategories'])->firstWhere('id', $rootId);
        if (! $root) {
            return ['root_category_id' => 'Invalid product category.'];
        }

        $rootSlug = (string) ($root['slug'] ?? '');
        $subtypeId = (int) $request->input('subtype_id');
        $categoryId = (int) $request->input('category_id');
        $subtypes = $catalog['subtypeMap'][$rootId] ?? [];
        $subtype = collect($subtypes)->firstWhere('id', $subtypeId);

        if ($subtype) {
            $categoryId = (int) $subtype['id'];
            $productType = (string) $subtype['name'];
        } elseif ($subtypes !== []) {
            return ['subtype_id' => 'Please select a sub category.'];
        } elseif ($categoryId < 1) {
            // No child categories — use the root category itself.
            $categoryId = $rootId;
            $productType = (string) ($root['name'] ?? '');
        } else {
            $productType = (string) (collect($subtypes)->firstWhere('id', $categoryId)['name'] ?? '');
        }

        $request->merge([
            'listing_type' => $rootSlug === 'jewellery' ? 'jewellery' : 'custom',
            'category_id' => $categoryId,
            'product_category' => $rootSlug,
            'product_type' => $productType,
        ]);

        return null;
    }

    public function listingType(Request $request): string
    {
        $value = strtolower((string) $request->input('listing_type', 'jewellery'));

        return in_array($value, ['jewellery', 'custom'], true) ? $value : 'jewellery';
    }

    public function categoryLabel(Product $product): string
    {
        $product->loadMissing('category.parent');

        if ($product->isCustomListing()) {
            $root = $product->resolvedRootCategory();
            $rootLabel = $root
                ? ucfirst(str_replace('_', ' ', (string) $root->name))
                : 'Custom';
            $leaf = $product->resolvedProductTypeLabel();

            return $leaf ? $rootLabel.' — '.$leaf : $rootLabel;
        }

        if ($product->category) {
            $parent = $product->category->parent;

            return $parent
                ? $parent->name.' — '.$product->category->name
                : $product->category->name;
        }

        return '—';
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array{commission: float, royalties: float, designer_pay: float}
     */
    public function designerPayBreakdown(Product $product, ?array $meta = null): array
    {
        if ($meta === null) {
            $raw = $product->meta_data;
            $meta = is_array($raw) ? $raw : (json_decode($raw ?? '[]', true) ?: []);
        }

        $commission = round((float) ($meta['commission'] ?? 0), 2);
        $royalties = round((float) ($meta['royalties'] ?? 0), 2);

        return [
            'commission' => $commission,
            'royalties' => $royalties,
            'designer_pay' => round($commission + $royalties, 2),
        ];
    }

    /**
     * Flatten meta for admin product show — prefer appendable custom_fields (PDP-style).
     *
     * @param  array<string, mixed>  $metaData
     * @return array<string, scalar>
     */
    public function metaDataForDisplay(array $metaData): array
    {
        $metaData = Product::metaDataForApiResponse($metaData);

        $customRows = [];
        if (! empty($metaData['custom_fields']) && is_array($metaData['custom_fields'])) {
            foreach ($metaData['custom_fields'] as $field) {
                if (! is_array($field)) {
                    continue;
                }

                $label = trim((string) ($field['label'] ?? ''));
                $value = trim((string) ($field['value'] ?? ''));

                if ($label === '' || $value === '') {
                    continue;
                }

                $customRows[$label] = $value;
            }
        }

        if ($customRows !== []) {
            return $customRows;
        }

        foreach ([
            'story',
            'story_media',
            'story_media_input',
            'content_type',
            'is_certification',
            'product_type_id',
            'product_type_slug',
            'credential_id',
            'price',
            'listing_format',
            'custom_fields',
            'description',
            // Shown in dedicated Pricing / Designer pay section on product detail.
            'commission',
            'royalties',
        ] as $key) {
            unset($metaData[$key]);
        }

        return array_filter(
            $metaData,
            fn ($value) => $value !== null && $value !== '' && ! is_array($value)
        );
    }

    public function imageGenerationModelLabel(Product $product): ?string
    {
        $product->loadMissing('imageGenerationUsage.aiModel.provider');
        $usage = $product->imageGenerationUsage;

        if (! $usage) {
            return null;
        }

        $providerLabel = $this->providerLabel($usage->provider_code);
        $modelName = trim((string) ($usage->model_name ?? ''));
        if ($modelName === '' && $usage->aiModel) {
            $config = is_array($usage->aiModel->config) ? $usage->aiModel->config : [];
            $modelName = trim((string) ($config['model_name'] ?? $usage->aiModel->name ?? ''));
        }

        if ($providerLabel && $modelName) {
            return $providerLabel.' · '.$modelName;
        }

        return $modelName ?: $providerLabel;
    }

    private function providerLabel(?string $code): ?string
    {
        $code = strtolower(trim((string) $code));
        if ($code === '') {
            return null;
        }

        return match ($code) {
            'openai' => 'OpenAI',
            'gemini', 'google' => 'Gemini',
            'flux', 'bfl' => 'Flux',
            default => ucfirst(str_replace('_', ' ', $code)),
        };
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{slug: string, price: float, meta: array<string, mixed>}|null
     */
    public function jewelleryPricing(array $validated): ?array
    {
        $slug = Category::query()->whereKey((int) $validated['category_id'])->value('slug') ?: 'ring';
        $slug = (string) $slug;
        $payload = $this->calculationPayload($validated, $slug);
        $calcData = $this->toCalculatorInput($payload);

        $result = $this->jewelryCalc->calculatePrice($calcData);
        if (! ($result['success'] ?? false)) {
            return null;
        }

        $royalties = (float) ($payload['royalties'] ?? 0);
        $commission = (float) ($result['commission'] ?? 0);

        return [
            'slug' => $slug,
            'price' => round((float) $result['totalPrice'] + $royalties, 2),
            'meta' => $this->jewelleryMeta($validated, $slug, $commission),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $tree
     * @return array{rootCategories: list<array<string, mixed>>, subtypeMap: array<int, list<array<string, mixed>>>}
     */
    private function catalogFromTree(array $tree): array
    {
        $rootCategories = [];
        $subtypeMap = [];

        foreach ($tree as $root) {
            $slug = (string) ($root['slug'] ?? '');
            $rootCategories[] = array_merge($root, [
                'icon' => self::ROOT_ICONS[$slug] ?? 'mdi-tag-outline',
            ]);
            $subtypeMap[(int) $root['id']] = $root['children'] ?? [];
        }

        return compact('rootCategories', 'subtypeMap');
    }

    /**
     * @param  array<int, list<array<string, mixed>>>  $subtypeMap
     * @return array{selectedRootId: int|null, selectedSubtypeId: int|null, resolvedCategoryId: int|null}
     */
    private function selectionForProduct(?Product $product, array $subtypeMap): array
    {
        $empty = [
            'selectedRootId' => null,
            'selectedSubtypeId' => null,
            'resolvedCategoryId' => null,
        ];

        if (! $product) {
            return $empty;
        }

        $product->loadMissing('category.parent');
        $category = $product->category;

        if (! $category) {
            return $empty;
        }

        if ($category->isRoot()) {
            return [
                'selectedRootId' => (int) $category->id,
                'selectedSubtypeId' => null,
                'resolvedCategoryId' => null,
            ];
        }

        $parentId = (int) $category->parent_id;
        $listed = collect($subtypeMap[$parentId] ?? [])->firstWhere('id', $category->id);
        $subtypeId = $listed
            ? (int) $category->id
            : (int) (collect($subtypeMap[$parentId] ?? [])->first()['id'] ?? $category->id);

        return [
            'selectedRootId' => $parentId,
            'selectedSubtypeId' => $subtypeId,
            'resolvedCategoryId' => $subtypeId,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function calculationPayload(array $validated, string $slug): array
    {
        $payload = [
            'ringSize' => $validated['ringSize'] ?? 7,
            'goldKarat' => $validated['goldKarat'] ?? '14K',
            'goldType' => $validated['goldType'] ?? 'rose',
            'metalType' => $validated['metalType'],
            'stoneType' => $validated['stoneType'],
            'totalCaratWeight' => (float) ($validated['centerStoneCarat'] ?? 0) + (float) ($validated['sideStoneCarat'] ?? 0),
            'quality' => $this->normalizeQuality($validated['quality'] ?? 'good'),
            'royalties' => $validated['royalties'] ?? 0,
        ];

        if ($slug !== 'ring') {
            $payload['weight'] = $validated['weight'] ?? 0;
        }
        if (in_array($slug, ['necklace', 'bracelet', 'anklet'], true)) {
            $payload['lengthInches'] = $validated['lengthInches'] ?? 18;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function toCalculatorInput(array $payload): array
    {
        $data = [
            'metalType' => $payload['metalType'] ?? 'gold',
            'stoneType' => $payload['stoneType'] ?? 'diamond',
            'totalCaratWeight' => (float) ($payload['totalCaratWeight'] ?? 0),
        ];

        if (isset($payload['weight'])) {
            $data['weight'] = (float) $payload['weight'];
        }
        if (isset($payload['ringSize'])) {
            $data['ringSize'] = number_format((float) $payload['ringSize'], 1, '.', '');
        }

        $data['quality'] = $data['stoneType'] === 'diamond'
            ? ($payload['quality'] ?? 'good')
            : 'good';

        if ($data['metalType'] === 'gold') {
            $data['goldKarat'] = $payload['goldKarat'] ?? '14K';
            $data['goldType'] = $payload['goldType'] ?? 'rose';
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function jewelleryMeta(array $validated, string $slug, float $commission): array
    {
        $requiresCertification = Product::isCertificationRequiredForStoneType($validated['stoneType'] ?? null);

        $meta = [
            'description' => $validated['description'],
            'ringSize' => number_format((float) ($validated['ringSize'] ?? 7), 1, '.', ''),
            'metalType' => $validated['metalType'],
            'stoneType' => $validated['stoneType'],
            'is_certification' => $requiresCertification ? 1 : 0,
            'goldKarat' => $validated['goldKarat'] ?? '14K',
            'goldType' => $validated['goldType'] ?? 'rose',
            'quality' => $this->normalizeQuality($validated['quality'] ?? 'good'),
            'diamondShape' => $validated['diamondShape'] ?? 'Round',
            'centerStoneCarat' => $validated['centerStoneCarat'] ?? 0,
            'sideStoneCarat' => $validated['sideStoneCarat'] ?? 0,
            'totalCaratWeight' => (float) ($validated['centerStoneCarat'] ?? 0) + (float) ($validated['sideStoneCarat'] ?? 0),
            'royalties' => $validated['royalties'] ?? 0,
            'commission' => $commission,
            'product_type_slug' => $slug,
        ];

        if ($slug !== 'ring') {
            $meta['weight'] = $validated['weight'] ?? 0;
        }
        if (in_array($slug, ['necklace', 'bracelet', 'anklet'], true)) {
            $meta['lengthInches'] = (float) ($validated['lengthInches'] ?? 18);
        }

        return $meta;
    }

    private function normalizeQuality(string $quality): string
    {
        if (in_array($quality, ['0', '1', '2'], true)) {
            return ['0' => 'good', '1' => 'premium', '2' => 'excellent'][$quality];
        }

        return $quality;
    }
}
