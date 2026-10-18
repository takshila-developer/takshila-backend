<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);
        $this->call(RolePermissionSeeder::class);
        $this->call(JewelrySettingsSeeder::class);
        $this->call(CategorySeeder::class);
        $this->call(IntegrationSeeder::class);
        $this->call(SettingSeeder::class);
        $this->call(JobPostingSeeder::class);
        $this->call(DiscountSeeder::class);
        $this->call(CmsSectionSeeder::class);
        // User::factory(10)->create();
        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }
}
