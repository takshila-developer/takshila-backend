<?php

use Database\Seeders\ProductTypeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('products', 'product_type_id')) {
            return;
        }

        (new ProductTypeSeeder)->run();

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('product_type_id')->nullable()->after('id')->index();
        });

        $ringId = DB::table('product_types')->where('slug', 'ring')->value('id');
        DB::table('products')->update(['product_type_id' => $ringId]);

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

        foreach ($textToSlug as $text => $slug) {
            $typeId = DB::table('product_types')->where('slug', $slug)->value('id');
            if (!$typeId) {
                continue;
            }
            $normalized = strtolower(trim($text));
            DB::table('products')
                ->where(function ($q) use ($normalized) {
                    $q->whereRaw('LOWER(TRIM(product_type)) = ?', [$normalized])
                        ->orWhereRaw('LOWER(TRIM(product_category)) = ?', [$normalized]);
                })
                ->update(['product_type_id' => $typeId]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('product_type_id')
                ->references('id')
                ->on('product_types')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('products', 'product_type_id')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['product_type_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('product_type_id');
        });
    }
};
