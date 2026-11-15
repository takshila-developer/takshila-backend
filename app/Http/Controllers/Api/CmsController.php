<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CmsSection;
use Illuminate\Http\JsonResponse;

class CmsController extends Controller
{
    /** Public, cached content for a page: GET /api/v1/cms/{page} */
    public function show(string $page): JsonResponse
    {
        $sections = CmsSection::renderedForPage($page);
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

        return response()->json([
            'success' => true,
            'page' => $page,
            'sections' => $sections,
        ]);
    }
}
