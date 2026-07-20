<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'username' => User::generateUsername('Admin User'),
                'password' => 'password',
                'active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
