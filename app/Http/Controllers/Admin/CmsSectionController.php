<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsSection;
use App\Models\Product;
use App\Models\Tag;
use App\Services\ImageUrlService;
use App\Services\JewelryCalculationService;
use App\Services\S3StorageService;
use App\Support\CmsFormHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CmsSectionController extends Controller
{
    public function index(Request $request)
    {
        $page = (string) $request->query('page', CmsSection::PAGE_NEW_HOME);

        $sections = CmsSection::query()
            ->forPage($page)
            ->orderBy('section_key')
            ->get();

        $pages = CmsSection::query()
            ->select('page')
            ->distinct()
            ->orderBy('page')
            ->pluck('page');

        return view('admin.pages.cms.wysiwyg', [
            'page' => $page,
            'pages' => $pages->isNotEmpty() ? $pages : collect([CmsSection::PAGE_NEW_HOME]),
            'sections' => $sections,
            'previewUrl' => rtrim(config('services.frontend.url'), '/')."/{$page}/preview",
        ]);
    }

    public function update(Request $request, CmsSection $cmsSection)
    {
        $validated = $request->validate([
            'data' => ['required', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $data = CmsFormHelper::reindexLists($validated['data']);
        if (in_array($cmsSection->section_key, [
            'hero',
            CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER,
        ], true) && (
            array_key_exists('hero_media', $data)
            || array_key_exists('heroMedia', $data)
            || array_key_exists('heroImage', $data)
            || array_key_exists('heroVideo', $data)
            || array_key_exists('image', $data)
        )) {
            if (! array_key_exists('hero_media', $data) && array_key_exists('heroMedia', $data)) {
                $data['hero_media'] = $data['heroMedia'];
            }
            unset($data['heroMedia']);
            $data = CmsSection::normalizeHeroMedia($data);
        }

        if ($cmsSection->section_key === CmsSection::SECTION_CHRISTMAS_LOOKBOOK) {
            $data['looks'] = $this->layoutChristmasLooks($data['looks'] ?? []);
        }

        $cmsSection->fill([
            'data' => $data,
            'is_active' => $request->boolean('is_active'),
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
        ])->save();

        CmsSection::forgetPageCache($cmsSection->page);

        return redirect()
            ->route('admin.cms.index', ['page' => $cmsSection->page])
            ->with('success', "Section \"{$cmsSection->section_key}\" updated.");
    }

    /**
     * Assign the bento layout from list order so editors only need to choose products.
     *
     * @param  mixed  $looks
     * @return list<array<string, mixed>>
     */
    private function layoutChristmasLooks(mixed $looks): array
    {
        if (! is_array($looks)) {
            return [];
        }

        $laidOut = [];
        foreach (array_values($looks) as $index => $look) {
            if (! is_array($look)) {
                continue;
            }

            if ($index === 0) {
                $size = 'hero';
                $side = 'right';
            } else {
                $position = $index - 1;
                $columnPosition = intdiv($position, 2);
                $cardPosition = $position % 2;
                $shortFirst = $columnPosition % 2 === 0;
                $size = ($cardPosition === 0) === $shortFirst ? 'short' : 'tall';
                $side = $columnPosition % 2 === 0 ? 'right' : 'left';
            }

            $hotspot = is_array($look['hotspot'] ?? null) ? $look['hotspot'] : [];
            $look['hotspot'] = [
                'x' => is_numeric($hotspot['x'] ?? null) ? min(100, max(0, (float) $hotspot['x'])) : 50,
                'y' => is_numeric($hotspot['y'] ?? null) ? min(100, max(0, (float) $hotspot['y'])) : 50,
            ];
            $look['size'] = $size;
            $look['side'] = $side;
            $laidOut[] = $look;
        }

        return $laidOut;
    }

    /**
     * Resolve a storefront product URL (or bare id) into the card fields used by
     * homepage CMS product cards.
     */
    public function resolveProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'tag_slug' => ['sometimes', 'required', 'string', 'max:100'],
        ]);

        $productId = $this->productIdFromUrl($validated['url']);

        if ($productId === null) {
            return response()->json([
                'success' => false,
                'message' => 'Paste a product page URL, e.g. https://takshila.cloud/product/706-leaf-inspired-necklace',
            ], 422);
        }

        $product = Product::with(['category.parent', 'tags'])->find($productId);

        // Same visibility rule as the public product page, so the card never links to a 404.
        if (! $product || ! $product->is_active || ! $product->is_community_uploaded) {
            return response()->json([
                'success' => false,
                'message' => "Product #{$productId} not found or not available on the storefront.",
            ], 404);
        }

        $tagSlug = null;
        if (isset($validated['tag_slug'])) {
            $tagSlug = strtolower(trim($validated['tag_slug']));
            $platformTagExists = Tag::query()
                ->whereRaw('LOWER(category) = ?', ['platform'])
                ->whereRaw('LOWER(slug) = ?', [$tagSlug])
                ->exists();
            $productHasPlatformTag = $product->tags->contains(
                fn (Tag $tag): bool => strtolower((string) $tag->category) === 'platform'
                    && strtolower((string) $tag->slug) === $tagSlug
            );

            if (! $platformTagExists) {
                return response()->json([
                    'success' => false,
                    'message' => "Platform tag \"{$tagSlug}\" was not found.",
                ], 404);
            }

            if (! $productHasPlatformTag) {
                return response()->json([
                    'success' => false,
                    'message' => "Product #{$productId} does not have the platform tag \"{$tagSlug}\".",
                ], 422);
            }
        }

        $productData = $this->productCardData($product);
        if ($tagSlug !== null) {
            $productData['tag_slug'] = $tagSlug;
        }

        return response()->json([
            'success' => true,
            'product' => $productData,
        ]);
    }

    /**
     * Resolve the first nine public products for an engagement tab's platform tag.
     */
    public function engagementProducts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tag_slug' => ['required', 'string', 'max:100'],
            'campaign_product_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $tagSlug = strtolower(trim($validated['tag_slug']));

        $tagExists = Tag::query()
            ->whereRaw('LOWER(category) = ?', ['platform'])
            ->whereRaw('LOWER(slug) = ?', [$tagSlug])
            ->exists();

        if (! $tagExists) {
            return response()->json([
                'success' => false,
                'message' => "Platform tag \"{$tagSlug}\" was not found.",
            ], 404);
        }

        $calculationService = new JewelryCalculationService();
        $imageUrlService = new ImageUrlService();
        $products = Product::query()
            ->where('products.is_active', true)
            ->where('products.is_community_uploaded', true)
            ->whereHas('tags', function ($query) use ($tagSlug): void {
                $query->whereRaw('LOWER(tags.category) = ?', ['platform'])
                    ->whereRaw('LOWER(tags.slug) = ?', [$tagSlug]);
            })
            ->when(
                ! empty($validated['campaign_product_id']),
                fn ($query) => $query->where('products.id', '<>', (int) $validated['campaign_product_id'])
            )
            ->with(['category.parent', 'mediaItems'])
            ->orderByDesc('products.created_at')
            ->orderByDesc('products.id')
            ->limit(9)
            ->get()
            ->map(fn (Product $product): array => $this->productCardData(
                $product,
                $calculationService,
                $imageUrlService,
            ))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }

    /**
     * @return array{product_id: int, name: string, price: string, detail: string, image: string, badge: null, href: string}
     */
    private function productCardData(
        Product $product,
        ?JewelryCalculationService $calculationService = null,
        ?ImageUrlService $imageUrlService = null,
    ): array {
        $name = trim((string) $product->name) ?: 'Untitled product';
        $price = $product->isCustomListing()
            ? (float) ($product->price ?? 0)
            : (float) $product->getDisplayPrice($calculationService);

        return [
            'product_id' => $product->id,
            // AI-generated names are often all lowercase; the storefront title-cases those.
            'name' => $name === mb_strtolower($name) ? Str::title($name) : $name,
            'price' => '$'.rtrim(rtrim(number_format($price, 2), '0'), '.'),
            'detail' => $this->productDetail($product),
            'image' => ($imageUrlService ?? app(ImageUrlService::class))->getProductImageUrl($product),
            'badge' => null,
            'href' => '/product/'.$product->id.($product->slug ? '-'.$product->slug : ''),
        ];
    }

    private function productIdFromUrl(string $url): ?int
    {
        $url = trim($url);

        if (ctype_digit($url)) {
            return (int) $url;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: $url;

        return preg_match('~/product/(\d+)~', $path, $matches) ? (int) $matches[1] : null;
    }

    /** "14K Yellow Gold · Round Diamond" — same metal/stone labels as the storefront. */
    private function productDetail(Product $product): string
    {
        $meta = $product->decodedMetaData();
        $metalType = strtolower(trim((string) ($meta['metalType'] ?? '')));
        $karat = strtoupper(rtrim(trim((string) ($meta['goldKarat'] ?? '')), 'kK'));
        $plating = strtolower(trim((string) ($meta['goldPlating'] ?? '')));

        $metal = match ($metalType) {
            'gold' => implode(' ', array_filter([
                $karat !== '' ? "{$karat}K" : '',
                ucfirst(strtolower(trim((string) ($meta['goldType'] ?? '')))),
                'Gold',
            ])),
            'silver' => in_array($plating, ['yellow', 'white', 'rose'], true)
                ? ucfirst($plating).' Gold-Plated Sterling Silver'
                : 'Sterling Silver',
            'platinum' => 'Platinum 950',
            default => ucfirst($metalType),
        };

        $stoneType = strtolower(trim((string) ($meta['stoneType'] ?? '')));
        $shape = strtolower(trim((string) ($meta['diamondShape'] ?? '')));

        $stone = match (true) {
            $stoneType === '' || $stoneType === 'none' => '',
            $stoneType === 'diamond' && $shape !== '' => ucfirst($shape).' Diamond',
            default => ucfirst($stoneType),
        };

        return implode(' · ', array_filter([$metal, $stone])) ?: (string) $product->resolvedProductTypeLabel();
    }

    public function uploadImage(Request $request)
    {
        $allowVideo = in_array($request->input('section_key'), [
            'hero',
            CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER,
        ], true);
        $validated = $request->validate([
            'image' => $allowVideo
                ? ['required', 'file', 'mimes:jpeg,png,jpg,gif,webp,mp4,mov,webm', 'max:102400']
                : ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:20480'],
            'page' => ['required', 'string', 'max:64'],
            'section_key' => ['required', 'string', 'max:64'],
        ]);

        $file = $request->file('image');
        $path = sprintf(
            'cms/%s/%s/%s.%s',
            Str::slug($validated['page']),
            Str::slug($validated['section_key']),
            (string) Str::uuid(),
            $file->extension()
        );

        $s3Service = new S3StorageService();
        $result = $s3Service->storeFile($path, file_get_contents($file->getRealPath()), 'public');

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload image: '.($result['error'] ?? 'Unknown error'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'url' => app(ImageUrlService::class)->getImageUrl($result['path']),
        ]);
    }
}
