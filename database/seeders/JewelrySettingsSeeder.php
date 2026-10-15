<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class JewelrySettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $data = [

            // Jewelry Cost Constants
            ['category' => 'cost', 'name' => 'diamond', 'sub_name' => null, 'value' => 240.00, 'unit' => 'per_carat'],
            ['category' => 'cost', 'name' => 'metal', 'sub_name' => null, 'value' => 132.99, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'rodium', 'sub_name' => null, 'value' => 159.00, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'workingCharges', 'sub_name' => null, 'value' => 29.99, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'diamondSetting', 'sub_name' => null, 'value' => 149.00, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'certification', 'sub_name' => null, 'value' => 0.00, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'shipmentInsurance', 'sub_name' => null, 'value' => 129.00, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'goldWeight', 'sub_name' => null, 'value' => 74.00, 'unit' => 'per_gram'],

            // Platinum Cost Constants (diamond only)
            ['category' => 'cost', 'name' => 'metalPlatinum', 'sub_name' => null, 'value' => 60.00, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'workingChargesPlatinum', 'sub_name' => null, 'value' => 40.00, 'unit' => 'per_gram'],

            // Silver and Moissanite Cost Constants
            ['category' => 'cost', 'name' => 'moissanite', 'sub_name' => null, 'value' => 24.00, 'unit' => 'per_carat'],
            ['category' => 'cost', 'name' => 'metalSilver', 'sub_name' => null, 'value' => 9.00, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'workingChargesSilver', 'sub_name' => null, 'value' => 5.00, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'goldPlating', 'sub_name' => null, 'value' => 5.00, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'rodiumSilver', 'sub_name' => null, 'value' => 40.00, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'stoneSettingMoissanite', 'sub_name' => null, 'value' => 20.00, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'shipmentSilverMoissanite', 'sub_name' => null, 'value' => 50.00, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'certificationMoissanite', 'sub_name' => null, 'value' => 0.00, 'unit' => 'fixed'],

            // Ring Size Weights
            ['category' => 'ring_size', 'name' => '3.0', 'sub_name' => null, 'value' => 7.00, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '3.5', 'sub_name' => null, 'value' => 7.00, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '4.0', 'sub_name' => null, 'value' => 7.00, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '4.5', 'sub_name' => null, 'value' => 7.10, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '5.0', 'sub_name' => null, 'value' => 7.10, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '5.5', 'sub_name' => null, 'value' => 7.80, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '6.0', 'sub_name' => null, 'value' => 7.80, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '6.5', 'sub_name' => null, 'value' => 8.00, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '7.0', 'sub_name' => null, 'value' => 8.00, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '7.5', 'sub_name' => null, 'value' => 8.40, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '8.0', 'sub_name' => null, 'value' => 8.40, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '8.5', 'sub_name' => null, 'value' => 8.60, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '9.0', 'sub_name' => null, 'value' => 8.60, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '9.5', 'sub_name' => null, 'value' => 8.80, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '10.0', 'sub_name' => null, 'value' => 8.80, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '10.5', 'sub_name' => null, 'value' => 9.00, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '11.0', 'sub_name' => null, 'value' => 9.00, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '11.5', 'sub_name' => null, 'value' => 9.40, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '12.0', 'sub_name' => null, 'value' => 9.40, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '12.5', 'sub_name' => null, 'value' => 9.60, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '13.0', 'sub_name' => null, 'value' => 9.60, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '13.5', 'sub_name' => null, 'value' => 9.80, 'unit' => null],

            // Gold Purity Percentages
            ['category' => 'purity', 'name' => '10K', 'sub_name' => 'rose', 'value' => 41.70, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '10K', 'sub_name' => 'yellow', 'value' => 41.70, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '10K', 'sub_name' => 'white', 'value' => 41.70, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '14K', 'sub_name' => 'rose', 'value' => 58.30, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '14K', 'sub_name' => 'yellow', 'value' => 58.30, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '14K', 'sub_name' => 'white', 'value' => 58.30, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '18K', 'sub_name' => 'rose', 'value' => 75.00, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '18K', 'sub_name' => 'yellow', 'value' => 75.00, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '18K', 'sub_name' => 'white', 'value' => 75.00, 'unit' => 'percentage'],

            // Pricing rates (enter as percentages, e.g. 10 = 10%)
            ['category' => 'pricing', 'name' => 'markup', 'sub_name' => null, 'value' => 10.00, 'unit' => 'percentage'],
            ['category' => 'pricing', 'name' => 'commission', 'sub_name' => null, 'value' => 3.50, 'unit' => 'percentage'],

            // Quality
            ['category' => 'quality', 'name' => 'good', 'sub_name' => null, 'value' => 399.00, 'unit' => 'fixed'],
            ['category' => 'quality', 'name' => 'premium', 'sub_name' => null, 'value' => 499.00, 'unit' => 'fixed'],
            ['category' => 'quality', 'name' => 'excellent', 'sub_name' => null, 'value' => 649.00, 'unit' => 'fixed'],

        ];

        DB::table('jewelry_settings')->insert($data);
    }
}
