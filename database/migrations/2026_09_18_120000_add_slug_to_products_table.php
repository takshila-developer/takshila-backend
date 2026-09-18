<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
        });

        // Backfill: the URL is always built as /product/{id}-{slug}, so the slug itself
        // must not also embed the id (dedupe with an incrementing suffix instead).
        $usedSlugs = [];
        DB::table('products')->orderBy('id')->select('id', 'name')->chunk(200, function ($products) use (&$usedSlugs) {
            foreach ($products as $product) {
                $base = Str::slug($product->name ?: 'product') ?: 'product';
                $slug = $base;
                $suffix = 2;
                while (isset($usedSlugs[$slug])) {
                    $slug = $base.'-'.$suffix;
                    $suffix++;
                }
                $usedSlugs[$slug] = true;

                DB::table('products')->where('id', $product->id)->update(['slug' => $slug]);
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
