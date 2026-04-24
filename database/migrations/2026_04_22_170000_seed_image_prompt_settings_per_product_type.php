<?php

use App\Models\Setting;
use Database\Seeders\ProductTypeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (ProductTypeSeeder::rows() as $row) {
            $slug = $row['slug'];
            $key = Setting::imagePromptKeyForSlug($slug);

            if (Setting::query()->where('key_name', $key)->exists()) {
                continue;
            }

            $value = null;
            if (Schema::hasColumn('product_types', 'image_prompt_template')) {
                $col = DB::table('product_types')->where('slug', $slug)->value('image_prompt_template');
                if (is_string($col) && trim($col) !== '') {
                    $value = $col;
                }
            }
            if ($value === null) {
                $value = ProductTypeSeeder::defaultPromptForSlug($slug);
            }

            Setting::set($key, $value, 'text', Setting::GROUP_IMAGE_GENERATION);
        }
    }

    public function down(): void
    {
        foreach (ProductTypeSeeder::rows() as $row) {
            Setting::forget(Setting::imagePromptKeyForSlug($row['slug']));
        }
    }
};
