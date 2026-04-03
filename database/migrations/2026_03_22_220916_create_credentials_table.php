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
        Schema::create('credentials', function (Blueprint $table) {
            $table->id();

            // Human-friendly name for the credential/account
            $table->string('name')->nullable();

            // Type of credential: ai_model, merchant, payment_gateway, etc.
            $table->string('type')->nullable();

            // Service / provider name: openai, stripe, etc.
            $table->string('service')->nullable();

            // JSON column to store all keys / dynamic data
            // Example for AI model:
            // {"model_name":"gpt-4.1","config":{"temperature":0.7,"max_tokens":1000},"pk":"xxx","sk":"yyy"}
            $table->json('value')->nullable();

            // Active/inactive
            $table->boolean('status')->default(true);

            // Default credential for this type/service
            $table->boolean('is_default')->default(false);

            // Track last usage
            $table->timestamp('last_used_at')->nullable();

            // Optional hash/index for keys
            $table->string('key_hash')->unique()->nullable();

            $table->timestamps();

            // Indexes for faster lookups
            $table->index(['type', 'service']);
            $table->index('is_default');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credentials');
    }
};
