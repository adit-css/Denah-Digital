<?php

namespace App\Http\Controllers;

use App\Models\Map;
use App\Support\DigitalMapData;

class MapController extends Controller
{
    public function index()
    {
        $map = Map::where('is_active', true)->firstOrFail();
        $data = DigitalMapData::forMap($map);

        // Daftar di panel pengunjung lebih nyaman dibaca secara alfabetis.
        $data['rooms'] = $data['rooms']->sortBy('name')->values();

        return view('welcome', array_merge(['map' => $map], $data));
    }
}
