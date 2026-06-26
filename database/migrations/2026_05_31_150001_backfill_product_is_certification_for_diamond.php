<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Product::query()
            ->orderBy('id')
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    $meta = is_string($product->meta_data)
                        ? (json_decode($product->meta_data, true) ?? [])
                        : (is_array($product->meta_data) ? $product->meta_data : []);

                    $requires = Product::isCertificationRequiredForStoneType($meta['stoneType'] ?? null);

                    $meta['is_certification'] = $requires ? 1 : 0;

                    $product->forceFill([
                        'is_certification' => $requires,
                        'meta_data' => json_encode($meta),
                    ])->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        Product::query()->update(['is_certification' => false]);

        Product::query()
            ->orderBy('id')
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    $meta = is_string($product->meta_data)
                        ? (json_decode($product->meta_data, true) ?? [])
                        : (is_array($product->meta_data) ? $product->meta_data : []);

                    unset($meta['is_certification']);

                    $product->forceFill([
                        'meta_data' => json_encode($meta),
                    ])->saveQuietly();
                }
            });
    }
};
