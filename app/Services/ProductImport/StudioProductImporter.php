<?php

namespace App\Services\ProductImport;

use App\Models\Media;
use App\Models\Product;
use App\Models\User;
use App\Services\JewelryCalculationService;
use App\Services\ProductMediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creates bulk-imported jewellery as design-studio (co-fabricated) products that are already
 * published to the community, owned by any active user. The price comes from the calculator.
 */
class StudioProductImporter
{
    public function __construct(private readonly JewelryCalculationService $calculator) {}

    /**
     * @param  array<string, mixed>  $specs  validated jewellery fields (metalType, stoneType, ringSize or weight, ...)
     * @param  list<UploadedFile>  $images
     * @param  list<int>  $tagIds
     */
    public function create(User $user, array $specs, array $images, array $tagIds): Product
    {
        $meta = $this->jewelleryMeta($specs);

        $input = Product::priceCalculationInput($meta);
        if ($input === null) {
            throw new RuntimeException('The jewellery specs are incomplete, so the product cannot be priced.');
        }
        $pricing = $this->calculator->calculatePrice($input);
        if (! $pricing['success']) {
            throw new RuntimeException('Price calculation failed: '.($pricing['error'] ?? 'unknown error'));
        }

        $price = round((float) $pricing['totalPrice'], 2);
        $commission = round((float) ($pricing['commission'] ?? 0), 2);
        $meta['commission'] = $commission;
        $meta['royalties'] = 0;
        $meta['share_and_earn'] = $this->shareAndEarn($price, $commission);
        $meta['import_source'] = 'bulk_import';

        $media = (new ProductMediaStorage)->storeMany($images, 'image');

        return DB::transaction(function () use ($user, $specs, $meta, $price, $media, $tagIds): Product {
            $product = Product::create([
                'name' => $specs['name'],
                'user_id' => $user->id,
                'category_id' => $specs['category_id'],
                'meta_data' => json_encode($meta),
                'details' => $specs['description'],
                'price' => $price,
                'fabrication_type' => Product::FABRICATION_CO_FABRICATED,
                'is_community_uploaded' => true,
                'is_active' => true,
                'is_certification' => Product::isCertificationRequiredForStoneType($meta['stoneType']),
            ]);

            $product->syncMediaCollection(Media::COLLECTION_PRODUCT, $media);
            $product->tags()->sync(array_fill_keys($tagIds, ['source' => 'manual']));

            return $product;
        });
    }

    /**
     * Same meta shape the studio stores (StudioPack::payloadFromMaterials), sized by ring size or weight.
     *
     * @param  array<string, mixed>  $specs
     * @return array<string, mixed>
     */
    private function jewelleryMeta(array $specs): array
    {
        $stoneType = (string) $specs['stoneType'];
        $carat = $stoneType === 'none' ? 0.0 : (float) ($specs['centerStoneCarat'] ?? 0);

        $meta = [
            'description' => $specs['description'],
            'metalType' => $specs['metalType'],
            'goldType' => $specs['goldType'] ?? 'yellow',
            'goldKarat' => $specs['goldKarat'] ?? '14K',
            'goldPlating' => 'none',
            'stoneType' => $stoneType,
            'diamondShape' => 'Round',
            'quality' => $specs['quality'] ?? 'good',
            'centerStoneCarat' => $carat,
            'sideStoneCarat' => 0,
            'totalCaratWeight' => $carat,
            'is_certification' => Product::isCertificationRequiredForStoneType($stoneType) ? 1 : 0,
        ];

        // Only one sizing key: the calculator prefers ringSize, so a stray one would override weight.
        if (isset($specs['ringSize'])) {
            $meta['ringSize'] = number_format((float) $specs['ringSize'], 1, '.', '');
        } else {
            $meta['weight'] = (float) $specs['weight'];
        }
        if (isset($specs['lengthInches'])) {
            $meta['lengthInches'] = (float) $specs['lengthInches'];
        }

        return $meta;
    }

    /**
     * Mirrors CommunityPublishController::publish(), so imported pieces behave like shared studio designs.
     *
     * @return array<string, mixed>
     */
    private function shareAndEarn(float $price, float $commission): array
    {
        $now = now()->toIso8601String();

        return [
            'buyer_can_change' => [
                'metal_and_colour' => true,
                'centre_stone' => true,
                'side_stones' => true,
                'length_and_weight' => true,
                'engraving' => true,
                'design_changes' => true,
            ],
            'originality_confirmed' => true,
            'originality_confirmed_at' => $now,
            'earnings' => [
                'source' => 'jewelry_calculator',
                'buyer_pays' => $price,
                'royalty_amount' => 0,
                'commission_amount' => $commission,
                'designer_earn' => $commission,
            ],
            'payout_status' => 'pending_details',
            'payouts_coming_soon' => true,
            'published_at' => $now,
        ];
    }
}
