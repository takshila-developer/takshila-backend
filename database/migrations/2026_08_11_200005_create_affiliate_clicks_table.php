<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_clicks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('discount_id')->constrained('discounts')->cascadeOnDelete();
            $table->foreignId('affiliate_account_id')->constrained('affiliate_accounts')->cascadeOnDelete();

            $table->string('ip_hash')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('landing_url')->nullable();

            $table->boolean('converted')->default(false);

            $table->timestamps();

            $table->index(['affiliate_account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_clicks');
    }
};
