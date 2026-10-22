<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('category_slug', 64)->nullable();
            $table->string('product_type_slug', 64)->nullable();
            $table->string('title')->nullable();
            $table->text('brief_prompt')->nullable();
            $table->string('piece_type', 64)->nullable();
            $table->string('feeling', 64)->nullable();
            $table->unsignedBigInteger('selected_candidate_id')->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('design_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_session_id')->constrained('design_sessions')->cascadeOnDelete();
            $table->string('role', 16);
            $table->text('content');
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['design_session_id', 'id']);
        });

        Schema::create('design_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_session_id')->constrained('design_sessions')->cascadeOnDelete();
            $table->unsignedBigInteger('parent_candidate_id')->nullable();
            $table->string('kind', 32)->default('direction');
            $table->string('label', 64)->nullable();
            $table->string('direction_key', 64)->nullable();
            $table->text('prompt_used')->nullable();
            $table->string('image_url', 2048)->nullable();
            $table->string('storage_path', 512)->nullable();
            $table->string('status', 32)->default('active');
            $table->unsignedBigInteger('api_usage_id')->nullable();
            $table->json('generation_meta')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['design_session_id', 'status']);
            $table->index(['design_session_id', 'sort_order']);
        });

        Schema::table('design_sessions', function (Blueprint $table) {
            $table->foreign('selected_candidate_id')
                ->references('id')
                ->on('design_candidates')
                ->nullOnDelete();
        });

        Schema::table('design_candidates', function (Blueprint $table) {
            $table->foreign('parent_candidate_id')
                ->references('id')
                ->on('design_candidates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('design_sessions', function (Blueprint $table) {
            $table->dropForeign(['selected_candidate_id']);
        });

        Schema::dropIfExists('design_candidates');
        Schema::dropIfExists('design_messages');
        Schema::dropIfExists('design_sessions');
    }
};
