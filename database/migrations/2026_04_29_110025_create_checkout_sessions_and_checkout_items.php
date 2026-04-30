<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->enum('status', [
                'INITIATED',
                'COMPLETED',
                'FAILED',
                'EXPIRED'
            ])->index();

            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 10);

            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });

        Schema::create('checkout_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('checkout_session_id')
                ->constrained('checkout_sessions')
                ->cascadeOnDelete();

            $table->foreignId('cart_id')
                ->constrained('carts')
                ->cascadeOnDelete();

            $table->json('order_info');
            $table->integer('quantity');
            $table->decimal('item_total', 12, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_items');
        Schema::dropIfExists('checkout_sessions');
    }
};