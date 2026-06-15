<?php

use App\Models\Post;
use App\Models\Product;
use App\Support\EngageableType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('media')
            ->where('mediable_type', Product::class)
            ->update(['mediable_type' => EngageableType::PRODUCT]);

        DB::table('media')
            ->where('mediable_type', Post::class)
            ->update(['mediable_type' => EngageableType::POST]);
    }

    public function down(): void
    {
        DB::table('media')
            ->where('mediable_type', EngageableType::PRODUCT)
            ->update(['mediable_type' => Product::class]);

        DB::table('media')
            ->where('mediable_type', EngageableType::POST)
            ->update(['mediable_type' => Post::class]);
    }
};
