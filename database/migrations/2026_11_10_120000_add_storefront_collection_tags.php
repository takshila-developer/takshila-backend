<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Storefront filter vocabulary from the Nov 2026 SEO brief (section 2). Each storefront collection
// (/collections/gifts-for-wife, /collections/signet-rings, ...) lists products carrying one of these
// tags, so they're created as "Platform" tags to show up in the admin product tag picker.
// Idempotent: existing tags keep their name and assignments; only category/is_active are set.
return new class extends Migration
{
    /** @var list<string> */
    private const TAG_NAMES = [
        // Shop for
        'For Her', 'For Him', 'For Wife', 'For Mom', 'For Girlfriend', 'For Sister', 'For Daughter',
        'For Best Friend', 'For Husband', 'For Boyfriend', 'For the Couple', 'For Yourself',
        // Occasion (Halloween intentionally removed from the storefront filters)
        'Christmas', 'Hanukkah', 'Black Friday', 'Anniversary', 'Birthday', 'Thanksgiving', "New Year's Eve",
        // Category
        'Engagement Ring', 'Wedding Band', 'Bridal Set', "Men's",
        // Style
        'Signet', 'Stacking', 'Promise', 'Toi et Moi', 'Tennis', 'Charm', 'Hoops', 'Huggies', 'Studs', 'Drops',
        'Initial / Name', 'Solitaire', 'Halo', 'Eternity', 'Bypass', 'Lariat', 'Link', 'Lapel Pin / Brooch',
        // Stone
        'Lab-Grown Diamond', 'Natural Diamond', 'Ruby', 'Sapphire', 'Emerald', 'Garnet', 'Peridot', 'Citrine', 'Pearl',
        // Stone shape
        'Round', 'Oval', 'Pear', 'Marquise', 'Cushion', 'Emerald Cut',
        // Feature
        'Engravable', 'Birthstone', 'Gift Box',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();

            foreach (self::TAG_NAMES as $name) {
                $slug = Str::slug($name, '');
                $existing = DB::table('tags')->where('slug', $slug)->first(['id']);

                if ($existing !== null) {
                    DB::table('tags')->where('id', $existing->id)->update([
                        'category' => 'Platform',
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);

                    continue;
                }

                DB::table('tags')->insert([
                    'name' => $name,
                    'slug' => $slug,
                    'category' => 'Platform',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Tags may already be assigned to products; leave them in place.
    }
};
