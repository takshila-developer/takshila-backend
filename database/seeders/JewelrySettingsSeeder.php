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
            ['category' => 'cost', 'name' => 'diamond', 'sub_name' => null, 'value' => 240, 'unit' => 'per_carat'],
            ['category' => 'cost', 'name' => 'metal', 'sub_name' => null, 'value' => 75, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'rodium', 'sub_name' => null, 'value' => 150, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'workingCharges', 'sub_name' => null, 'value' => 15, 'unit' => 'per_gram'],
            ['category' => 'cost', 'name' => 'diamondSetting', 'sub_name' => null, 'value' => 150, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'certification', 'sub_name' => null, 'value' => 200, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'shipmentInsurance', 'sub_name' => null, 'value' => 400, 'unit' => 'fixed'],
            ['category' => 'cost', 'name' => 'goldWeight', 'sub_name' => null, 'value' => 74, 'unit' => 'per_gram'],

            // Ring Size Weights
            ['category' => 'ring_size', 'name' => '3.0', 'sub_name' => null, 'value' => 7.0, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '3.5', 'sub_name' => null, 'value' => 7.0, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '4.0', 'sub_name' => null, 'value' => 7.0, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '4.5', 'sub_name' => null, 'value' => 7.1, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '5.0', 'sub_name' => null, 'value' => 7.1, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '5.5', 'sub_name' => null, 'value' => 7.8, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '6.0', 'sub_name' => null, 'value' => 7.8, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '6.5', 'sub_name' => null, 'value' => 8.0, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '7.0', 'sub_name' => null, 'value' => 8.0, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '7.5', 'sub_name' => null, 'value' => 8.4, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '8.0', 'sub_name' => null, 'value' => 8.4, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '8.5', 'sub_name' => null, 'value' => 8.6, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '9.0', 'sub_name' => null, 'value' => 8.6, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '9.5', 'sub_name' => null, 'value' => 8.8, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '10.0', 'sub_name' => null, 'value' => 8.8, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '10.5', 'sub_name' => null, 'value' => 9.0, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '11.0', 'sub_name' => null, 'value' => 9.0, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '11.5', 'sub_name' => null, 'value' => 9.4, 'unit' => 'gram'],
            ['category' => 'ring_size', 'name' => '12.0', 'sub_name' => null, 'value' => 9.4, 'unit' => 'gram'],

            // Gold Purity Percentages
            ['category' => 'purity', 'name' => '10K', 'sub_name' => 'rose', 'value' => 41.7, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '10K', 'sub_name' => 'yellow', 'value' => 41.7, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '10K', 'sub_name' => 'white', 'value' => 41.7, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '14K', 'sub_name' => 'rose', 'value' => 58.3, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '14K', 'sub_name' => 'yellow', 'value' => 58.3, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '14K', 'sub_name' => 'white', 'value' => 58.3, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '18K', 'sub_name' => 'rose', 'value' => 75.0, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '18K', 'sub_name' => 'yellow', 'value' => 75.0, 'unit' => 'percentage'],
            ['category' => 'purity', 'name' => '18K', 'sub_name' => 'white', 'value' => 75.0, 'unit' => 'percentage'],
            //Commission
            ['category' => 'commission', 'name' => 'commission', 'sub_name' => null, 'value' => 0.035, 'unit' => 'percentage'],

            ['category' => 'quality', 'name' => 'good', 'sub_name' => '', 'value' => 500.00, 'unit' => 'fixed'],
            ['category' => 'quality', 'name' => 'premium', 'sub_name' => '', 'value' => 650.00, 'unit' => 'fixed'],
            ['category' => 'quality', 'name' => 'excellent', 'sub_name' => '', 'value' => 800.00, 'unit' => 'fixed'],

        ];

        DB::table('jewelry_settings')->insert($data);
    }
}
