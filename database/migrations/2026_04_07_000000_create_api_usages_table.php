<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_usages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();

            // what happened
            $table->string('kind', 50)->default('unknown'); // image_generation, text_generation, embeddings, etc
            $table->string('endpoint')->nullable(); // e.g. openai:/v1/images/generations
            $table->string('provider_code', 50)->nullable();
            $table->string('model_name')->nullable();

            // request/response + outcome
            $table->boolean('success')->default(false);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->json('request_json')->nullable();
            $table->json('response_json')->nullable();

            // usage + costing (when available)
            $table->unsignedInteger('prompt_length')->default(0);
            $table->unsignedSmallInteger('images_count')->default(0);
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('total_tokens')->nullable();
            $table->decimal('cost_usd', 12, 6)->nullable();

            $table->timestamps();

            $table->index(['created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['kind', 'created_at']);
            $table->index(['provider_code', 'created_at']);
            $table->index(['ai_model_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_usages');
    }
};

