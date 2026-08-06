<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('fabrication_type', 32)
                ->default(Product::FABRICATION_PRE_FABRICATED)
                ->after('category_id')
                ->index();
        });

        $jewelleryRootId = Category::jewelleryRootId();
        if ($jewelleryRootId) {
            $jewelleryCategoryIds = Category::expandIdsWithDescendants([$jewelleryRootId]);

            if ($jewelleryCategoryIds !== []) {
                DB::table('products')
                    ->whereIn('category_id', $jewelleryCategoryIds)
                    ->update(['fabrication_type' => Product::FABRICATION_CO_FABRICATED]);
            }
        }

        DB::table('products')
            ->where(function ($query) {
                $query->whereNull('fabrication_type')
                    ->orWhere('fabrication_type', '');
            })
            ->update(['fabrication_type' => Product::FABRICATION_PRE_FABRICATED]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['fabrication_type']);
            $table->dropColumn('fabrication_type');
        });
    }
};
