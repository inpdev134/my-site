<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@inpdev.local')],
            [
                'name' => env('ADMIN_NAME', 'Администратор'),
                'password' => env('ADMIN_PASSWORD', 'inpdev-admin-2026'),
            ],
        );
    }
}
