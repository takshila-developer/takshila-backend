<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CmsSection;
use App\Models\Media;
use App\Models\Product;
use App\Services\Cms\CmsProductCards;
use App\Services\ImageUrlService;
use App\Services\JewelryCalculationService;
use App\Services\ProductBadgeService;
use App\Services\ProductMediaStorage;
use Illuminate\Http\JsonResponse;

class CmsController extends Controller
{
    /** Public, cached content for a page: GET /api/v1/cms/{page} */
    public function show(string $page, CmsProductCards $productCards): JsonResponse
    {
        $sections = CmsSection::renderedForPage($page);
        foreach (['hero', CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER] as $heroSectionKey) {
            if (isset($sections[$heroSectionKey]) && is_array($sections[$heroSectionKey])) {
                $sections[$heroSectionKey] = CmsSection::normalizeHeroMedia($sections[$heroSectionKey]);
                $sections[$heroSectionKey]['is_video'] = $this->isVideoMedia(
                    $sections[$heroSectionKey]['hero_media']
                );
            }
        }

        $community = $sections['press_community']['community'] ?? null;

        if (is_array($community)) {
            $images = $community['images'] ?? [];
            $productIds = $community['product_ids'] ?? [];

            $community['images'] = [];
            foreach ($images as $index => $image) {
                $community['images'][] = [
                    'image_url' => is_array($image) ? ($image['image_url'] ?? '') : $image,
                    'product_id' => is_array($image)
                        ? ($image['product_id'] ?? null)
                        : ($productIds[$index] ?? null),
                ];
            }

            unset($community['product_ids']);
            $sections['press_community']['community'] = $community;
        }

        if ($page === CmsSection::PAGE_NEW_HOME) {
            $sections = $productCards->refresh($sections);
            $christmas = $sections['christmas'] ?? [];
            $christmas = is_array($christmas) ? $christmas : [];
            $christmas['products'] = $this->christmasProducts();
            $sections['christmas'] = $christmas;
        }

        return response()->json([
            'success' => true,
            'page' => $page,
            'sections' => $sections,
        ]);
    }

    private function isVideoMedia(string $media): bool
    {
        $extension = strtolower(pathinfo(parse_url($media, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'mov', 'webm'], true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function christmasProducts(): array
    {
        $imageUrlService = new ImageUrlService();
        $calculationService = new JewelryCalculationService();
        $badgeService = new ProductBadgeService();

        return Product::query()
            ->where('products.is_active', true)
            ->where('products.is_community_uploaded', true)
            ->whereHas('tags', function ($query): void {
                $query->whereRaw('LOWER(tags.slug) = ?', ['christmas'])
                    ->whereRaw('LOWER(tags.category) = ?', ['platform'])
                    ->where('tags.is_active', true);
            })
            ->with(['category.parent', 'mediaItems', 'post.mediaItems', 'tags'])
            ->orderByDesc('products.created_at')
            ->get()
            ->map(function (Product $product) use ($imageUrlService, $calculationService, $badgeService): array {
                $metaData = $product->decodedMetaData();
                $price = $product->getDisplayPrice($calculationService);
                $customizableFrom = $product->customizableFromPrice($calculationService);
                $listingMedia = ProductMediaStorage::entriesForApi(
                    $product->getLegacyMediaMap(Media::COLLECTION_PRODUCT)
                );
                $story = $product->storyFieldsForApi();

                return [
                    'item_type' => 'product',
                    'id' => $product->id,
                    'name' => $product->name ?? 'Untitled',
                    'slug' => $product->slug,
                    'description' => $metaData['description'] ?? '',
                    'image' => $imageUrlService->getProductImageUrl($product),
                    'images' => array_column($listingMedia, 'url'),
                    'media' => $listingMedia,
                    'price' => $price,
                    'customizable_from' => $customizableFrom !== null && $customizableFrom < $price
                        ? $customizableFrom
                        : null,
                    'badge' => $badgeService->badgeFor($product),
                    'product_category' => $product->resolvedRootCategorySlug(),
                    'product_type_label' => $product->resolvedProductTypeLabel(),
                    'is_custom_listing' => $product->isCustomListing(),
                    ...$product->fabricationTypeForApi(),
                    'product_type' => Product::productTypeForApi($product->category),
                    'category' => Product::categoryForApi($product->category),
                    'meta_data' => Product::metaDataForApiResponse($metaData),
                    'tags' => $product->publicTagsForApi(),
                    'product_story' => $story['product_story'],
                    'content_type' => $story['content_type'] ?? null,
                    'content_type_label' => $story['content_type_label'] ?? null,
                    'content_media' => $story['content_media'],
                    'content_media_entries' => $story['content_media_entries'],
                    'href' => '/product/'.$product->id.($product->slug ? '-'.$product->slug : ''),
                ];
            })
            ->all();
    }
}
