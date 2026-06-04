<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')->nullable()->after('id')->index();
            });
        }

        if (! Schema::hasTable('categories')) {
            return;
        }

        (new \Database\Seeders\CategorySeeder())->run();

        if (Schema::hasTable('product_types')) {
            $this->migrateFromProductTypes();
        } else {
            $this->backfillFromLegacyColumns();
        }

        if (Schema::hasColumn('products', 'product_type_id')) {
            Schema::table('products', function (Blueprint $table) {
                if ($this->foreignKeyExists('products', 'products_product_type_id_foreign')) {
                    $table->dropForeign(['product_type_id']);
                }
                $table->dropColumn('product_type_id');
            });
        }

        if (! $this->foreignKeyExists('products', 'products_category_id_foreign')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreign('category_id')
                    ->references('id')
                    ->on('categories')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('product_types')) {
            Schema::dropIfExists('product_types');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table) {
                if ($this->foreignKeyExists('products', 'products_category_id_foreign')) {
                    $table->dropForeign(['category_id']);
                }
                $table->dropColumn('category_id');
            });
        }
    }

    private function migrateFromProductTypes(): void
    {
        $jewelleryId = DB::table('categories')->where('slug', 'jewellery')->value('id');

        $typeRows = DB::table('product_types')->orderBy('id')->get();
        $typeIdToCategoryId = [];

        foreach ($typeRows as $type) {
            $existingId = DB::table('categories')->where('slug', $type->slug)->value('id');

            if ($existingId) {
                DB::table('categories')->where('id', $existingId)->update([
                    'name' => $type->name,
                    'parent_id' => $jewelleryId,
                    'sort_order' => $type->sort_order ?? 0,
                    'status' => (bool) ($type->is_active ?? true),
                    'image_prompt_template' => $type->image_prompt_template ?? null,
                    'updated_at' => now(),
                ]);
                $typeIdToCategoryId[$type->id] = (int) $existingId;
            } else {
                $newId = DB::table('categories')->insertGetId([
                    'slug' => $type->slug,
                    'name' => $type->name,
                    'parent_id' => $jewelleryId,
                    'sort_order' => $type->sort_order ?? 0,
                    'status' => (bool) ($type->is_active ?? true),
                    'image_prompt_template' => $type->image_prompt_template ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $typeIdToCategoryId[$type->id] = $newId;
            }
        }

        foreach ($typeIdToCategoryId as $typeId => $categoryId) {
            DB::table('products')
                ->where('product_type_id', $typeId)
                ->update(['category_id' => $categoryId]);
        }

        $defaultRingId = DB::table('categories')->where('slug', 'ring')->value('id');
        if ($defaultRingId) {
            DB::table('products')
                ->whereNull('category_id')
                ->update(['category_id' => $defaultRingId]);
        }
    }

    private function backfillFromLegacyColumns(): void
    {
        $textToSlug = [
            'ring' => 'ring',
            'rings' => 'ring',
            'earring' => 'earrings',
            'earrings' => 'earrings',
            'necklace' => 'necklace',
            'pendant' => 'pendant',
            'pendents' => 'pendant',
            'bracelet' => 'bracelet',
            'cufflinks' => 'cufflinks',
            'cufflink' => 'cufflinks',
            'anklet' => 'anklet',
            'anklets' => 'anklet',
            'brooch' => 'brooch',
            'brooches' => 'brooch',
            'brouches' => 'brooch',
            'charm' => 'charm',
            'charms' => 'charm',
            'small item' => 'small_item',
            'small_item' => 'small_item',
            'chain' => 'chain_belt_item',
            'belt' => 'chain_belt_item',
            'chain_belt_item' => 'chain_belt_item',
            'chain/belt items' => 'chain_belt_item',
        ];

        $slugToId = DB::table('categories')->pluck('id', 'slug')->all();
        $defaultRingId = $slugToId['ring'] ?? null;

        DB::table('products')
            ->select(['id', 'product_type', 'product_category'])
            ->orderBy('id')
            ->chunkById(200, function ($products) use ($textToSlug, $slugToId, $defaultRingId) {
                foreach ($products as $product) {
                    if ($product->product_category === 'custom' || filled($product->product_type)) {
                        continue;
                    }

                    $token = strtolower(trim((string) ($product->product_type ?: $product->product_category ?: 'ring')));
                    $slug = $textToSlug[$token] ?? 'ring';
                    $categoryId = $slugToId[$slug] ?? $defaultRingId;

                    if ($categoryId) {
                        DB::table('products')->where('id', $product->id)->update(['category_id' => $categoryId]);
                    }
                }
            });

        if ($defaultRingId) {
            DB::table('products')
                ->whereNull('category_id')
                ->where(function ($q) {
                    $q->where('product_category', 'jewellery')
                        ->orWhereNull('product_category');
                })
                ->update(['category_id' => $defaultRingId]);
        }
    }

    private function foreignKeyExists(string $table, string $foreignKey): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();

        $result = DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$database, $table, $foreignKey, 'FOREIGN KEY']
        );

        return $result !== null;
    }
};
