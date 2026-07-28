<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('nft_minted')->default(false)->after('chain_recorded_at');
            $table->string('nft_token_id')->nullable()->after('nft_minted');
            $table->string('nft_token_uri')->nullable()->after('nft_token_id');
            $table->string('nft_metadata_cid')->nullable()->after('nft_token_uri');
            $table->string('nft_image_cid')->nullable()->after('nft_metadata_cid');
            $table->string('nft_contract_address')->nullable()->after('nft_image_cid');
            $table->string('nft_tx_hash')->nullable()->after('nft_contract_address');
            $table->timestamp('nft_minted_at')->nullable()->after('nft_tx_hash');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'nft_minted',
                'nft_token_id',
                'nft_token_uri',
                'nft_metadata_cid',
                'nft_image_cid',
                'nft_contract_address',
                'nft_tx_hash',
                'nft_minted_at',
            ]);
        });
    }
};
