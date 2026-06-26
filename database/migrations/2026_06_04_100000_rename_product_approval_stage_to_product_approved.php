<?php

use App\Models\OrderStage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        OrderStage::query()
            ->whereIn('stage', ['product_approval', 'cad_approved'])
            ->update([
                'stage' => 'product_approved',
                'label' => 'Product Approved',
            ]);
    }

    public function down(): void
    {
        OrderStage::query()
            ->where('stage', 'product_approved')
            ->update([
                'stage' => 'product_approval',
                'label' => 'Product Approved',
            ]);
    }
};
