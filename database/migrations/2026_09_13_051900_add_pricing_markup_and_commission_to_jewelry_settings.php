<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $this->upsertPricingSetting('markup', 10.00, $now);
        $this->upsertPricingSetting('commission', 3.50, $now);

        DB::table('jewelry_settings')
            ->where('category', 'commission')
            ->where('name', 'commission')
            ->delete();
    }

    public function down(): void
    {
        DB::table('jewelry_settings')
            ->where('category', 'pricing')
            ->whereIn('name', ['markup', 'commission'])
            ->delete();

        DB::table('jewelry_settings')->insert([
            'category' => 'commission',
            'name' => 'commission',
            'sub_name' => null,
            'value' => 0.04,
            'unit' => 'percentage',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function upsertPricingSetting(string $name, float $value, $now): void
    {
        $query = DB::table('jewelry_settings')
            ->where('category', 'pricing')
            ->where('name', $name)
            ->where(function ($q) {
                $q->whereNull('sub_name')->orWhere('sub_name', '');
            });

        if ($query->exists()) {
            $query->update([
                'value' => $value,
                'unit' => 'percentage',
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('jewelry_settings')->insert([
            'category' => 'pricing',
            'name' => $name,
            'sub_name' => null,
            'value' => $value,
            'unit' => 'percentage',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
