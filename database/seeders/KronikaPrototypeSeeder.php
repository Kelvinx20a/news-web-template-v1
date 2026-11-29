<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class KronikaPrototypeSeeder extends Seeder
{
    public function run(): void
    {
        // Konten prototype akan dipindahkan ke model saat Fase Database dimulai.
        $this->call(UserSeeder::class);
    }
}
