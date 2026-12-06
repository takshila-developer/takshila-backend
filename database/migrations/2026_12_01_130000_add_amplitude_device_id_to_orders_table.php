<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The browser's Amplitude device id at checkout, so server-side order events
     * (sent from the Stripe redirect, which carries no app headers) join the
     * customer's web session.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('amplitude_device_id', 128)->nullable()->after('share_token');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('amplitude_device_id');
        });
    }
};
