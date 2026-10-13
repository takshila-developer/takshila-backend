<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Tag;

class TagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tags = [

            // Ring Types
            ['name' => 'Engagement Ring', 'category' => 'ring_type'],
            ['name' => 'Wedding Ring', 'category' => 'ring_type'],
            ['name' => 'Promise Ring', 'category' => 'ring_type'],
            ['name' => 'Solitaire Ring', 'category' => 'ring_type'],

            // Styles
            ['name' => 'Minimal', 'category' => 'style'],
            ['name' => 'Vintage', 'category' => 'style'],
            ['name' => 'Luxury', 'category' => 'style'],
            ['name' => 'Modern', 'category' => 'style'],

            // Metal
            ['name' => 'Gold', 'category' => 'metal'],
            ['name' => 'White Gold', 'category' => 'metal'],
            ['name' => 'Rose Gold', 'category' => 'metal'],
            ['name' => 'Platinum', 'category' => 'metal'],

            // Stone
            ['name' => 'Diamond', 'category' => 'stone'],
            ['name' => 'Moissanite', 'category' => 'stone'],
            ['name' => 'Ruby', 'category' => 'stone'],
            ['name' => 'Emerald', 'category' => 'stone'],

            // Shape
            ['name' => 'Round Cut', 'category' => 'shape'],
            ['name' => 'Oval Cut', 'category' => 'shape'],
            ['name' => 'Princess Cut', 'category' => 'shape'],
            ['name' => 'Cushion Cut', 'category' => 'shape'],
        ];

        foreach ($tags as $tag) {
            Tag::updateOrCreate(
                ['slug' => Str::slug($tag['name'], '')],
                [
                    'name' => $tag['name'],
                    'category' => $tag['category'],
                    'is_active' => true,
                ]
            );
        }
    }
}
