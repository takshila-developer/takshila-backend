<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('slug')->unique();

            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending');

            $table->enum('default_commission_type', ['percentage', 'fixed_amount'])->nullable();
            $table->decimal('default_commission_value', 12, 2)->nullable();

            $table->enum('payout_method', ['stripe', 'bank', 'onchain', 'manual'])->nullable();
            $table->json('payout_details')->nullable();

            $table->decimal('balance_pending', 12, 2)->default(0);
            $table->decimal('balance_available', 12, 2)->default(0);
            $table->decimal('balance_paid', 12, 2)->default(0);

            $table->decimal('lifetime_sales', 12, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_accounts');
    }
};
