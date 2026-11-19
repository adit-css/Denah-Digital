<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Support\RoomGeometrySynchronizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'metadata.design' => 'nullable|string|in:default,basketball,field,wc,padmasana,tugu,parking,garden,canteen,classroom,aula,laboratory,computer-lab,library,office,prayer-room,storage,clinic,meeting-room,music-room,badminton-court,volleyball-court,futsal-court,science-lab,language-lab,auditorium,security-post,canteen-kitchen,bicycle-parking,workshop,lobby,cooperative,reception,canteen-seating,science-storage,changing-room,playground,amphitheater,toilet-public,classroom-exam,canteen-counter,motorcycle-parking,garden-courtyard,reading-lounge,science-practical,school-gate,flag-field,staff-room,toilet-accessible,chemistry-lab,biology-lab,classroom-u-shape,canteen-kiosk,bus-parking,tropical-garden,school-entrance,flag-ceremony,multipurpose-hall,first-aid-room,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash',
            'metadata.design_asset_id' => 'nullable|integer|exists:digital_map_designs,id',
            'metadata.design_rotation' => 'nullable|numeric|between:-360,360',
        ]);

        $designAssetId = data_get($validated, 'metadata.design_asset_id');
        if ($designAssetId && !$map->digitalDesigns()->whereKey($designAssetId)->exists()) {
            return response()->json(['message' => 'Desain unggahan tidak termasuk dalam denah ini.'], 422);
        }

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
            'metadata.design' => 'nullable|string|in:default,basketball,field,wc,padmasana,tugu,parking,garden,canteen,classroom,aula,laboratory,computer-lab,library,office,prayer-room,storage,clinic,meeting-room,music-room,badminton-court,volleyball-court,futsal-court,science-lab,language-lab,auditorium,security-post,canteen-kitchen,bicycle-parking,workshop,lobby,cooperative,reception,canteen-seating,science-storage,changing-room,playground,amphitheater,toilet-public,classroom-exam,canteen-counter,motorcycle-parking,garden-courtyard,reading-lounge,science-practical,school-gate,flag-field,staff-room,toilet-accessible,chemistry-lab,biology-lab,classroom-u-shape,canteen-kiosk,bus-parking,tropical-garden,school-entrance,flag-ceremony,multipurpose-hall,first-aid-room,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash',
            'metadata.design_asset_id' => 'nullable|integer|exists:digital_map_designs,id',
            'metadata.design_rotation' => 'nullable|numeric|between:-360,360',
        ]);

        $designAssetId = data_get($validated, 'metadata.design_asset_id');
        if ($designAssetId && !$map->digitalDesigns()->whereKey($designAssetId)->exists()) {
            return response()->json(['message' => 'Desain unggahan tidak termasuk dalam denah ini.'], 422);
        }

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

            if ((int) $element->room_id !== (int) $room->id) {
                return response()->json([
                    'message' => 'Relasi Room pada geometry digital tidak boleh diganti saat mengubah posisi.'
                ], 422);
            }

            // Cegah dua geometry untuk satu Room.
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
            foreach (['x', 'y', 'width', 'height'] as $coordinateKey) {
                if (!isset($validated[$coordinateKey]) || !is_numeric($validated[$coordinateKey])) {
                    return response()->json(['message' => 'Koordinat Room digital tidak lengkap.'], 422);
                }
            }

            $geometry = [
                'x' => round((float) $validated['x'] / 12, 4),
                'y' => round((float) $validated['y'] / 7, 4),
                'width' => round((float) $validated['width'] / 12, 4),
                'height' => round((float) $validated['height'] / 7, 4),
            ];

            DB::transaction(function () use ($room, $element, $geometry, $validated): void {
                app(RoomGeometrySynchronizer::class)->transform($room, $geometry);
                if (array_key_exists('floor', $validated)) {
                    $room->forceFill(['floor' => $validated['floor']])->save();
                }
                $element->refresh();
                $element->update($validated);
            }, 3);
        } else {
            $element->update($validated);
        }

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
