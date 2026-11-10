<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Tag;
use App\Services\ImageUrlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Designer Studio "Share it and earn" publish flow.
 * Framer: title, story, tags, buyer-change flags, 6% earnings (4% royalty + 2% commission),
 * originality confirm, payouts optional / coming soon.
 */
class CommunityPublishController extends Controller
{
    /**
     * Publish an owned product to Community with Share-it-and-earn listing data.
     * Earnings amounts come from the jewelry price calculator (commission / royalties),
     * not Framer’s static 4%+2% copy.
     * POST /api/product/{id}/publish-to-community
     */
    public function publish(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|min:2|max:120',
                'story' => 'nullable|string|max:2000',
                'tags' => 'nullable|array|max:10',
                'tags.*' => 'string|max:24',
                'tag_ids' => 'nullable|array|max:10',
                'tag_ids.*' => 'integer|exists:tags,id',
                'buyer_can_change' => 'nullable|array',
                'buyer_can_change.metal_and_colour' => 'sometimes|boolean',
                'buyer_can_change.centre_stone' => 'sometimes|boolean',
                'buyer_can_change.side_stones' => 'sometimes|boolean',
                'buyer_can_change.length_and_weight' => 'sometimes|boolean',
                'buyer_can_change.engraving' => 'sometimes|boolean',
                'buyer_can_change.design_changes' => 'sometimes|boolean',
                'originality_confirmed' => 'required|accepted',
                'buyer_pays' => 'nullable|numeric|min:0',
                // From /api/calculate/price — source of truth for designer earnings
                'commission' => 'nullable|numeric|min:0',
                'royalties' => 'nullable|numeric|min:0',
            ]);

            $product = Product::with(['category', 'tags', 'user'])->findOrFail($id);

            if ((int) $product->user_id !== (int) Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to publish this product',
                ], 403);
            }

            $title = trim($validated['title']);
            $story = trim((string) ($validated['story'] ?? ''));
            $buyerPays = isset($validated['buyer_pays'])
                ? round((float) $validated['buyer_pays'], 2)
                : round((float) ($product->price ?? 0), 2);

            $commissionAmount = round((float) ($validated['commission'] ?? 0), 2);
            $royaltyAmount = round((float) ($validated['royalties'] ?? 0), 2);
            $designerEarn = round($royaltyAmount + $commissionAmount, 2);

            $buyerCanChange = array_merge([
                'metal_and_colour' => true,
                'centre_stone' => true,
                'side_stones' => true,
                'length_and_weight' => true,
                'engraving' => true,
                'design_changes' => true,
            ], $validated['buyer_can_change'] ?? []);

            foreach ($buyerCanChange as $key => $value) {
                $buyerCanChange[$key] = (bool) $value;
            }

            $meta = $product->decodedMetaData();
            $meta['share_and_earn'] = [
                'buyer_can_change' => $buyerCanChange,
                'originality_confirmed' => true,
                'originality_confirmed_at' => now()->toIso8601String(),
                'earnings' => [
                    'source' => 'jewelry_calculator',
                    'buyer_pays' => $buyerPays,
                    'royalty_amount' => $royaltyAmount,
                    'commission_amount' => $commissionAmount,
                    'designer_earn' => $designerEarn,
                ],
                // Payouts: optional at publish; details / withdrawals coming soon
                'payout_status' => 'pending_details',
                'payouts_coming_soon' => true,
                'published_at' => now()->toIso8601String(),
            ];
            // Persist calculator amounts for cart / order accrual
            $meta['commission'] = $commissionAmount;
            $meta['royalties'] = $royaltyAmount;
            $meta['description'] = $story !== '' ? $story : ($meta['description'] ?? '');

            $product->name = $title;
            $product->details = $story !== '' ? $story : $product->details;
            $product->is_community_uploaded = true;
            $product->is_active = true;
            if ($buyerPays > 0) {
                $product->price = $buyerPays;
            }
            $product->meta_data = json_encode($meta);
            $product->save();

            $syncData = [];
            foreach (array_slice($validated['tag_ids'] ?? [], 0, 10) as $tagId) {
                $syncData[(int) $tagId] = ['source' => 'designer'];
            }

            $tagNames = collect($validated['tags'] ?? [])
                ->map(fn ($t) => trim((string) $t))
                ->filter(fn ($t) => $t !== '')
                ->unique(fn ($t) => Str::lower($t))
                ->take(10)
                ->values();

            foreach ($tagNames as $name) {
                $slug = Str::slug($name);
                if ($slug === '') {
                    continue;
                }
                $tag = Tag::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'slug' => $slug,
                        'is_active' => true,
                        'category' => 'community',
                    ]
                );
                $syncData[$tag->id] = ['source' => 'designer'];
            }
            $product->tags()->sync($syncData);
            $product->load(['tags', 'category', 'user']);

            return response()->json([
                'success' => true,
                'message' => 'Design posted on community!',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'details' => $product->details,
                        'price' => (float) $product->price,
                        'is_community_uploaded' => true,
                        'product_type' => Product::productTypeForApi($product->category),
                        'image' => app(ImageUrlService::class)->getProductImageUrl($product),
                        'tags' => $product->tags->map(fn (Tag $t) => [
                            'id' => $t->id,
                            'name' => $t->name,
                            'slug' => $t->slug,
                        ])->values(),
                        'share_and_earn' => $meta['share_and_earn'],
                    ],
                    'earnings' => $meta['share_and_earn']['earnings'],
                    'payouts' => [
                        'status' => 'pending_details',
                        'coming_soon' => true,
                        'message' => 'You can publish now. We’ll hold your earnings until you add payout details.',
                    ],
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Community publish failed', [
                'product_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to publish to community',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Earnings preview for the Share drawer — pass calculator amounts through.
     * GET /api/product/earn-estimate?buyer_pays=&commission=&royalties=
     */
    public function earnEstimate(Request $request)
    {
        $validated = $request->validate([
            'buyer_pays' => 'required|numeric|min:0',
            'commission' => 'nullable|numeric|min:0',
            'royalties' => 'nullable|numeric|min:0',
        ]);

        $buyerPays = round((float) $validated['buyer_pays'], 2);
        $commission = round((float) ($validated['commission'] ?? 0), 2);
        $royalty = round((float) ($validated['royalties'] ?? 0), 2);

        return response()->json([
            'success' => true,
            'data' => [
                'buyer_pays' => $buyerPays,
                'royalty_amount' => $royalty,
                'commission_amount' => $commission,
                'designer_earn' => round($royalty + $commission, 2),
                'source' => 'jewelry_calculator',
                'payouts_coming_soon' => true,
                'note' => 'Amounts from the jewelry price calculator. Payout details coming soon.',
            ],
        ]);
    }
}
