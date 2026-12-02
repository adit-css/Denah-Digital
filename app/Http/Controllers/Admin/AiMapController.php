<?php

namespace App\Http\Controllers\Admin;

use App\Ai\Agents\SchoolMapAnalyzer;
use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use App\Support\RoomGeometrySynchronizer;
use App\Support\RoomDigitalSetupService;
use App\Support\RoomIdentityFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Ai\Files;

class AiMapController extends Controller
{
    public function analyze(Map $map): JsonResponse
    {
        if (!$map->image) {
            return response()->json([
                'success' => false,
                'message' => 'Denah ini belum memiliki gambar.',
            ], 422);
        }

        $imagePath = public_path($map->image);

        if (!file_exists($imagePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File gambar denah tidak ditemukan.',
            ], 404);
        }

        try {
            $response = (new SchoolMapAnalyzer)->prompt(
                <<<'PROMPT'
Analyze the attached school map image.

Detect ALL:
1. Actual rooms/buildings.
2. Important designated school areas and facilities.

This includes, but is not limited to:
- classrooms
- laboratories
- offices
- WC/toilets
- library
- halls
- basketball courts
- ceremony/assembly fields
- football fields
- volleyball courts
- playgrounds
- clearly designated school yards
- clearly designated parking areas
- other clearly labeled school facilities

IMPORTANT:

Do NOT detect:
- ordinary roads
- pathways
- arrows
- legends
- decorative elements
- trees
- bushes
- random empty background

However, DO detect large open areas when they are clearly designated as a school facility, such as a basketball court or ceremony field.

Read visible labels from the map whenever possible.

For every detected object, return:

box_2d = [ymin, xmin, ymax, xmax]

Coordinates must be normalized from 0 to 1000 relative to the ENTIRE image.

The bounding box must tightly surround the actual physical room or area.

Do NOT use the label text as the bounding box.

Do NOT include neighboring areas.

Do NOT duplicate objects.

Do not guess capacity.

Do not invent room numbers.

Return every detected room and important school facility according to the structured schema.
PROMPT,
                provider: 'gemini',
                model: 'gemini-3.5-flash-lite',
                timeout: 120,
                attachments: [
                    Files\Image::fromPath($imagePath),
                ],
            );

            $rooms = $response['rooms'] ?? [];

            $detections = [];

            /*
             * Ambil room yang sudah tersimpan di database.
             *
             * Room ID adalah identitas permanen.
             * Koordinat hanya digunakan untuk mencari apakah
             * hasil AI kemungkinan merupakan room yang sama.
             */
            $existingRooms = $map->rooms()->get();

            /*
             * Menyimpan ID room yang sudah dipasangkan dengan
             * detection pada analisis ini.
             *
             * Ini mencegah dua hasil AI memakai Room ID yang sama.
             */
            $matchedRoomIds = [];

            foreach ($rooms as $room) {
                $box = $room['box_2d'] ?? null;

                if (!is_array($box) || count($box) < 4) {
                    continue;
                }

                $ymin = max(0, min(1000, (float) $box[0]));
                $xmin = max(0, min(1000, (float) $box[1]));
                $ymax = max(0, min(1000, (float) $box[2]));
                $xmax = max(0, min(1000, (float) $box[3]));

                if ($xmax <= $xmin || $ymax <= $ymin) {
                    continue;
                }

                $x = $xmin / 10;
                $y = $ymin / 10;
                $width = ($xmax - $xmin) / 10;
                $height = ($ymax - $ymin) / 10;

                $width = min($width, 100 - $x);
                $height = min($height, 100 - $y);

                /*
                 * Cari room lama yang paling cocok.
                 *
                 * Kita menggunakan IoU (Intersection over Union).
                 *
                 * Contoh:
                 * Room lama  : x=20, y=30
                 * AI baru    : x=20.1, y=30.1
                 *
                 * Karena hampir seluruh kotaknya bertumpuk,
                 * IoU akan tinggi dan dianggap room yang sama.
                 *
                 * Kita TIDAK menganggap nilai koordinat sebagai ID.
                 */
                $bestRoom = null;
                $bestIoU = 0;

                foreach ($existingRooms as $existingRoom) {
                    if (in_array($existingRoom->id, $matchedRoomIds, true)) {
                        continue;
                    }

                    if (
                        $existingRoom->x === null ||
                        $existingRoom->y === null ||
                        $existingRoom->width === null ||
                        $existingRoom->height === null
                    ) {
                        continue;
                    }

                    $iou = $this->calculateIoU(
                        [
                            'x' => (float) $x,
                            'y' => (float) $y,
                            'width' => (float) $width,
                            'height' => (float) $height,
                        ],
                        [
                            'x' => (float) $existingRoom->x,
                            'y' => (float) $existingRoom->y,
                            'width' => (float) $existingRoom->width,
                            'height' => (float) $existingRoom->height,
                        ]
                    );

                    if ($iou > $bestIoU) {
                        $bestIoU = $iou;
                        $bestRoom = $existingRoom;
                    }
                }

                /*
                 * Threshold 0.50:
                 *
                 * Jika minimal 50% area kotak saling overlap,
                 * kita anggap sebagai room yang sama.
                 *
                 * Ini membuat perubahan kecil seperti:
                 * 20 -> 20.1
                 * 30 -> 30.1
                 *
                 * tetap menggunakan Room ID yang sama.
                 */
                $matchedRoomId = null;

                if ($bestRoom && $bestIoU >= 0.50) {
                    $matchedRoomId = $bestRoom->id;
                    $matchedRoomIds[] = $bestRoom->id;
                }

                $detections[] = [
                    'room_id' => $matchedRoomId,

                    'name' => $room['name'] ?? 'Ruangan',
                    'code' => $room['code'] ?? null,
                    'floor' => $room['floor'] ?? null,
                    'function' => $room['function'] ?? null,
                    'capacity' => $room['capacity'] ?? null,

                    'x' => round($x, 2),
                    'y' => round($y, 2),
                    'width' => round($width, 2),
                    'height' => round($height, 2),

                    /*
                     * Informasi tambahan untuk debugging.
                     * Tidak wajib dipakai frontend.
                     */
                    'match_iou' => $matchedRoomId
                        ? round($bestIoU, 3)
                        : null,
                ];
            }

            $batchId = (string) Str::uuid();

            return response()->json([
                'success' => true,
                'message' => count($detections) . ' objek terdeteksi oleh AI.',
                'batch_id' => $batchId,
                'detections' => $detections,
            ]);

        } catch (\Throwable $e) {
            Log::error('AI MAP ANALYSIS ERROR', [
                'class' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menganalisis denah dengan AI.',
                'error_class' => get_class($e),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function apply(Request $request, Map $map): JsonResponse
    {
        $detections = $request->input('detections', []);

        if (!is_array($detections) || empty($detections)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada hasil AI yang dapat diterapkan.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($detections, $map) {

                $created = [];
                $updated = [];

                foreach ($detections as $room) {

                    if (
                        empty($room['name']) ||
                        !isset($room['x']) ||
                        !isset($room['y']) ||
                        !isset($room['width']) ||
                        !isset($room['height'])
                    ) {
                        continue;
                    }

                    /*
                     * Kalau AI menemukan Room ID yang sudah ada,
                     * UPDATE room tersebut.
                     */
                    if (!empty($room['room_id'])) {

                        $existingRoom = $map->rooms()
                            ->whereKey($room['room_id'])
                            ->lockForUpdate()
                            ->first();

                        if ($existingRoom) {
                            // Keep linked Wall/Door/Opening geometry attached when
                            // an approved AI Room box changes position or size.
                            app(RoomGeometrySynchronizer::class)->transform($existingRoom, [
                                'x' => $room['x'],
                                'y' => $room['y'],
                                'width' => $room['width'],
                                'height' => $room['height'],
                            ]);

                            $existingRoom->update([
                                'name' => $room['name'],
                                'code' => $room['code'] ?? null,
                                'floor' => $room['floor'] ?? null,
                                'function' => $room['function'] ?? null,
                                'capacity' => $room['capacity'] ?? null,
                            ]);

                            // Ensure legacy or partially digitized Rooms also
                            // have all perimeter Walls and a starter Door when
                            // the approved AI update touches their identity/geometry.
                            app(RoomDigitalSetupService::class)->ensure($existingRoom->fresh());
                            $updated[] = $existingRoom;

                            continue;
                        }
                    }

                    /*
                     * Tidak ada Room ID berarti ini objek baru.
                     * Buat room baru.
                     */
                    $createdRoom = $map->rooms()->create([
                        'name' => $room['name'],
                        'code' => $room['code'] ?? null,
                        'floor' => $room['floor'] ?? null,
                        'function' => $room['function'] ?? null,
                        'capacity' => $room['capacity'] ?? null,
                        'x' => $room['x'],
                        'y' => $room['y'],
                        'width' => $room['width'],
                        'height' => $room['height'],
                        'description' => 'Objek hasil deteksi AI.',
                        'custom_fields' => app(RoomIdentityFields::class)->mergeDefaults($map, []),
                    ]);

                    // AI Apply follows the same setup as manual Room creation:
                    // generate four canonical Walls and a Door when required.
                    app(RoomDigitalSetupService::class)->ensure($createdRoom);
                    $created[] = $createdRoom;
                }

                return [
                    'created' => $created,
                    'updated' => $updated,
                ];
            });

            $createdCount = count($result['created']);
            $updatedCount = count($result['updated']);

            return response()->json([
                'success' => true,

                'message' =>
                    "{$createdCount} objek baru ditambahkan, " .
                    "{$updatedCount} objek lama diperbarui.",

                'created' => $result['created'],
                'updated' => $result['updated'],
            ]);

        } catch (\Throwable $e) {

            Log::error('AI MAP APPLY ERROR', [
                'class' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menerapkan hasil AI.',
                'error_class' => get_class($e),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Menghitung Intersection over Union (IoU)
     * antara dua bounding box.
     *
     * Semua koordinat menggunakan persen 0-100.
     */
    private function calculateIoU(array $a, array $b): float
    {
        $aLeft = $a['x'];
        $aTop = $a['y'];
        $aRight = $a['x'] + $a['width'];
        $aBottom = $a['y'] + $a['height'];

        $bLeft = $b['x'];
        $bTop = $b['y'];
        $bRight = $b['x'] + $b['width'];
        $bBottom = $b['y'] + $b['height'];

        $intersectionLeft = max($aLeft, $bLeft);
        $intersectionTop = max($aTop, $bTop);
        $intersectionRight = min($aRight, $bRight);
        $intersectionBottom = min($aBottom, $bBottom);

        $intersectionWidth = max(
            0,
            $intersectionRight - $intersectionLeft
        );

        $intersectionHeight = max(
            0,
            $intersectionBottom - $intersectionTop
        );

        $intersectionArea =
            $intersectionWidth * $intersectionHeight;

        $areaA = max(0, $a['width']) * max(0, $a['height']);
        $areaB = max(0, $b['width']) * max(0, $b['height']);

        $unionArea =
            $areaA +
            $areaB -
            $intersectionArea;

        if ($unionArea <= 0) {
            return 0;
        }

        return $intersectionArea / $unionArea;
    }
}