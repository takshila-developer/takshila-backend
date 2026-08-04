<?php

use App\Models\OrderStage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        OrderStage::query()
            ->whereIn('stage', ['product_approved', 'product_approval', 'cad_approved'])
            ->where('label', 'Product Approved')
            ->update([
                'label' => 'Product Approval',
            ]);
    }

    public function down(): void
    {
        OrderStage::query()
            ->whereIn('stage', ['product_approved', 'product_approval', 'cad_approved'])
            ->where('label', 'Product Approval')
            ->update([
                'label' => 'Product Approved',
            ]);
    }
};
