<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes that support Phase 1 global search filters.
     * LIKE '%term%' still scans, but visibility filters + name/title lookups benefit.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_community_uploaded', 'is_active'], 'products_community_active_index');
            $table->index('name', 'products_name_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('name', 'users_name_index');
            $table->index('active', 'users_active_index');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->index('title', 'posts_title_index');
            $table->index(['source', 'is_published', 'is_active'], 'posts_source_feed_index');
        });

        Schema::table('blogs', function (Blueprint $table) {
            $table->index(['is_published', 'published_at'], 'blogs_published_at_index');
            $table->index('title', 'blogs_title_index');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_community_active_index');
            $table->dropIndex('products_name_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_name_index');
            $table->dropIndex('users_active_index');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_title_index');
            $table->dropIndex('posts_source_feed_index');
        });

        Schema::table('blogs', function (Blueprint $table) {
            $table->dropIndex('blogs_published_at_index');
            $table->dropIndex('blogs_title_index');
        });
    }
};
