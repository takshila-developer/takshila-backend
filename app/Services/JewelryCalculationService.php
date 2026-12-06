<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JewelryCalculationService
{
    public const MARKUP_RATE = 0.10;
    public const COMMISSION_RATE = 0.035;

    /**
     * Ring-size and buyer weights are gold weights. The same piece in platinum (21.4 g/cm³) weighs about
     * 1.6x as much as in 14K gold (13.1 g/cm³), so platinum metal and working charges use this factor.
     */
    public const PLATINUM_WEIGHT_FACTOR = 1.6;

    private $jewelryCosts;
    private $ringSizeWeights;
    private $goldPurity;
    private $qualityPrices;
    private $markupRate;
    private $commissionRate;

    public function __construct()
    {
        $this->loadSettings();
    }

    /**
     * Load all jewelry settings from database
     */
    private function loadSettings()
    {
        try {
            $settings = DB::table('jewelry_settings')->get();

            // Format data for easier access
            $this->jewelryCosts = $settings->where('category', 'cost')->pluck('value', 'name');
            $this->ringSizeWeights = $settings->where('category', 'ring_size')->pluck('value', 'name');

            // Gold purity percentages
            $purities = $settings->where('category', 'purity');
            $this->goldPurity = [];
            foreach ($purities as $item) {
                $this->goldPurity[$item->name][$item->sub_name] = (float) $item->value;
            }

            // Quality prices (loaded from database)
            $qualitySettings = $settings->where('category', 'quality');
            $this->qualityPrices = [];
            foreach ($qualitySettings as $item) {
                $this->qualityPrices[$item->name] = (float) $item->value;
            }

            $pricing = $settings->where('category', 'pricing')->pluck('value', 'name');
            $legacyCommission = $settings->where('category', 'commission')->firstWhere('name', 'commission');

            $this->markupRate = $this->percentToRate(
                isset($pricing['markup']) ? (float) $pricing['markup'] : null,
                self::MARKUP_RATE
            );
            $this->commissionRate = $this->percentToRate(
                isset($pricing['commission'])
                    ? (float) $pricing['commission']
                    : (isset($legacyCommission->value) ? (float) $legacyCommission->value : null),
                self::COMMISSION_RATE
            );

        } catch (\Exception $e) {
            Log::error('Failed to load jewelry settings: ' . $e->getMessage());

            // Fallback to default values
            $this->jewelryCosts = collect([
                'diamond' => 240,
                'metal' => 75,
                'rodium' => 140,
                'workingCharges' => 15,
                'diamondSetting' => 150,
                'certification' => 200,
                'shipmentInsurance' => 400,
            ]);

            $this->ringSizeWeights = collect([
                "3.0" => 7.0,
                "3.5" => 7.0,
                "4.0" => 7.0,
                "4.5" => 7.1,
                "5.0" => 7.1,
                "5.5" => 7.8,
                "6.0" => 7.8,
                "6.5" => 8.0,
                "7.0" => 8.0,
                "7.5" => 8.4,
                "8.0" => 8.4,
                "8.5" => 8.6,
                "9.0" => 8.6,
                "9.5" => 8.8,
                "10.0" => 8.8,
                "10.5" => 9.0,
                "11.0" => 9.0,
                "11.5" => 9.4,
                "12.0" => 9.4
            ]);

            $this->goldPurity = [
                "10K" => ["rose" => 41.70, "yellow" => 41.70, "white" => 41.70],
                "14K" => ["rose" => 58.30, "yellow" => 58.30, "white" => 58.30],
                "18K" => ["rose" => 75.00, "yellow" => 75.00, "white" => 75.00]
            ];

            $this->qualityPrices = [
                'good' => 24.00,
                'premium' => 650.00,
                'excellent' => 800.00
            ];

            $this->markupRate = self::MARKUP_RATE;
            $this->commissionRate = self::COMMISSION_RATE;
        }
    }

    /**
     * Convert a stored percentage (10 = 10%) into a decimal rate.
     * Values between 0 and 1 are treated as already-decimal (legacy 0.035).
     */
    private function percentToRate(?float $percent, float $fallback): float
    {
        if ($percent === null || $percent < 0) {
            return $fallback;
        }

        if ($percent > 0 && $percent < 1) {
            return $percent;
        }

        return $percent / 100;
    }

    /**
     * Calculate jewelry price based on specifications
     */
    public function calculatePrice(array $data): array
    {
        try {
            // Extract input data
            $ringSize = $data['ringSize'] ?? 0;
            $inputWeight = isset($data['weight']) ? (float) $data['weight'] : null;
            $metalType = $data['metalType'] ?? 'gold';
            $stoneType = $data['stoneType'] ?? 'diamond';
            $goldKarat = $data['goldKarat'] ?? '';
            $goldType = $data['goldType'] ?? '';
            $goldPlating = strtolower((string) ($data['goldPlating'] ?? 'none'));
            $totalCaratWeight = $data['totalCaratWeight'] ?? 0;
            $quality = $data['quality'] ?? 'good';

            if (! in_array($goldPlating, ['none', 'yellow', 'white', 'rose'], true)) {
                $goldPlating = 'none';
            }
            if ($metalType !== 'silver') {
                $goldPlating = 'none';
            }

            if ($metalType === 'platinum' && ! in_array($stoneType, ['diamond', 'none'], true)) {
                return [
                    'success' => false,
                    'error' => 'Platinum is only available with diamond or with no stone.',
                    'totalPrice' => 0,
                    'commission' => 0,
                ];
            }

            // Use explicit weight for non-ring products; ring-size mapping takes precedence when set.
            $ringSizeKey = $ringSize ? number_format((float) $ringSize, 1, '.', '') : '';
            $ringSizeWeight = (float) ($this->ringSizeWeights[$ringSizeKey] ?? 0);
            if ($ringSizeWeight > 0) {
                $effectiveWeight = $ringSizeWeight;
            } elseif ($inputWeight !== null && $inputWeight > 0) {
                $effectiveWeight = $inputWeight;
            } else {
                $effectiveWeight = 0;
            }

            // Initialize costs
            $metalCost = 0;
            $rodiumCost = 0;
            $workingChargesCost = 0;
            $settingCost = 0;
            $certificationCost = 0;
            $shipmentCost = 0;
            $qualityCost = 0;
            $goldWeight = 0;

            // Calculate stone/quality cost based on stone type.
            // Sapphire uses the same quality tiers / setting / cert / shipment as diamond.
            // "none" is a plain-metal piece: signet, band, chain or hoop, with no stone line.
            $qualityPrice = 0;
            if ($stoneType === 'none') {
                $qualityCost = 0;
                $settingCost = 0;
                $certificationCost = 0;
                $shipmentCost = (float) data_get(
                    $this->jewelryCosts,
                    'shipmentMetalOnly',
                    data_get($this->jewelryCosts, 'shipmentSilverMoissanite', 50),
                );
            } elseif ($stoneType === 'moissanite') {
                // Moissanite stone pricing
                $qualityPrice = $this->jewelryCosts['moissanite'] ?? 24.00;
                $qualityCost = $totalCaratWeight * $qualityPrice;
                $settingCost = $this->jewelryCosts['stoneSettingMoissanite'] ?? 20.00;
                $certificationCost = $this->jewelryCosts['certificationMoissanite'] ?? 0.00;
                $shipmentCost = $this->jewelryCosts['shipmentSilverMoissanite'] ?? 50.00;
            } else {
                // Diamond + sapphire pricing (shared quality ladder)
                $qualityPrice = $this->qualityPrices[$quality] ?? $this->qualityPrices['good'] ?? 500.00;
                $qualityCost = $totalCaratWeight * $qualityPrice;
                $settingCost = $this->jewelryCosts['diamondSetting'] ?? 150.00;
                $certificationCost = $this->jewelryCosts['certification'] ?? 200.00;
                $shipmentCost = $this->jewelryCosts['shipmentInsurance'] ?? 400.00;
            }

            // Calculate metal costs based on metal type
            if ($metalType === 'gold') {
                // Gold calculation
                $goldPurityPercentage = ($this->goldPurity[$goldKarat][$goldType] ?? 0) / 100;
                $goldWeight = $effectiveWeight * $goldPurityPercentage;
                $metalCost = ($this->jewelryCosts['metal'] ?? 108.00) * $goldWeight;
                $rodiumCost = $this->jewelryCosts['rodium'] ?? 150.00;
                $workingChargesCost = $effectiveWeight * ($this->jewelryCosts['workingCharges'] ?? 15.00);
            } elseif ($metalType === 'platinum') {
                // Platinum uses diamond-side costs; metal + working charges on full piece weight
                $platinumWeight = $effectiveWeight * self::PLATINUM_WEIGHT_FACTOR;
                $metalCost = $platinumWeight * ($this->jewelryCosts['metalPlatinum'] ?? 60.00);
                $workingChargesCost = $platinumWeight * (
                    $this->jewelryCosts['workingChargesPlatinum']
                    ?? $this->jewelryCosts['castingPlatinum']
                    ?? 40.00
                );
                $rodiumCost = $this->jewelryCosts['rodium'] ?? 150.00;
            } elseif ($metalType === 'silver') {
                // Silver calculation
                $metalCost = $effectiveWeight * ($this->jewelryCosts['metalSilver'] ?? 2.00);
                $workingChargesCost = $effectiveWeight * ($this->jewelryCosts['workingChargesSilver'] ?? 5.00);
                $rodiumCost = $this->jewelryCosts['rodiumSilver'] ?? 40.00;

                // Optional gold plating (yellow / white / rose) — added into working charges
                if ($goldPlating !== 'none') {
                    $platingRate = (float) ($this->jewelryCosts['goldPlating'] ?? 5.00);
                    $workingChargesCost += $effectiveWeight * $platingRate;
                }
            }

            // Calculate base subtotal (before markup)
            $baseSubtotal = (
                $qualityCost +
                $metalCost +
                $rodiumCost +
                $workingChargesCost +
                $settingCost
            );
            
            $markupRate = $this->markupRate ?? self::MARKUP_RATE;
            $commissionRate = $this->commissionRate ?? self::COMMISSION_RATE;

            // Platform fee is markup on piece cost only
            $markupAmount = $baseSubtotal * $markupRate;
            $baseTotalPrice = $baseSubtotal * (1 + $markupRate);

            // Designer commission is a % of piece cost only — not markup, cert, shipment, or royalties
            $commission = $baseSubtotal * $commissionRate;

            $totalPrice = $baseTotalPrice + $certificationCost + $shipmentCost + $commission;
            
            return [
                'success' => true,
                'goldWeight' => round($goldWeight, 2),
                'qualityCost' => round($qualityCost, 2),
                'metalCost' => round($metalCost, 2),
                'rodiumCost' => round($rodiumCost, 2),
                'workingChargesCost' => round($workingChargesCost, 2),
                'diamondSettingCost' => round($settingCost, 2),
                'certificationCost' => round($certificationCost, 2),
                'shipmentCost' => round($shipmentCost, 2),
                'baseSubtotal' => round($baseSubtotal, 2),
                'markupAmount' => round($markupAmount, 2),
                'baseTotalPrice' => round($baseTotalPrice, 2),
                'totalPrice' => round($totalPrice, 2),
                'commission' => round($commission, 2),
                'quality' => $quality,
                'qualityPrice' => $qualityPrice ?? 0
            ];

        } catch (\Exception $e) {
            Log::error('Jewelry calculation failed: ' . $e->getMessage(), ['data' => $data]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'totalPrice' => 0,
                'commission' => 0
            ];
        }
    }

    /**
     * Get quality options with prices
     */
    public function getQualityOptions(): array
    {
        $qualityLabels = [
            'good' => 'Good',
            'premium' => 'Premium',
            'excellent' => 'Excellent'
        ];


        $options = [];
        foreach ($this->qualityPrices as $key => $price) {
            $options[$key] = [
                'label' => $qualityLabels[$key] ?? ucfirst(str_replace('_', ' ', $key)),
                'price' => $price
            ];
        }
        return $options;
    }

    /**
     * Get all settings for frontend
     */
    public function getSettingsForFrontend(): array
    {
        return [
            'jewelryCosts' => $this->jewelryCosts,
            'ringSizeWeights' => $this->ringSizeWeights,
            'goldPurity' => $this->goldPurity,
            'qualityPrices' => $this->qualityPrices,
            'qualityOptions' => $this->getQualityOptions(),
            'markupRate' => $this->markupRate,
            'commissionRate' => $this->commissionRate,
        ];
    }
}
