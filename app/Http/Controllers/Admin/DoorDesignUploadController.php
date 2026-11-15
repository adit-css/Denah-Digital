<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigitalMapDesign;
use App\Models\Map;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DoorDesignUploadController extends Controller
{
    public function store(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'design_file' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
        ]);

        $file = $request->file('design_file');
        $path = $file->store('maps/' . $map->id . '/designs/doors', 'public');

        $design = new DigitalMapDesign();
        $design->forceFill([
            'name' => $validated['name'] ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?: 'image/png',
            'category' => 'door',
        ]);
        $map->digitalDesigns()->save($design);

        return response()->json([
            'success' => true,
            'message' => 'Model pintu berhasil diunggah.',
            'design' => [
                'id' => $design->id,
                'name' => $design->name,
                'path' => $design->path,
                'url' => Storage::disk('public')->url($design->path),
                'mime_type' => $design->mime_type,
                'category' => 'door',
            ],
        ]);
    }
}
