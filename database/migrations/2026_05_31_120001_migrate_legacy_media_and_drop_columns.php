<?php

use App\Models\Media;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Product::query()->orderBy('id')->chunkById(100, function ($products) {
            foreach ($products as $product) {
                if (! Schema::hasColumn('products', 'images')) {
                    break;
                }

                $images = is_string($product->images)
                    ? (json_decode($product->images, true) ?? [])
                    : (is_array($product->images) ? $product->images : []);

                if ($images !== []) {
                    Media::importLegacyMap(Product::class, $product->id, Media::COLLECTION_PRODUCT, $images);
                }
            }
        });

        // Post content lives in the media table from artisan create/update only (no legacy post JSON).

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'media_input')) {
                $table->dropColumn('media_input');
            }
            if (Schema::hasColumn('products', 'images')) {
                $table->dropColumn('images');
            }
        });

        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                if (Schema::hasColumn('posts', 'content_media_input')) {
                    $table->dropColumn('content_media_input');
                }
                if (Schema::hasColumn('posts', 'content_media')) {
                    $table->dropColumn('content_media');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'images')) {
                $table->longText('images')->nullable()->after('meta_data');
            }
            if (! Schema::hasColumn('products', 'media_input')) {
                $table->string('media_input', 16)->nullable()->after('product_category');
            }
        });

        Schema::table('posts', function (Blueprint $table) {
            if (! Schema::hasColumn('posts', 'content_media')) {
                $table->json('content_media')->nullable()->after('content_type');
            }
            if (! Schema::hasColumn('posts', 'content_media_input')) {
                $table->string('content_media_input', 16)->nullable()->after('content_media');
            }
        });

        Product::query()->with('mediaItems')->orderBy('id')->chunkById(50, function ($products) {
            foreach ($products as $product) {
                $map = $product->getLegacyMediaMap(Media::COLLECTION_PRODUCT);
                $product->images = json_encode($map);
                $first = reset($map);
                $product->media_input = is_array($first) ? ($first['type'] ?? 'image') : 'image';
                $product->saveQuietly();
            }
        });

        Media::query()->delete();
    }
};
