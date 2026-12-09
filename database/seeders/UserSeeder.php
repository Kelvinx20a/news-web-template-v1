<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local')) {
            User::updateOrCreate(
                ['email' => 'admin@kronika.test'],
                ['name' => 'Admin KRONIKA', 'password' => 'password', 'role' => 'admin', 'account_type' => User::ACCOUNT_INTERNAL, 'is_active' => true]
            );
            User::updateOrCreate(
                ['email' => 'media@kronika.test'],
                ['name' => 'Author KRONIKA', 'password' => 'password', 'role' => 'author', 'account_type' => User::ACCOUNT_INTERNAL, 'is_active' => true]
            );
            User::updateOrCreate(['email' => 'editor@kronika.test'], ['name' => 'Editor KRONIKA', 'password' => 'password', 'role' => 'editor', 'account_type' => User::ACCOUNT_INTERNAL, 'is_active' => true]);
            return;
        }

        $name = trim((string) env('ADMIN_NAME'));
        $email = trim((string) env('ADMIN_EMAIL'));
        $password = (string) env('ADMIN_PASSWORD');

        if ($name === '' || $email === '' || $password === '') {
            return;
        }

        User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => Hash::make($password),
            'role' => 'admin',
            'account_type' => User::ACCOUNT_INTERNAL,
            'is_active' => true,
            'must_change_password' => true,
        ]);
    }
}
