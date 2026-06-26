<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->morphs('mediable');
            $table->string('collection', 32)->default('default');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('type', 16);
            $table->text('path');
            $table->timestamps();

            $table->index(['mediable_type', 'mediable_id', 'collection', 'sort_order'], 'media_mediable_collection_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
