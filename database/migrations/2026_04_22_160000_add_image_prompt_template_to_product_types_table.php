<?php

use Database\Seeders\ProductTypeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->longText('image_prompt_template')->nullable()->after('is_active');
        });

        foreach (ProductTypeSeeder::rows() as $row) {
            $slug = $row['slug'];
            DB::table('product_types')->where('slug', $slug)->update([
                'image_prompt_template' => ProductTypeSeeder::defaultPromptForSlug($slug),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->dropColumn('image_prompt_template');
        });
    }
};
