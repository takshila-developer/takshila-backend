<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_topics', function (Blueprint $table) {
            $table->text('description')->nullable()->after('cover_image');
            $table->boolean('coming_soon')->default(false)->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('blog_topics', function (Blueprint $table) {
            $table->dropColumn(['description', 'coming_soon']);
        });
    }
};
