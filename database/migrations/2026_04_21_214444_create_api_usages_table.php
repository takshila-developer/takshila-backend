<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('api_usages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('ai_model_id')->nullable();
            $table->unsignedBigInteger('account_id')->nullable()->index('api_usages_account_id_foreign');
            $table->unsignedBigInteger('product_id')->nullable()->index('api_usages_product_id_foreign');
            $table->string('kind', 50)->default('unknown');
            $table->string('endpoint')->nullable();
            $table->string('provider_code', 50)->nullable();
            $table->string('model_name')->nullable();
            $table->boolean('success')->default(false);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->json('request_json')->nullable();
            $table->json('response_json')->nullable();
            $table->unsignedInteger('prompt_length')->default(0);
            $table->unsignedSmallInteger('images_count')->default(0);
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('total_tokens')->nullable();
            $table->decimal('cost_usd', 12, 6)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->timestamp('updated_at')->nullable();

            $table->index(['ai_model_id', 'created_at']);
            $table->index(['kind', 'created_at']);
            $table->index(['provider_code', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_usages');
    }
};
