<?php

namespace App\Http\Controllers;

use App\Models\Map;

class MapController extends Controller
{
    public function index()
    {
        $map = Map::with('rooms')
            ->where('is_active', true)
            ->firstOrFail();

        return view('welcome', compact('map'));
    }
}