<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Product category (root) + sub-types (children). Slugs are globally unique.
     */
    public static function tree(): array
    {
        return [
            [
                'slug' => 'furniture',
                'name' => 'Furniture',
                'sort_order' => 10,
                'children' => [
                    ['slug' => 'chair', 'name' => 'Chair', 'sort_order' => 10],
                    ['slug' => 'table', 'name' => 'Table', 'sort_order' => 20],
                    ['slug' => 'shelf', 'name' => 'Shelf', 'sort_order' => 30],
                ],
            ],
            [
                'slug' => 'textiles',
                'name' => 'Textiles',
                'sort_order' => 20,
                'children' => [
                    ['slug' => 'shawl', 'name' => 'Shawl', 'sort_order' => 10],
                    ['slug' => 'rug', 'name' => 'Rug', 'sort_order' => 20],
                    ['slug' => 'wall_hanging', 'name' => 'Wall Hanging', 'sort_order' => 30],
                ],
            ],
            [
                'slug' => 'jewellery',
                'name' => 'Jewellery',
                'sort_order' => 30,
                'children' => [
                    ['slug' => 'ring', 'name' => 'Ring', 'sort_order' => 10],
                    ['slug' => 'earrings', 'name' => 'Earrings', 'sort_order' => 20],
                    ['slug' => 'necklace', 'name' => 'Necklace', 'sort_order' => 30],
                    ['slug' => 'pendant', 'name' => 'Pendant', 'sort_order' => 40],
                    ['slug' => 'bracelet', 'name' => 'Bracelet', 'sort_order' => 50],
                    ['slug' => 'cufflinks', 'name' => 'Cufflinks', 'sort_order' => 60],
                    ['slug' => 'anklet', 'name' => 'Anklet', 'sort_order' => 70],
                    ['slug' => 'brooch', 'name' => 'Brooch', 'sort_order' => 80],
                    ['slug' => 'charm', 'name' => 'Charm', 'sort_order' => 90],
                ],
            ],
            [
                'slug' => 'handicraft',
                'name' => 'Handicraft',
                'sort_order' => 40,
                'children' => [
                    ['slug' => 'basket', 'name' => 'Basket', 'sort_order' => 10],
                    ['slug' => 'pottery', 'name' => 'Pottery', 'sort_order' => 20],
                    ['slug' => 'wood_carving', 'name' => 'Wood Carving', 'sort_order' => 30],
                ],
            ],
            [
                'slug' => 'home_decor',
                'name' => 'Home Decor',
                'sort_order' => 50,
                'children' => [
                    ['slug' => 'vase', 'name' => 'Vase', 'sort_order' => 10],
                    ['slug' => 'lamp', 'name' => 'Lamp', 'sort_order' => 20],
                    ['slug' => 'mirror', 'name' => 'Mirror', 'sort_order' => 30],
                ],
            ],
            [
                'slug' => 'apparel',
                'name' => 'Apparel',
                'sort_order' => 60,
                'children' => [
                    ['slug' => 'shirt', 'name' => 'Shirt', 'sort_order' => 10],
                    ['slug' => 'dress', 'name' => 'Dress', 'sort_order' => 20],
                    ['slug' => 'scarf', 'name' => 'Scarf', 'sort_order' => 30],
                ],
            ],
            [
                'slug' => 'accessories',
                'name' => 'Accessories',
                'sort_order' => 70,
                'children' => [
                    ['slug' => 'bag', 'name' => 'Bag', 'sort_order' => 10],
                    ['slug' => 'belt', 'name' => 'Belt', 'sort_order' => 20],
                    ['slug' => 'hat', 'name' => 'Hat', 'sort_order' => 30],
                ],
            ],
            [
                'slug' => 'ceramics',
                'name' => 'Ceramics',
                'sort_order' => 80,
                'children' => [
                    ['slug' => 'bowl', 'name' => 'Bowl', 'sort_order' => 10],
                    ['slug' => 'plate', 'name' => 'Plate', 'sort_order' => 20],
                    ['slug' => 'mug', 'name' => 'Mug', 'sort_order' => 30],
                ],
            ],
            [
                'slug' => 'art',
                'name' => 'Art',
                'sort_order' => 90,
                'children' => [
                    ['slug' => 'painting', 'name' => 'Painting', 'sort_order' => 10],
                    ['slug' => 'print', 'name' => 'Print', 'sort_order' => 20],
                    ['slug' => 'sculpture', 'name' => 'Sculpture', 'sort_order' => 30],
                ],
            ],
        ];
    }

    public function run(): void
    {
        $now = now();

        foreach (self::tree() as $root) {
            $children = $root['children'] ?? [];
            unset($root['children']);

            DB::table('categories')->updateOrInsert(
                ['slug' => $root['slug']],
                [
                    'name' => $root['name'],
                    'parent_id' => null,
                    'sort_order' => $root['sort_order'] ?? 0,
                    'status' => true,
                    'image_prompt_template' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $parentId = (int) DB::table('categories')->where('slug', $root['slug'])->value('id');

            foreach ($children as $child) {
                $prompt = $root['slug'] === 'jewellery'
                    ? ProductTypeSeeder::defaultPromptForSlug($child['slug'])
                    : null;

                DB::table('categories')->updateOrInsert(
                    ['slug' => $child['slug']],
                    [
                        'name' => $child['name'],
                        'parent_id' => $parentId,
                        'sort_order' => $child['sort_order'] ?? 0,
                        'status' => true,
                        'image_prompt_template' => $prompt,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }
}
