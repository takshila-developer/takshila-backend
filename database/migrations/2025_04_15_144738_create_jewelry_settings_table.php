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
        Schema::create('jewelry_settings', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // cost, ring_size, purity
            $table->string('name');     // e.g. diamond, 3.0, 14K
            $table->string('sub_name')->nullable(); // e.g. rose, yellow, white
            $table->decimal('value', 10, 2);
            $table->string('unit')->nullable(); // e.g. per_gram, fixed, percentage
            $table->timestamps();

            $table->unique(['category', 'name', 'sub_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jewelry_settings');
    }
};
