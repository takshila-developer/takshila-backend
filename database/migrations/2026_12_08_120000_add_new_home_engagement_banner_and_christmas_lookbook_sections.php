<?php

use App\Models\CmsSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $sections = [
            CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER => [
                'heroImage' => 'https://api.builder.io/api/v1/image/assets/TEMP/1fe1e04cf7b1d23435af693d912016972d1c5174?width=600',
                'heroVideo' => '',
                'eyebrow' => 'Engagement rings',
                'heading' => 'Shop Engagement Rings',
                'designCtaLabel' => 'Design your own',
                'designCtaHref' => '/design-studio',
                'shopCtaLabel' => 'Shop the rings',
                'shopCtaHref' => '/shop/engagement-rings',
            ],
            CmsSection::SECTION_CHRISTMAS_LOOKBOOK => [
                'eyebrow' => 'THE CHRISTMAS LOOKBOOK',
                'heading' => 'Shop the Christmas Look',
                'instructions' => "Hover over or tap a dot to see the piece.\nEverything here is made to order in 14k gold.",
                'looks' => [
                    ['id' => 'wave-band', 'name' => 'Wave Band', 'price' => '$420', 'details' => '14k rose gold, no stone', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 59, 'y' => 60], 'side' => 'right', 'size' => 'hero'],
                    ['id' => 'love-knot-studs', 'name' => 'Love Knot Studs', 'price' => '$340', 'details' => '14k rose gold, no stone', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 42.3, 'y' => 46], 'side' => 'right', 'size' => 'short'],
                    ['id' => 'diamond-drop-lariat', 'name' => 'Diamond Drop Lariat', 'price' => '$1,180', 'details' => '14k rose gold, lab-grown diamond', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 42.3, 'y' => 20], 'side' => 'right', 'size' => 'tall'],
                    ['id' => 'twist-hoops', 'name' => 'Twist Hoops', 'price' => '$360', 'details' => '14k gold, rope twist', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 28.6, 'y' => 30], 'side' => 'left', 'size' => 'tall'],
                    ['id' => 'tennis-bracelet', 'name' => 'Tennis Bracelet', 'price' => '$1,450', 'details' => '14k gold, lab-grown diamonds', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 34.6, 'y' => 40], 'side' => 'left', 'size' => 'short'],
                ],
                'ctaLabel' => 'SHOP THE FULL GIFT EDIT',
                'ctaHref' => '#gifts',
                'deliveryNote' => 'Approve your design by Dec 8 for Christmas delivery (US).',
            ],
        ];

        foreach ($sections as $sectionKey => $data) {
            DB::table('cms_sections')->insertOrIgnore([
                'page' => CmsSection::PAGE_NEW_HOME,
                'section_key' => $sectionKey,
                'data' => json_encode($data, JSON_THROW_ON_ERROR),
                'is_active' => true,
                'starts_at' => null,
                'ends_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('cms_sections')
            ->where('page', CmsSection::PAGE_NEW_HOME)
            ->whereIn('section_key', [
                CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER,
                CmsSection::SECTION_CHRISTMAS_LOOKBOOK,
            ])
            ->delete();
    }
};
