<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $promptTemplate = "Create an image of a ring with physical attributes and design elements provided below:\n\n" .
            "Metal: {metal}\n" .
            "Stone Type: {stone_type}\n" .
            "Stone Shape: {stone_shape}\n" .
            "{quality}" .
            "Center Stone Carat: {center_stone_carat} carats\n\n" .
            "Design Details:\n\n" .
            "{ring_design}\n\n" .
            "Generate an image of a ring with these design and physical attributes. Keep the copyright free, " .
            "and generate the image with a soft and subtle background, using beige tones. Emphasize the ring in the center of the image, " .
            "with a top-left perspective showcasing the center stone and some details of the band.";

        Setting::set(
            Setting::KEY_IMAGE_PROMPT_TEMPLATE,
            $promptTemplate,
            'text',
            Setting::GROUP_IMAGE_GENERATION
        );

        foreach (CategorySeeder::tree() as $root) {
            if (($root['slug'] ?? '') !== 'jewellery') {
                continue;
            }
            foreach ($root['children'] ?? [] as $row) {
                $slug = $row['slug'];
                $key = Setting::imagePromptKeyForSlug($slug);
                if (Setting::query()->where('key_name', $key)->exists()) {
                    continue;
                }
                Setting::set(
                    $key,
                    ProductTypeSeeder::defaultPromptForSlug($slug),
                    'text',
                    Setting::GROUP_IMAGE_GENERATION
                );
            }
        }

        $this->command->info('Image generation prompt templates seeded (global + per product type in settings).');
    }
}
