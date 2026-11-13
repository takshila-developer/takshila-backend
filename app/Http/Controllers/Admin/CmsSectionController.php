<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsSection;
use App\Models\Product;
use App\Services\ImageUrlService;
use App\Services\S3StorageService;
use App\Support\CmsFormHelper;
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
     * Resolve a storefront product URL (or bare id) into the id/name/price/detail/image
     * fields used by the homepage CMS's product-list sections (halloween picks,
     * engagement rings, first fine jewelry) so editors can paste a link instead of
     * typing dummy product data by hand.
     */
    public function resolveProduct(Request $request)
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        if (! preg_match('/(\d+)/', $validated['url'], $matches)) {
            return response()->json([
                'success' => false,
                'message' => "Couldn't find a product id in that URL.",
            ], 422);
        }

        $product = Product::with('tags')->find((int) $matches[1]);

        if (! $product || ! $product->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found or not available.',
            ], 404);
        }

        $metalTags = $product->tags->where('category', 'Metal')->pluck('name')->implode(' & ');
        $stoneTags = $product->tags->where('category', 'Stone')->pluck('name')->implode(' & ');
        $detail = collect([$metalTags, $stoneTags])->filter()->implode(' · ');

        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled product',
                'price' => '$'.number_format($product->getDisplayPrice(), 0),
                'detail' => $detail,
                'image' => app(ImageUrlService::class)->getProductImageUrl($product),
                'badge' => null,
                'url' => $validated['url'],
            ],
        ]);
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
