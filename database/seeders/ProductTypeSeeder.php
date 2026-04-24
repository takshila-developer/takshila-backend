<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductTypeSeeder extends Seeder
{
    /**
     * Default image prompt per slug (placeholders: {metal}, {stone_type}, {stone_shape}, {quality},
     * {center_stone_carat}, {ring_design}, {design_details}, {product_type}, {product_type_slug}).
     */
    public static function defaultPromptForSlug(string $slug): string
    {
        $skeleton = static function (string $pieceNoun, string $emphasis): string {
            return "Create an image of {$pieceNoun} with physical attributes and design elements provided below:\n\n" .
                "Metal: {metal}\n" .
                "Stone Type: {stone_type}\n" .
                "Stone Shape: {stone_shape}\n" .
                "{quality}" .
                "Center Stone Carat: {center_stone_carat} carats\n\n" .
                "Design Details:\n\n" .
                "{ring_design}\n\n" .
                "Generate an image of {$pieceNoun} with these design and physical attributes. Keep the copyright free, " .
                "and generate the image with a soft and subtle background, using beige tones. {$emphasis}";
        };

        return match ($slug) {
            'ring' => $skeleton(
                'a ring',
                'Emphasize the ring in the center of the image, with a top-left perspective showcasing the center stone and some details of the band.'
            ),
            'earrings' => $skeleton(
                'a pair of earrings',
                'Show both earrings as a matching pair, symmetric layout, three-quarter view highlighting stones and settings.'
            ),
            'necklace' => $skeleton(
                'a necklace',
                'Show the necklace with a natural drape; focus on the chain and any focal stone or centerpiece.'
            ),
            'pendant' => $skeleton(
                'a pendant',
                'Center the pendant prominently; include a simple chain or bail so scale reads clearly.'
            ),
            'bracelet' => $skeleton(
                'a bracelet',
                'Show the bracelet in a soft curve as if worn, highlighting stones and metalwork along the band.'
            ),
            'cufflinks' => $skeleton(
                'a pair of cufflinks',
                'Present both cufflinks as a pair, front-facing or slight angle, emphasizing face design and metal finish.'
            ),
            'anklet' => $skeleton(
                'an anklet',
                'Display the anklet in a gentle oval shape; emphasize delicate chain links and any charms or stones.'
            ),
            'brooch' => $skeleton(
                'a brooch',
                'Show the brooch face-on with clear pin or clasp area implied; emphasize ornamental detail.'
            ),
            'charm' => $skeleton(
                'a jewelry charm',
                'Single charm centered, small scale, crisp detail on metal and any stones; suitable for a bracelet or necklace.'
            ),
            default => $skeleton(
                'a piece of fine jewelry',
                'Emphasize the jewelry in the center with balanced lighting and a clean, premium presentation.'
            ),
        };
    }

    /**
     * Canonical jewelry product types (slug is stable for API).
     */
    public static function rows(): array
    {
        return [
            ['slug' => 'ring', 'name' => 'Ring', 'parent_id' => null, 'sort_order' => 10],
            ['slug' => 'earrings', 'name' => 'Earrings', 'parent_id' => null, 'sort_order' => 20],
            ['slug' => 'necklace', 'name' => 'Necklace', 'parent_id' => null, 'sort_order' => 30],
            ['slug' => 'pendant', 'name' => 'Pendant', 'parent_id' => null, 'sort_order' => 40],
            ['slug' => 'bracelet', 'name' => 'Bracelet', 'parent_id' => null, 'sort_order' => 50],
            ['slug' => 'cufflinks', 'name' => 'Cufflinks', 'parent_id' => null, 'sort_order' => 60],
            ['slug' => 'anklet', 'name' => 'Anklet', 'parent_id' => null, 'sort_order' => 70],
            ['slug' => 'brooch', 'name' => 'Brooch', 'parent_id' => null, 'sort_order' => 80],
            ['slug' => 'charm', 'name' => 'Charm', 'parent_id' => null, 'sort_order' => 90],
            ['slug' => 'small_item', 'name' => 'Small item', 'parent_id' => null, 'sort_order' => 100],
            ['slug' => 'chain_belt_item', 'name' => 'Chain / belt item', 'parent_id' => null, 'sort_order' => 110],
        ];
    }

    public function run(): void
    {
        $now = now();
        foreach (self::rows() as $row) {
            DB::table('product_types')->updateOrInsert(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'parent_id' => $row['parent_id'],
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
