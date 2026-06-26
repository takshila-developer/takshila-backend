<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $slugToId = DB::table('categories')->pluck('id', 'slug')->all();
        $defaultRingId = $slugToId['ring'] ?? null;

        $textToSlug = [
            'ring' => 'ring',
            'rings' => 'ring',
            'earring' => 'earrings',
            'earrings' => 'earrings',
            'necklace' => 'necklace',
            'pendant' => 'pendant',
            'bracelet' => 'bracelet',
            'jewellery' => 'ring',
        ];

        if (Schema::hasColumn('products', 'product_type')) {
            $customRootIds = DB::table('categories')
                ->whereNull('parent_id')
                ->where('slug', '!=', 'jewellery')
                ->pluck('id')
                ->all();

            $customLeaves = DB::table('categories')
                ->whereIn('parent_id', $customRootIds)
                ->get(['id', 'name', 'slug']);

            DB::table('products')
                ->whereNull('category_id')
                ->orderBy('id')
                ->chunkById(200, function ($products) use ($textToSlug, $slugToId, $defaultRingId, $customLeaves) {
                    foreach ($products as $product) {
                        $root = strtolower(trim((string) ($product->product_category ?? '')));

                        if ($root !== '' && $root !== 'jewellery') {
                            $typeName = strtolower(trim((string) ($product->product_type ?? '')));
                            $match = $customLeaves->first(function ($leaf) use ($typeName) {
                                return $typeName !== ''
                                    && (strtolower($leaf->name) === $typeName
                                        || strtolower($leaf->slug) === str_replace(' ', '_', $typeName));
                            });
                            if ($match) {
                                DB::table('products')->where('id', $product->id)->update(['category_id' => $match->id]);

                                continue;
                            }
                        }

                        $token = strtolower(trim((string) ($product->product_type ?: $product->product_category ?: 'ring')));
                        $slug = $textToSlug[$token] ?? 'ring';
                        $categoryId = $slugToId[$slug] ?? $defaultRingId;

                        if ($categoryId) {
                            DB::table('products')->where('id', $product->id)->update(['category_id' => $categoryId]);
                        }
                    }
                });
        }

        if ($defaultRingId) {
            DB::table('products')->whereNull('category_id')->update(['category_id' => $defaultRingId]);
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'product_type')) {
                $table->dropColumn('product_type');
            }
            if (Schema::hasColumn('products', 'product_category')) {
                $table->dropColumn('product_category');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'product_type')) {
                $table->string('product_type')->nullable()->after('category_id');
            }
            if (! Schema::hasColumn('products', 'product_category')) {
                $table->string('product_category')->nullable()->after('product_type');
            }
        });

        Product::query()->with('category.parent')->orderBy('id')->chunkById(100, function ($products) {
            foreach ($products as $product) {
                DB::table('products')->where('id', $product->id)->update([
                    'product_category' => $product->resolvedRootCategorySlug(),
                    'product_type' => $product->resolvedProductTypeLabel(),
                ]);
            }
        });
    }
};
