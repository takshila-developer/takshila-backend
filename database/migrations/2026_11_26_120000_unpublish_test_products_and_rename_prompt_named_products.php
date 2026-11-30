<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

// SEO clean-up (TAK-220, TAK-183): unpublish test listings, and give two products that were named after their
// AI prompt a real name. The slug follows the name, and the storefront 308s the old product URL to the new one.
// Rows are matched on id and current name, so environments where these ids are other products are left alone.
return new class extends Migration
{
    /** @var array<int, string> id => name */
    private const TEST_PRODUCTS = [
        60 => 'Jameson Wallace',
        71 => 'test1',
        74 => 'My Design',
        76 => 'Carly Jefferson',
        102 => 'test name',
        114 => 'caty',
        3084 => 'photorealistic luxury ring',
    ];

    /** @var array<int, array{0: string, 1: string}> id => [prompt name, new name] */
    private const RENAMES = [
        3716 => ['Create a photorealistic modern men…', "Two-Tone Diagonal Men's Ring"],
        3747 => ['Create a photorealistic pair of elegant', 'Mother-of-Pearl Fan Drop Earrings'],
    ];

    public function up(): void
    {
        foreach (self::TEST_PRODUCTS as $id => $name) {
            $this->updateProduct($id, $name, ['is_active' => false]);
        }

        foreach (self::RENAMES as $id => [$promptName, $name]) {
            $this->updateProduct($id, $promptName, ['name' => $name]);
        }
    }

    public function down(): void
    {
        foreach (self::TEST_PRODUCTS as $id => $name) {
            $this->updateProduct($id, $name, ['is_active' => true]);
        }

        foreach (self::RENAMES as $id => [$promptName, $name]) {
            $this->updateProduct($id, $name, ['name' => $promptName]);
        }
    }

    /**
     * Saves through the model, like the admin panel, so its hooks run (a new name regenerates the slug).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function updateProduct(int $id, string $currentName, array $attributes): void
    {
        Product::query()
            ->whereKey($id)
            ->where('name', $currentName)
            ->first()
            ?->fill($attributes)
            ->save();
    }
};
