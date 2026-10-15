<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $this->upsertCostSetting('metalPlatinum', 60.00, 'per_gram', $now);
        $this->upsertCostSetting('workingChargesPlatinum', 40.00, 'per_gram', $now);
    }

    public function down(): void
    {
        DB::table('jewelry_settings')
            ->where('category', 'cost')
            ->whereIn('name', ['metalPlatinum', 'workingChargesPlatinum', 'castingPlatinum'])
            ->delete();
    }

    private function upsertCostSetting(string $name, float $value, string $unit, $now): void
    {
        $query = DB::table('jewelry_settings')
            ->where('category', 'cost')
            ->where('name', $name)
            ->where(function ($q) {
                $q->whereNull('sub_name')->orWhere('sub_name', '');
            });

        if ($query->exists()) {
            $query->update([
                'value' => $value,
                'unit' => $unit,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('jewelry_settings')->insert([
            'category' => 'cost',
            'name' => $name,
            'sub_name' => null,
            'value' => $value,
            'unit' => $unit,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
