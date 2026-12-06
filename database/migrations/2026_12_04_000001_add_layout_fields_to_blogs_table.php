<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->json('left_cta_section')->nullable();
            $table->json('sources')->nullable();
            $table->text('citation_text')->nullable();
            $table->text('author_about')->nullable();
            $table->string('author_image')->nullable();
            $table->json('right_cta_section')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn([
                'left_cta_section',
                'sources',
                'citation_text',
                'author_about',
                'author_image',
                'right_cta_section',
            ]);
        });
    }
};
