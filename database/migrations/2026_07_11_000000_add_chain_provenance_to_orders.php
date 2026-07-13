<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('chain_network')->nullable()->after('amount');
            $table->string('chain_tx_hash')->nullable()->after('chain_network');
            $table->unsignedBigInteger('chain_block_number')->nullable()->after('chain_tx_hash');
            $table->string('chain_customer_hash')->nullable()->after('chain_block_number');
            $table->string('chain_order_data_hash')->nullable()->after('chain_customer_hash');
            $table->timestamp('chain_recorded_at')->nullable()->after('chain_order_data_hash');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'chain_network',
                'chain_tx_hash',
                'chain_block_number',
                'chain_customer_hash',
                'chain_order_data_hash',
                'chain_recorded_at',
            ]);
        });
    }
};
