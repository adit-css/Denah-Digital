<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Models\Map;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoorController extends Controller
{
    /**
     * Ambil semua door pada map.
     */
    public function index(Map $map): JsonResponse
    {
        $doors = Door::query()
            ->where('map_id', $map->id)
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'doors' => $doors,
        ]);
    }

    /**
     * Simpan door baru.
     */
    public function store(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'room_id' => [
                'nullable',
                'integer',
                'exists:rooms,id',
            ],

            'x1' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'y1' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'x2' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'y2' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'type' => [
                'nullable',
                'string',
                'max:50',
            ],

            'side' => [
                'nullable',
                'string',
                'in:top,right,bottom,left,custom',
            ],

            'width' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'reason' => [
                'nullable',
                'string',
            ],
        ]);

        if (
            isset($validated['room_id']) &&
            $validated['room_id'] !== null
        ) {
            $roomBelongsToMap = $map->rooms()
                ->where('id', $validated['room_id'])
                ->exists();

            if (!$roomBelongsToMap) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ruangan tidak termasuk dalam denah ini.',
                ], 422);
            }
        }

        $door = Door::create([
            'map_id' => $map->id,
            'room_id' => $validated['room_id'] ?? null,

            'x1' => $validated['x1'],
            'y1' => $validated['y1'],
            'x2' => $validated['x2'],
            'y2' => $validated['y2'],

            'type' => $validated['type'] ?? 'door',
            'side' => $validated['side'] ?? null,
            'width' => $validated['width'] ?? null,

            'reason' => $validated['reason'] ?? 'Door dibuat manual.',
            'is_manual' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Door berhasil dibuat.',
            'door' => $door,
        ]);
    }

    /**
     * Update posisi / properti door.
     */
    public function update(
        Request $request,
        Map $map,
        Door $door
    ): JsonResponse {
        if ((int) $door->map_id !== (int) $map->id) {
            return response()->json([
                'success' => false,
                'message' => 'Door tidak termasuk dalam denah ini.',
            ], 404);
        }

        $validated = $request->validate([
            'room_id' => [
                'nullable',
                'integer',
                'exists:rooms,id',
            ],

            'x1' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'y1' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'x2' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'y2' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'type' => [
                'nullable',
                'string',
                'max:50',
            ],

            'side' => [
                'nullable',
                'string',
                'in:top,right,bottom,left,custom',
            ],

            'width' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'reason' => [
                'nullable',
                'string',
            ],
        ]);

        if (
            isset($validated['room_id']) &&
            $validated['room_id'] !== null
        ) {
            $roomBelongsToMap = $map->rooms()
                ->where('id', $validated['room_id'])
                ->exists();

            if (!$roomBelongsToMap) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ruangan tidak termasuk dalam denah ini.',
                ], 422);
            }
        }

        $door->update([
            'room_id' => array_key_exists('room_id', $validated) ? $validated['room_id'] : $door->room_id,

            'x1' => $validated['x1'],
            'y1' => $validated['y1'],
            'x2' => $validated['x2'],
            'y2' => $validated['y2'],

            'type' => $validated['type'] ?? $door->type,
            'side' => $validated['side'] ?? $door->side,
            'width' => $validated['width'] ?? $door->width,

            'reason' => $validated['reason'] ?? $door->reason,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Door berhasil diperbarui.',
            'door' => $door->fresh(),
        ]);
    }

    /**
     * Hapus door.
     */
    public function destroy(
        Map $map,
        Door $door
    ): JsonResponse {
        if ((int) $door->map_id !== (int) $map->id) {
            return response()->json([
                'success' => false,
                'message' => 'Door tidak termasuk dalam denah ini.',
            ], 404);
        }

        $door->delete();

        return response()->json([
            'success' => true,
            'message' => 'Door berhasil dihapus.',
        ]);
    }
}