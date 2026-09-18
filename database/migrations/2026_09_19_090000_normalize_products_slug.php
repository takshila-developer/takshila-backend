<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Fixes slugs backfilled by 2026_09_18_120000: they embedded "-{id}", which combined with
// the /product/{id}-{slug} URL builder produced a doubled id (e.g. 458-olive-leaf-ring-458).
return new class extends Migration
{
    public function up(): void
    {
        // Drop first: two products can legitimately share a slug base (e.g. both blank/"Product"),
        // and leaving the constraint active mid-pass can collide with a not-yet-processed row's old value.
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });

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
        // Irreversible: prior slug values are not recoverable.
    }
};

