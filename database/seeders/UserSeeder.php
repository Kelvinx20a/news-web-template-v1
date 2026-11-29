<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local')) {
            User::updateOrCreate(
                ['email' => 'admin@kronika.test'],
                ['name' => 'Admin KRONIKA', 'password' => 'password', 'role' => 'admin', 'is_active' => true]
            );
            User::updateOrCreate(
                ['email' => 'media@kronika.test'],
                ['name' => 'Author KRONIKA', 'password' => 'password', 'role' => 'author', 'is_active' => true]
            );
            User::updateOrCreate(['email' => 'editor@kronika.test'], ['name' => 'Editor KRONIKA', 'password' => 'password', 'role' => 'editor', 'is_active' => true]);
        }
    }
}
