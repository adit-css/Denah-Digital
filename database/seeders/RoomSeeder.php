<?php

namespace Database\Seeders;

use App\Models\Map;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $map = Map::where('is_active', true)->firstOrFail();

        Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang 28',
            'code' => 'R28',
            'floor' => 'Lantai 1',
            'function' => 'Ruang Kelas',
            'capacity' => 32,
            'x' => 20,
            'y' => 20,
            'width' => 10,
            'height' => 10,
            'description' => 'Ruang kelas untuk kegiatan pembelajaran siswa.',
        ]);
        
    }
}