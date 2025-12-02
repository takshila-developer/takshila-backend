<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JewelryCalculationService
{
    private $jewelryCosts;
    private $ringSizeWeights;
    private $goldPurity;
    private $qualityPrices;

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

        }
    }

    /**
     * Calculate jewelry price based on specifications
     */
    public function calculatePrice(array $data): array
    {
        try {
            // Extract input data
            $ringSize = $data['ringSize'] ?? 0;
            $goldKarat = $data['goldKarat'] ?? '';
            $goldType = $data['goldType'] ?? '';
            $totalCaratWeight = $data['totalCaratWeight'] ?? 0;
            $quality = $data['quality'] ?? 'good';


            // Get weight of the ring based on the ring size
            $ringSizeWeight = $this->ringSizeWeights[$ringSize] ?? 0;

            // Get gold purity percentage
            $goldPurityPercentage = ($this->goldPurity[$goldKarat][$goldType] ?? 0) / 100;

            // Calculate gold weight
            $goldWeight = $ringSizeWeight * $goldPurityPercentage;

            // Calculate quality cost (NEW SYSTEM)
            $qualityPrice = $this->qualityPrices[$quality] ?? $this->qualityPrices['moissanites'];
            $qualityCost = $totalCaratWeight * $qualityPrice;

            // Calculate other costs
            $metalCost = $this->jewelryCosts['metal'] * $goldWeight;
            $rodiumCost = $this->jewelryCosts['rodium'];
            $workingChargesCost = $ringSizeWeight * $this->jewelryCosts['workingCharges'];
            $diamondSettingCost = $this->jewelryCosts['diamondSetting'];
            $certificationCost = $this->jewelryCosts['certification'];
            $shipmentCost = $this->jewelryCosts['shipmentInsurance'];

            // Calculate base subtotal (before markup)
            $baseSubtotal = (
                $qualityCost +
                $metalCost +
                $rodiumCost +
                $workingChargesCost +
                $diamondSettingCost
            );
            
            // Calculate markup (30%)
            $markupAmount = $baseSubtotal * 0.3;
            
            // Base total price without certification and shipment costs (with markup)
            $baseTotalPrice = $baseSubtotal * 1.3;

            // Add certification and shipment costs separately
            $totalPrice = $baseTotalPrice + $certificationCost + $shipmentCost;
            // Calculate commission (3.5%)
            $commission = $totalPrice * 0.035;
            return [
                'success' => true,
                'goldWeight' => round($goldWeight, 2),
                'qualityCost' => round($qualityCost, 2),
                'metalCost' => round($metalCost, 2),
                'rodiumCost' => round($rodiumCost, 2),
                'workingChargesCost' => round($workingChargesCost, 2),
                'diamondSettingCost' => round($diamondSettingCost, 2),
                'certificationCost' => round($certificationCost, 2),
                'shipmentCost' => round($shipmentCost, 2),
                'baseSubtotal' => round($baseSubtotal, 2),
                'markupAmount' => round($markupAmount, 2),
                'baseTotalPrice' => round($baseTotalPrice, 2),
                'totalPrice' => round($totalPrice, 2),
                'commission' => round($commission, 2),
                'quality' => $quality,
                'qualityPrice' => $qualityPrice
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
            'qualityOptions' => $this->getQualityOptions()
        ];
    }
}
