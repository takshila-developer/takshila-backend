<?php

namespace App\Services;

use App\Models\DesignSession;
use App\Models\Product;
use Illuminate\Http\Request;

class CartProductOptionsService
{
    /** Estimated metal weight of a piece that has no listed weight, e.g. a Design Studio design (grams). */
    public const DEFAULT_PIECE_WEIGHT = 5.0;

    /** How far a buyer may move the metal weight from the piece's estimate. */
    public const BUYER_WEIGHT_TOLERANCE = 0.15;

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
     * @return array{product_options: array<string, mixed>, amount: float}
     */
    public function resolve(Product $product, Request $request): array
    {
        $productOptions = [];
        $calculatedPrice = $product->getDisplayPrice();

        $customerSpecs = $request->only([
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
        ]);

        $customerSpecs = array_filter($customerSpecs, fn ($value) => $value !== null && $value !== '');

        if (! empty($customerSpecs)) {
            $center = array_key_exists('centerStoneCarat', $customerSpecs)
                ? floatval($customerSpecs['centerStoneCarat'])
                : null;
            $side = array_key_exists('sideStoneCarat', $customerSpecs)
                ? floatval($customerSpecs['sideStoneCarat'])
                : null;
            if (($center !== null) || ($side !== null)) {
                $customerSpecs['totalCaratWeight'] = floatval($center ?? 0) + floatval($side ?? 0);
            }

            $calculationService = new JewelryCalculationService();

            $calculationData = [
                'metalType' => $customerSpecs['metalType'] ?? 'gold',
                'stoneType' => $customerSpecs['stoneType'] ?? 'diamond',
                'totalCaratWeight' => floatval($customerSpecs['totalCaratWeight'] ?? 1.0),
            ];
            if (isset($customerSpecs['weight'])) {
                [$minWeight, $maxWeight] = self::buyerWeightRange($this->weightEstimate($product));
                $customerSpecs['weight'] = min($maxWeight, max($minWeight, floatval($customerSpecs['weight'])));
                $calculationData['weight'] = $customerSpecs['weight'];
            }
            if (isset($customerSpecs['ringSize'])) {
                $calculationData['ringSize'] = number_format((float) $customerSpecs['ringSize'], 1, '.', '');
            }

            if (in_array($calculationData['stoneType'] ?? 'diamond', ['diamond', 'sapphire'], true)) {
                $calculationData['quality'] = $customerSpecs['quality'] ?? 'good';
            } else {
                $calculationData['quality'] = 'good';
            }

            if ($calculationData['metalType'] === 'gold') {
                $calculationData['goldKarat'] = $customerSpecs['goldKarat'] ?? '14K';
                $calculationData['goldType'] = $customerSpecs['goldType'] ?? 'yellow';
            }

            if ($calculationData['metalType'] === 'silver') {
                $calculationData['goldPlating'] = $customerSpecs['goldPlating'] ?? 'none';
            }

            $calculationResult = $calculationService->calculatePrice($calculationData);

            if ($calculationResult['success']) {
                $royalties = floatval($request->input('royalties', 0));
                if ($royalties <= 0) {
                    $metaData = json_decode($product->meta_data, true) ?? [];
                    $royalties = floatval($metaData['royalties'] ?? 0);
                }

                $calculatedPrice = $calculationResult['totalPrice'] + $royalties;
                $productOptions = array_merge(
                    $customerSpecs,
                    $this->breakdownFromCalculation($calculationResult, $royalties),
                    ['calculatedPrice' => $calculatedPrice],
                );
            }
        } else {
            $metaData = json_decode($product->meta_data, true) ?? [];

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
                    $royalties = floatval($metaData['royalties'] ?? 0);
                    $calculatedPrice = $calculationResult['totalPrice'] + $royalties;

                    $productOptions = array_merge(
                        $metaData,
                        $this->breakdownFromCalculation($calculationResult, $royalties),
                        ['calculatedPrice' => $calculatedPrice],
                    );
                } else {
                    $productOptions = $metaData;
                    $calculatedPrice = $product->price ?? 0;
                }
            } else {
                $productOptions = $metaData;
                $calculatedPrice = $product->price ?? 0;
            }
        }

        return [
            'product_options' => $productOptions,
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
