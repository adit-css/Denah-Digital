<?php

namespace Database\Seeders;

use App\Models\Map;
use Illuminate\Database\Seeder;

class MapSeeder extends Seeder
{
    public function run(): void
    {
        Map::create([
            'name' => 'Denah SMP Negeri 2 Denpasar',
            'year' => '2021',
            'image' => 'maps/denah-2021.png',
            'is_active' => true,
            'description' => 'Denah sekolah versi tahun 2021.',
        ]);
    }
}