<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Central feed table. Each row is one feed "post".
     *
     * - standalone: user creates post only for the feed (product_id null)
     * - product:    synced from a community product (product_id set); content_type / content_media
     *               mirror the artisan listing content fields
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();

            $table->string('source', 32)->default('standalone');
            $table->string('title')->nullable();
            $table->text('caption')->nullable();

            $table->string('content_type')->nullable();

            $table->boolean('is_published')->default(true);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->unique('product_id');
            $table->index(['is_published', 'is_active', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
