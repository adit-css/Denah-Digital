<?php

namespace App\Support;

use App\Models\Door;
use App\Models\Map;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;

/**
 * Ensures a Room created or first digitized in the Digital Map has a complete
 * four-sided canonical Wall perimeter and, when required, one editable starter
 * Door. Existing AI/manual records are preserved and never duplicated.
 */
class RoomDigitalSetupService
{
    public function ensure(Room $room): array
    {
        $map = $room->map()->firstOrFail();
        $canvasBounds = DigitalMapCanvasSettings::normalizedBounds($map);
        $createdWalls = [];
        $definitions = app(RoomPerimeterWallBuilder::class)->build(
            collect([$room]),
            [],
            $canvasBounds['max_x'],
            $canvasBounds['max_y']
        );

        foreach ($definitions as $definition) {
            $exists = Wall::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->where('type', 'room')
                ->where('side', $definition['side'])
                ->first();

            if ($exists) {
                continue;
            }

            $wall = Wall::query()->create([
                'map_id' => $room->map_id,
                'room_id' => $room->id,
                'ai_batch_id' => null,
                'x1' => $definition['x1'],
                'y1' => $definition['y1'],
                'x2' => $definition['x2'],
                'y2' => $definition['y2'],
                'type' => 'room',
                'side' => $definition['side'],
                'confidence' => $definition['confidence'] ?? 0.72,
                'reason' => 'Wall perimeter awal dibuat otomatis saat Room ditambahkan ke Denah Digital.',
            ]);

            $createdWalls[] = (int) $wall->id;
        }

        $requiresDoor = $room->requires_door;
        if ($requiresDoor === null) {
            $roomText = mb_strtolower(trim(($room->name ?? '') . ' ' . ($room->function ?? '')));
            $isOutdoor = preg_match('/lapangan|parkir|taman|halaman|area luar|gerbang|tugu|upacara|sepeda|padmasana|basket|futsal|voli/i', $roomText) === 1;
            $requiresDoor = !$isOutdoor;
        }

        $createdDoorId = null;
        if (!$requiresDoor) {
            // Jika admin mengubah kebutuhan pintu menjadi tidak, hapus hanya
            // pintu starter otomatis yang dibuat service ini. Pintu manual/AI
            // dan Opening yang sudah ada tetap dipertahankan.
            Door::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->where('is_manual', true)
                ->where('reason', 'like', 'Pintu awal otomatis.%')
                ->delete();
        } else {
            $hasDoor = Door::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->exists();

            $hasOpeningDoor = Opening::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->whereIn('type', ['door', 'gate'])
                ->exists();

            if (!$hasDoor && !$hasOpeningDoor) {
                $roomX = (float) $room->x;
                $roomY = (float) $room->y;
                $roomWidth = (float) $room->width;
                $roomHeight = (float) $room->height;
                $span = min(2.2, max(0.75, $roomWidth * 0.18), $roomWidth * 0.8);
                $centerX = $roomX + ($roomWidth / 2);
                $doorY = $roomY + $roomHeight;

                $door = Door::query()->create([
                    'map_id' => $room->map_id,
                    'room_id' => $room->id,
                    'ai_batch_id' => null,
                    'x1' => round(max($roomX, $centerX - ($span / 2)), 4),
                    'y1' => round($doorY, 4),
                    'x2' => round(min($roomX + $roomWidth, $centerX + ($span / 2)), 4),
                    'y2' => round($doorY, 4),
                    'type' => 'door',
                    'side' => 'bottom',
                    'width' => round($span, 4),
                    'confidence' => null,
                    'reason' => 'Pintu awal otomatis. Posisi dan sisi dapat disesuaikan dari Editor Digital Map.',
                    'is_manual' => true,
                ]);

                $createdDoorId = (int) $door->id;
            }
        }

        $mirrorResult = app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

        return [
            'created_wall_ids' => $createdWalls,
            'created_walls' => count($createdWalls),
            'created_door_id' => $createdDoorId,
            'created_door' => $createdDoorId !== null,
            'wall_mirrors' => $mirrorResult,
        ];
    }
}
