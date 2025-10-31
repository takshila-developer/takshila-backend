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
       Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');

            // Current stage name (e.g. 'cad_approved', 'diamond_sourced', 'ring_in_production', 'certification', 'shipping', 'delivered')
            $table->string('status');


            // Time tracking for this stage
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            // Optional flag to quickly find the current stage
            $table->boolean('is_current')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
