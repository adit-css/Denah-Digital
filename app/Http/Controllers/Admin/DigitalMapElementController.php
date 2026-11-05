<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\MapElement;
use Illuminate\Http\Request;

class DigitalMapElementController extends Controller
{
    /**
     * Simpan elemen digital baru.
     */
    public function store(Request $request, Map $map)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:room,wall,door,corridor,stairs,facility,label',
            'room_id' => 'nullable|integer|exists:rooms,id',
            'floor' => 'required|string|in:Lantai 1,Lantai 2',
            'name' => 'nullable|string|max:255',

            'x' => 'nullable|numeric|min:0|max:1200',
            'y' => 'nullable|numeric|min:0|max:700',
            'width' => 'nullable|numeric|min:1|max:1200',
            'height' => 'nullable|numeric|min:1|max:700',

            'points' => 'nullable|array',

            'rotation' => 'nullable|numeric',
            'fill' => 'nullable|string|max:255',
            'stroke' => 'nullable|string|max:255',
            'stroke_width' => 'nullable|numeric|min:0|max:50',
            'z_index' => 'nullable|integer',

            'metadata' => 'nullable|array',
        ]);

        // Validasi Wall
        if ($validated['type'] === 'wall') {
            if (
                !isset($validated['points']) ||
                count($validated['points']) !== 2
            ) {
                return response()->json([
                    'message' => 'Wall harus memiliki tepat 2 titik.'
                ], 422);
            }

            foreach ($validated['points'] as $point) {
                if (!is_array($point) || count($point) !== 2) {
                    return response()->json([
                        'message' => 'Format titik Wall tidak valid.'
                    ], 422);
                }

                $x = (float) $point[0];
                $y = (float) $point[1];

                if (
                    $x < 0 || $x > 1200 ||
                    $y < 0 || $y > 700
                ) {
                    return response()->json([
                        'message' => 'Koordinat Wall berada di luar canvas.'
                    ], 422);
                }
            }
        }

        // Validasi Room harus milik map yang sedang dibuka
        $room = null;

        if (!empty($validated['room_id'])) {
            $room = $map->rooms()
                ->where('id', $validated['room_id'])
                ->first();

            if (!$room) {
                return response()->json([
                    'message' => 'Room tersebut bukan milik map ini.'
                ], 422);
            }
        }

        // Room digital wajib terhubung ke Room database
        if ($validated['type'] === 'room') {
            if (!$room) {
                return response()->json([
                    'message' => 'Room digital harus terhubung ke room database.'
                ], 422);
            }

            $alreadyExists = MapElement::where('map_id', $map->id)
                ->where('type', 'room')
                ->where('room_id', $room->id)
                ->exists();

            if ($alreadyExists) {
                return response()->json([
                    'message' => 'Room tersebut sudah memiliki geometry digital.'
                ], 422);
            }

            $validated['name'] = $room->name;

            // Lantai Room selalu mengikuti database Room
            $validated['floor'] = $room->floor;
        }

        $element = $map->mapElements()->create($validated);

        return response()->json([
            'message' => 'Elemen digital berhasil disimpan.',
            'element' => $element->load('room'),
        ]);
    }

    /**
     * Update elemen digital.
     */
    public function update(
        Request $request,
        Map $map,
        MapElement $element
    ) {
        if ($element->map_id !== $map->id) {
            abort(404);
        }

        $validated = $request->validate([
            'type' => 'required|string|in:room,wall,door,corridor,stairs,facility,label',
            'room_id' => 'nullable|integer|exists:rooms,id',
            'floor' => 'required|string|in:Lantai 1,Lantai 2',
            'name' => 'nullable|string|max:255',

            'x' => 'nullable|numeric|min:0|max:1200',
            'y' => 'nullable|numeric|min:0|max:700',
            'width' => 'nullable|numeric|min:1|max:1200',
            'height' => 'nullable|numeric|min:1|max:700',

            'points' => 'nullable|array',

            'rotation' => 'nullable|numeric',
            'fill' => 'nullable|string|max:255',
            'stroke' => 'nullable|string|max:255',
            'stroke_width' => 'nullable|numeric|min:0|max:50',
            'z_index' => 'nullable|integer',

            'metadata' => 'nullable|array',
        ]);

        // Pastikan Room yang dipilih milik map ini
        $room = null;

        if (!empty($validated['room_id'])) {
            $room = $map->rooms()
                ->where('id', $validated['room_id'])
                ->first();

            if (!$room) {
                return response()->json([
                    'message' => 'Room tersebut bukan milik map ini.'
                ], 422);
            }
        }

        if ($validated['type'] === 'room') {
            if (!$room) {
                return response()->json([
                    'message' => 'Room digital harus terhubung ke room database.'
                ], 422);
            }

            // Cegah dua geometry untuk satu Room
            $alreadyExists = MapElement::where('map_id', $map->id)
                ->where('type', 'room')
                ->where('room_id', $room->id)
                ->where('id', '!=', $element->id)
                ->exists();

            if ($alreadyExists) {
                return response()->json([
                    'message' => 'Room tersebut sudah memiliki geometry digital.'
                ], 422);
            }

            $validated['name'] = $room->name;
            $validated['floor'] = $room->floor;
        }

        $element->update($validated);

        return response()->json([
            'message' => 'Elemen digital berhasil diperbarui.',
            'element' => $element->fresh()->load('room'),
        ]);
    }

    /**
     * Hapus elemen digital.
     */
    public function destroy(
        Map $map,
        MapElement $element
    ) {
        if ($element->map_id !== $map->id) {
            abort(404);
        }

        $element->delete();

        return response()->json([
            'message' => 'Elemen digital berhasil dihapus.',
        ]);
    }
}
