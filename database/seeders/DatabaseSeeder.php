<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'demo@sixscope.test'],
            ['name' => 'Demo Admin', 'password' => 'password', 'role' => UserRole::Admin],
        );
    }
}
