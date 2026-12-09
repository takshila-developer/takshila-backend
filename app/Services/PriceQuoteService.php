<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * One public price quote (POST /calculate/price) from the jewelry calculator. Shared by the
 * single and the batch endpoint so both price exactly the same way.
 */
class PriceQuoteService
{
    public function __construct(private readonly JewelryCalculationService $calculator) {}

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed> the response's data block
     *
     * @throws ValidationException when the input is not a priceable piece
     * @throws \RuntimeException when the calculator fails
     */
    public function quote(array $in): array
    {
        $rules = [
            'ringSize' => 'sometimes|numeric|min:3|max:13.5',
            'weight' => 'sometimes|numeric|min:0',
            'metalType' => 'required|string|in:gold,silver,platinum',
            'stoneType' => 'required|string|in:diamond,moissanite,sapphire,none',
            'centerStoneCarat' => 'sometimes|numeric|min:0',
            'sideStoneCarat' => 'sometimes|numeric|min:0',
            'totalCaratWeight' => 'required|numeric|min:0',
            'royalties' => 'sometimes|numeric|min:0',
        ];
        $metal = $in['metalType'] ?? null;
        $stone = $in['stoneType'] ?? null;

        if ($metal === 'gold') {
            $rules['goldKarat'] = 'required|string|in:10K,14K,18K';
            $rules['goldType'] = 'required|string|in:rose,yellow,white';
        }
        if ($metal === 'silver') {
            $rules['goldPlating'] = 'nullable|string|in:none,yellow,white,rose';
        }
        // Platinum is sold as a diamond piece or as plain metal. Other stones are not offered.
        if ($metal === 'platinum' && ! in_array($stone, ['diamond', 'none'], true)) {
            $rules['stoneType'] = 'required|string|in:diamond,none';
        }
        // Quality required for diamond + sapphire (shared pricing ladder). Metal-only needs none.
        if (in_array($stone, ['diamond', 'sapphire'], true) || ($metal === 'platinum' && $stone !== 'none')) {
            $rules['quality'] = 'required|string|in:good,premium,excellent';
        } else {
            $rules['quality'] = 'sometimes|string|in:good,premium,excellent';
        }

        Validator::make($in, $rules)->validate();
        if (! array_key_exists('ringSize', $in) && ! array_key_exists('weight', $in)) {
            throw ValidationException::withMessages([
                'ringSize' => ['ringSize or weight is required'],
                'weight' => ['ringSize or weight is required'],
            ]);
        }

        // If center+side are provided, prefer computed total
        $center = array_key_exists('centerStoneCarat', $in) ? (float) $in['centerStoneCarat'] : null;
        $side = array_key_exists('sideStoneCarat', $in) ? (float) $in['sideStoneCarat'] : null;
        $total = ($center !== null || $side !== null) ? ($center ?? 0) + ($side ?? 0) : (float) $in['totalCaratWeight'];

        $data = [
            'metalType' => $metal ?? 'gold',
            'stoneType' => $stone ?? 'diamond',
            'totalCaratWeight' => $total,
        ];
        if (array_key_exists('weight', $in)) {
            $data['weight'] = (float) $in['weight'];
        }
        if (array_key_exists('ringSize', $in)) {
            $data['ringSize'] = number_format((float) $in['ringSize'], 1, '.', '');
        }
        if ($data['metalType'] === 'platinum' && $data['stoneType'] !== 'none') {
            $data['stoneType'] = 'diamond';
        }
        // Quality ladder for diamond + sapphire; moissanite ignores quality tiers
        $data['quality'] = in_array($data['stoneType'], ['diamond', 'sapphire'], true) ? ($in['quality'] ?? 'good') : 'good';
        if ($data['metalType'] === 'gold') {
            $data['goldKarat'] = $in['goldKarat'];
            $data['goldType'] = $in['goldType'];
        }
        if ($data['metalType'] === 'silver') {
            $data['goldPlating'] = $in['goldPlating'] ?? 'none';
        }

        $result = $this->calculator->calculatePrice($data);
        if (! $result['success']) {
            throw new \RuntimeException($result['error'] ?? 'Unknown error occurred');
        }

        $royalties = array_key_exists('royalties', $in) ? (float) $in['royalties'] : 0.0;

        return [
            'totalPrice' => $result['totalPrice'],
            'totalPriceWithRoyalties' => $result['totalPrice'] + $royalties,
            'royalties' => $royalties,
            'commission' => $result['commission'],
            // Platform fee is the full markup on piece cost; commission is a separate % of piece cost
            'platformFee' => round($result['markupAmount'], 2),
            'breakdown' => [
                'goldWeight' => $result['goldWeight'],
                'qualityCost' => $result['qualityCost'],
                'metalCost' => $result['metalCost'],
                'rodiumCost' => $result['rodiumCost'],
                'workingChargesCost' => $result['workingChargesCost'],
                'diamondSettingCost' => $result['diamondSettingCost'],
                'certificationCost' => $result['certificationCost'],
                'shipmentCost' => $result['shipmentCost'],
                'baseSubtotal' => $result['baseSubtotal'],
                'markupAmount' => $result['markupAmount'],
                'baseTotalPrice' => $result['baseTotalPrice'],
            ],
            'quality' => [
                'name' => $result['quality'],
                'price' => $result['qualityPrice'],
            ],
        ];
    }
}
