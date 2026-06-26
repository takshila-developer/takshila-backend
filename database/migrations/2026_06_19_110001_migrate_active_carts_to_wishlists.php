<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wishlists') || ! Schema::hasTable('carts')) {
            return;
        }

        DB::table('carts')
            ->where('status', 'active')
            ->whereIn('user_id', function ($query) {
                $query->select('id')->from('users');
            })
            ->whereIn('product_id', function ($query) {
                $query->select('id')->from('products')->whereNull('deleted_at');
            })
            ->orderBy('id')
            ->get()
            ->each(function ($cart) {
                $exists = DB::table('wishlists')
                    ->where('user_id', $cart->user_id)
                    ->where('product_id', $cart->product_id)
                    ->exists();

                if ($exists) {
                    return;
                }

                DB::table('wishlists')->insert([
                    'user_id' => $cart->user_id,
                    'product_id' => $cart->product_id,
                    'product_options' => $cart->product_options,
                    'amount' => $cart->amount,
                    'created_at' => $cart->created_at,
                    'updated_at' => $cart->updated_at,
                ]);
            });
    }

    public function down(): void
    {
        // Data migration only; no rollback of copied rows.
    }
};
