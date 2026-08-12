<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fabrication type is source-based:
     * - Design Studio (image generation / post-design) → co_fabricated
     * - Artisan/admin listings (including jewellery) → pre_fabricated
     */
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'fabrication_type')) {
            return;
        }

        // Default everything to pre-fabricated (listings / catalog).
        DB::table('products')->update([
            'fabrication_type' => Product::FABRICATION_PRE_FABRICATED,
        ]);

        // Design Studio products are those with a successful image_generation usage.
        if (Schema::hasTable('api_usages')) {
            $designStudioProductIds = DB::table('api_usages')
                ->where('kind', 'image_generation')
                ->where('success', true)
                ->whereNotNull('product_id')
                ->distinct()
                ->pluck('product_id')
                ->filter()
                ->values()
                ->all();

            if ($designStudioProductIds !== []) {
                DB::table('products')
                    ->whereIn('id', $designStudioProductIds)
                    ->update(['fabrication_type' => Product::FABRICATION_CO_FABRICATED]);
            }
        }

        // SPA artisan listings explicitly store listing_format=appendable → always pre-fabricated.
        DB::table('products')
            ->where('meta_data', 'like', '%"listing_format":"appendable"%')
            ->update(['fabrication_type' => Product::FABRICATION_PRE_FABRICATED]);
    }

    public function down(): void
    {
        // Irreversible data correction; no-op.
    }
};
