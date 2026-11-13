<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsSection;
use App\Models\Product;
use App\Services\ImageUrlService;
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

        $cmsSection->fill([
            'data' => CmsFormHelper::reindexLists($validated['data']),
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
<<<<<<< HEAD
     * Resolve a storefront product URL (or bare id) into the id/name/price/detail/image
     * fields used by the homepage CMS's product-list sections (halloween picks,
     * engagement rings, first fine jewelry) so editors can paste a link instead of
     * typing dummy product data by hand.
=======
     * Resolve a storefront product URL (or bare id) into the card fields used by the
     * homepage CMS's product-list sections (halloween picks, engagement ring tabs,
     * first fine jewelry) so editors can paste a link instead of typing product data.
>>>>>>> 4bf8fac7887e2ea44dcf18028c00c19ad6e54192
     */
    public function resolveProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        $productId = $this->productIdFromUrl($validated['url']);

        if ($productId === null) {
            return response()->json([
                'success' => false,
                'message' => 'Paste a product page URL, e.g. https://takshila.cloud/product/706-leaf-inspired-necklace',
            ], 422);
        }

        $product = Product::with('category.parent')->find($productId);

        // Same visibility rule as the public product page, so the card never links to a 404.
        if (! $product || ! $product->is_active || ! $product->is_community_uploaded) {
            return response()->json([
                'success' => false,
                'message' => "Product #{$productId} not found or not available on the storefront.",
            ], 404);
        }

        $name = trim((string) $product->name) ?: 'Untitled product';
        $price = $product->isCustomListing()
            ? (float) ($product->price ?? 0)
            : (float) $product->getDisplayPrice();

        return response()->json([
            'success' => true,
            'product' => [
<<<<<<< HEAD
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled product',
                'price' => '$'.number_format($product->getDisplayPrice(), 0),
                'detail' => $detail,
=======
                'product_id' => $product->id,
                // AI-generated names are often all lowercase; the storefront title-cases those.
                'name' => $name === mb_strtolower($name) ? Str::title($name) : $name,
                'price' => '$'.rtrim(rtrim(number_format($price, 2), '0'), '.'),
                'detail' => $this->productDetail($product),
>>>>>>> 4bf8fac7887e2ea44dcf18028c00c19ad6e54192
                'image' => app(ImageUrlService::class)->getProductImageUrl($product),
                'badge' => null,
                'href' => '/product/'.$product->id.($product->slug ? '-'.$product->slug : ''),
            ],
        ]);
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
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp,svg', 'max:20480'],
            'page' => ['required', 'string', 'max:64'],
            'section_key' => ['required', 'string', 'max:64'],
        ]);

        $file = $request->file('image');
        $path = sprintf(
            'cms/%s/%s/%s.%s',
            Str::slug($validated['page']),
            Str::slug($validated['section_key']),
            (string) Str::uuid(),
            $file->getClientOriginalExtension()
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
