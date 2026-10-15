<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $query = DB::table('jewelry_settings')
            ->where('category', 'cost')
            ->where('name', 'goldPlating')
            ->where(function ($q) {
                $q->whereNull('sub_name')->orWhere('sub_name', '');
            });

        if ($query->exists()) {
            $query->update([
                'value' => 5.00,
                'unit' => 'per_gram',
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('jewelry_settings')->insert([
            'category' => 'cost',
            'name' => 'goldPlating',
            'sub_name' => null,
            'value' => 5.00,
            'unit' => 'per_gram',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('jewelry_settings')
            ->where('category', 'cost')
            ->where('name', 'goldPlating')
            ->delete();
    }
};
