<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Support\DigitalMapData;
use App\Support\DigitalMapGeometryValidator;
use Illuminate\Http\JsonResponse;

class DigitalMapController extends Controller
{
    public function index(Map $map)
    {
        $data = DigitalMapData::forMap($map);

        return view('admin.digital-map.index', array_merge(['map' => $map], $data));
    }

    /** Jalankan pemeriksaan geometri non-destruktif pada denah yang sedang dibuka. */
    public function validateGeometry(Map $map, DigitalMapGeometryValidator $validator): JsonResponse
    {
        return response()->json([
            'success' => true,
            ...$validator->validate($map),
        ]);
    }
}
