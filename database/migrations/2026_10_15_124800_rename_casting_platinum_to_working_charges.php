<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $legacy = DB::table('jewelry_settings')
            ->where('category', 'cost')
            ->where('name', 'castingPlatinum')
            ->first();

        $existing = DB::table('jewelry_settings')
            ->where('category', 'cost')
            ->where('name', 'workingChargesPlatinum')
            ->first();

        if ($legacy && ! $existing) {
            DB::table('jewelry_settings')
                ->where('id', $legacy->id)
                ->update([
                    'name' => 'workingChargesPlatinum',
                    'updated_at' => $now,
                ]);

            return;
        }

        if ($legacy && $existing) {
            DB::table('jewelry_settings')->where('id', $legacy->id)->delete();
        }

        if (! $existing && ! $legacy) {
            DB::table('jewelry_settings')->insert([
                'category' => 'cost',
                'name' => 'workingChargesPlatinum',
                'sub_name' => null,
                'value' => 40.00,
                'unit' => 'per_gram',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('jewelry_settings')
            ->where('category', 'cost')
            ->where('name', 'workingChargesPlatinum')
            ->update([
                'name' => 'castingPlatinum',
                'updated_at' => now(),
            ]);
    }
};
