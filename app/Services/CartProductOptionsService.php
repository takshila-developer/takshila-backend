<?php

namespace App\Services;

use App\Models\DesignSession;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartProductOptionsService
{
    /** Estimated metal weight of a piece that has no listed weight, e.g. a Design Studio design (grams). */
    public const DEFAULT_PIECE_WEIGHT = 5.0;

    /** How far a buyer may move the metal weight from the piece's estimate. */
    public const BUYER_WEIGHT_TOLERANCE = 0.15;

    /** Options a buyer may choose on a co-fabricated product page. */
    private const BUYER_SPEC_FIELDS = [
        'metalType',
        'stoneType',
        'goldType',
        'goldKarat',
        'goldPlating',
        'ringSize',
        'weight',
        'quality',
        'diamondShape',
        'centerStoneCarat',
        'sideStoneCarat',
        'totalCaratWeight',
    ];

    /**
     * The metal weights a buyer may choose: the estimate ±15%, in 0.1 g steps (same rule as the storefront).
     *
     * @return array{0: float, 1: float}
     */
    public static function buyerWeightRange(?float $estimate): array
    {
        $base = $estimate !== null && $estimate > 0 ? $estimate : self::DEFAULT_PIECE_WEIGHT;

        return [
            ceil(round($base * (1 - self::BUYER_WEIGHT_TOLERANCE) * 10, 6)) / 10,
            floor(round($base * (1 + self::BUYER_WEIGHT_TOLERANCE) * 10, 6)) / 10,
        ];
    }

    /** A studio design has no listed weight of its own: its weight field is what the buyer last chose. */
    private function weightEstimate(Product $product): ?float
    {
        if (DesignSession::query()->where('product_id', $product->id)->exists()) {
            return null;
        }
        $metaData = json_decode((string) $product->meta_data, true) ?? [];
        $weight = floatval($metaData['weight'] ?? 0);

        return $weight > 0 ? $weight : null;
    }

    /**
     * Prices a cart or wishlist line on the server. Buyers may only choose options on co-fabricated
     * products, and royalties always come from the product, never from the request.
     *
     * @param  bool  $strict  false for the wishlist: an unavailable combination falls back to the display price
     * @return array{product_options: array<string, mixed>, amount: float}
     */
    public function resolve(Product $product, Request $request, bool $strict = true): array
    {
        $metaData = json_decode((string) $product->meta_data, true) ?? [];
        $royalties = max(0.0, (float) ($metaData['royalties'] ?? 0));

        if ($product->isCoFabricated()) {
            return $this->resolveBuyerConfiguration($product, $metaData, $request, $royalties, $strict);
        }

        $productOptions = $metaData;
        $calculatedPrice = $product->price ?? 0;

        $hasRequiredFields = (isset($metaData['ringSize']) || isset($metaData['weight']))
            && isset($metaData['metalType'])
            && isset($metaData['stoneType'])
            && isset($metaData['totalCaratWeight']);

        if (($metaData['metalType'] ?? 'gold') === 'gold') {
            $hasRequiredFields = $hasRequiredFields
                && isset($metaData['goldKarat'])
                && isset($metaData['goldType']);
        }

        if (in_array($metaData['stoneType'] ?? 'diamond', ['diamond', 'sapphire'], true)) {
            $hasRequiredFields = $hasRequiredFields && isset($metaData['quality']);
        }

        if ($hasRequiredFields) {
            $calculationService = new JewelryCalculationService();

            $calculationData = [
                'metalType' => $metaData['metalType'] ?? 'gold',
                'stoneType' => $metaData['stoneType'] ?? 'diamond',
                'totalCaratWeight' => floatval($metaData['totalCaratWeight']),
            ];
            if (isset($metaData['weight'])) {
                $calculationData['weight'] = floatval($metaData['weight']);
            }
            if (isset($metaData['ringSize'])) {
                $calculationData['ringSize'] = number_format((float) $metaData['ringSize'], 1, '.', '');
            }

            if (in_array($calculationData['stoneType'], ['diamond', 'sapphire'], true)) {
                $calculationData['quality'] = $metaData['quality'] ?? 'good';
            } else {
                $calculationData['quality'] = 'good';
            }

            if ($calculationData['metalType'] === 'gold') {
                $calculationData['goldKarat'] = $metaData['goldKarat'];
                $calculationData['goldType'] = $metaData['goldType'];
            }

            if ($calculationData['metalType'] === 'silver') {
                $calculationData['goldPlating'] = $metaData['goldPlating'] ?? 'none';
            }

            $calculationResult = $calculationService->calculatePrice($calculationData);

            if ($calculationResult['success']) {
                $calculatedPrice = $calculationResult['totalPrice'] + $royalties;

                $productOptions = array_merge(
                    $metaData,
                    $this->breakdownFromCalculation($calculationResult, $royalties),
                    ['calculatedPrice' => $calculatedPrice],
                );
            }
        }

        return [
            'product_options' => $productOptions,
            'amount' => (float) $calculatedPrice,
        ];
    }

    /**
     * The buyer's choices on top of the design's own options. Weight stays within the estimate's range and
     * ring sizes only apply to rings, so no request can price a piece below what it is made of.
     *
     * @param  array<string, mixed>  $metaData
     * @return array{product_options: array<string, mixed>, amount: float}
     */
    private function resolveBuyerConfiguration(
        Product $product,
        array $metaData,
        Request $request,
        float $royalties,
        bool $strict,
    ): array {
        $specs = array_filter(
            array_merge(
                array_intersect_key($metaData, array_flip(self::BUYER_SPEC_FIELDS)),
                $request->only(self::BUYER_SPEC_FIELDS),
            ),
            fn ($value) => $value !== null && $value !== '',
        );

        $specs['metalType'] ??= 'gold';
        $specs['stoneType'] ??= 'diamond';
        if ($specs['metalType'] === 'gold') {
            $specs['goldKarat'] ??= '14K';
            $specs['goldType'] ??= 'yellow';
        } else {
            unset($specs['goldKarat'], $specs['goldType']);
        }
        if ($specs['metalType'] === 'silver') {
            $specs['goldPlating'] ??= 'none';
        } else {
            unset($specs['goldPlating']);
        }
        if (in_array($specs['stoneType'], ['diamond', 'sapphire'], true)) {
            $specs['quality'] ??= 'good';
        }

        if (isset($specs['centerStoneCarat']) || isset($specs['sideStoneCarat'])) {
            $specs['totalCaratWeight'] = floatval($specs['centerStoneCarat'] ?? 0) + floatval($specs['sideStoneCarat'] ?? 0);
        }
        $specs['totalCaratWeight'] = floatval($specs['totalCaratWeight'] ?? 1.0);

        $product->loadMissing('category');
        if (isset($metaData['ringSize']) || $product->category?->slug === 'ring') {
            $specs['ringSize'] = number_format((float) ($specs['ringSize'] ?? 7), 1, '.', '');
        } else {
            unset($specs['ringSize']);
        }

        // Also the fallback when a ring size has no weight in the pricing table.
        $estimate = $this->weightEstimate($product);
        [$minWeight, $maxWeight] = self::buyerWeightRange($estimate);
        $specs['weight'] = min($maxWeight, max($minWeight, floatval($specs['weight'] ?? $estimate ?? self::DEFAULT_PIECE_WEIGHT)));

        $input = Product::priceCalculationInput($specs);
        $calculationResult = $input === null ? null : (new JewelryCalculationService())->calculatePrice($input);

        if (! ($calculationResult['success'] ?? false)) {
            if ($strict) {
                throw ValidationException::withMessages([
                    'product_id' => [$calculationResult['error'] ?? 'This combination of options is not available for this design.'],
                ]);
            }

            return [
                'product_options' => $specs,
                'amount' => (float) $product->getDisplayPrice(),
            ];
        }

        $calculatedPrice = $calculationResult['totalPrice'] + $royalties;

        return [
            'product_options' => array_merge(
                $specs,
                $this->breakdownFromCalculation($calculationResult, $royalties),
                ['calculatedPrice' => $calculatedPrice],
            ),
            'amount' => (float) $calculatedPrice,
        ];
    }

    /**
     * @return array<string, float>
     */
    private function breakdownFromCalculation(array $calculationResult, float $royalties = 0): array
    {
        $platformFee = round($calculationResult['markupAmount'], 2);

        return [
            'commission' => $calculationResult['commission'],
            'royalties' => $royalties,
            'qualityCost' => $calculationResult['qualityCost'],
            'metalCost' => $calculationResult['metalCost'],
            'rodiumCost' => $calculationResult['rodiumCost'],
            'workingChargesCost' => $calculationResult['workingChargesCost'],
            'diamondSettingCost' => $calculationResult['diamondSettingCost'],
            'certificationCost' => $calculationResult['certificationCost'],
            'shipmentCost' => $calculationResult['shipmentCost'],
            'markupAmount' => $calculationResult['markupAmount'],
            'platformFee' => $platformFee,
        ];
    }
}
