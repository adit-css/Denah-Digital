<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Opening;
use App\Support\DigitalMapCanvasSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OpeningController extends Controller
{
    /**
     * Reconcile the editor snapshot without recreating existing rows.
     * Existing AI/manual metadata and Room/Wall relations are preserved.
     */
    public function sync(Request $request, Map $map): JsonResponse
    {
        $bounds = DigitalMapCanvasSettings::normalizedBounds($map);
        $maxX = $bounds['max_x'];
        $maxY = $bounds['max_y'];
        $openings = $request->input('openings', []);
        if (!is_array($openings) || count($openings) > 1000) {
            return response()->json([
                'success' => false,
                'message' => 'Data door/opening tidak valid atau terlalu banyak.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($map, $openings, $maxX, $maxY): array {
                $created = 0;
                $updated = 0;

                foreach ($openings as $index => $openingData) {
                    if (!is_array($openingData)) {
                        continue;
                    }

                    $x1 = $this->clampCoordinate($openingData['x1'] ?? null, $maxX);
                    $y1 = $this->clampCoordinate($openingData['y1'] ?? null, $maxY);
                    $x2 = $this->clampCoordinate($openingData['x2'] ?? null, $maxX);
                    $y2 = $this->clampCoordinate($openingData['y2'] ?? null, $maxY);
                    if ($x1 === null || $y1 === null || $x2 === null || $y2 === null) {
                        continue;
                    }

                    $roomId = array_key_exists('room_id', $openingData) && $openingData['room_id'] !== null
                        ? (int) $openingData['room_id']
                        : null;
                    if ($roomId !== null && !$map->rooms()->whereKey($roomId)->exists()) {
                        throw ValidationException::withMessages([
                            "openings.{$index}.room_id" => ['Room tidak termasuk dalam denah ini.'],
                        ]);
                    }

                    $type = in_array(($openingData['type'] ?? 'door'), ['door', 'opening', 'gate'], true)
                        ? $openingData['type']
                        : 'door';
                    $swing = in_array(($openingData['swing'] ?? null), ['in', 'out', 'both', 'none'], true)
                        ? $openingData['swing']
                        : null;
                    $id = isset($openingData['id']) && is_numeric($openingData['id'])
                        ? (int) $openingData['id']
                        : null;
                    $existingRecord = $id !== null
                        ? Opening::query()->where('map_id', $map->id)->whereKey($id)->first()
                        : null;
                    if ($id !== null && !$existingRecord) {
                        throw ValidationException::withMessages([
                            "openings.{$index}.id" => ['Opening tidak ditemukan pada denah ini. Muat ulang halaman.'],
                        ]);
                    }

                    $deltaX = abs($x2 - $x1);
                    $deltaY = abs($y2 - $y1);
                    if ($existingRecord && $deltaX >= $deltaY) {
                        $width = max(0.25, $deltaX);
                        $height = max(0.25, (float) ($existingRecord->height ?? 0.5));
                    } elseif ($existingRecord) {
                        $width = max(0.25, (float) ($existingRecord->width ?? 0.5));
                        $height = max(0.25, $deltaY);
                    } else {
                        $width = max(0.25, $deltaX);
                        $height = max(0.25, $deltaY);
                    }
                    $geometry = [
                        'x' => round(($x1 + $x2) / 2, 4),
                        'y' => round(($y1 + $y2) / 2, 4),
                        'width' => round($width, 4),
                        'height' => round($height, 4),
                        'x1' => $x1,
                        'y1' => $y1,
                        'x2' => $x2,
                        'y2' => $y2,
                        'type' => $type,
                        'swing' => $swing,
                    ];

                    if ($id !== null) {
                        $record = $existingRecord;

                        // Room is only changed when the editor explicitly sends room_id.
                        if (array_key_exists('room_id', $openingData)) {
                            $geometry['room_id'] = $roomId;
                        }
                        if (isset($openingData['side']) && in_array($openingData['side'], ['top', 'right', 'bottom', 'left', 'custom'], true)) {
                            $geometry['side'] = $openingData['side'];
                        }
                        if (isset($openingData['confidence']) && is_numeric($openingData['confidence'])) {
                            $geometry['confidence'] = max(0, min(1, (float) $openingData['confidence']));
                        }
                        if (isset($openingData['reason']) && is_string($openingData['reason'])) {
                            $geometry['reason'] = $openingData['reason'];
                        }
                        $record->forceFill($geometry)->save();
                        $updated++;
                    } else {
                        if (isset($openingData['side']) && in_array($openingData['side'], ['top', 'right', 'bottom', 'left', 'custom'], true)) {
                            $geometry['side'] = $openingData['side'];
                        }
                        $record = Opening::create(array_merge($geometry, [
                            'map_id' => $map->id,
                            'room_id' => $roomId,
                            'confidence' => isset($openingData['confidence']) && is_numeric($openingData['confidence'])
                                ? max(0, min(1, (float) $openingData['confidence']))
                                : 1,
                            'reason' => is_string($openingData['reason'] ?? null)
                                ? $openingData['reason']
                                : 'Door/opening ditambahkan manual oleh admin.',
                            'ai_batch_id' => null,
                        ]));
                        $created++;
                    }
                }

                // Do not infer deletion from an omitted row: AI preview can be
                // temporary and may not contain persisted IDs. Explicit deletion
                // remains available through the map's selected-object delete flow.
                $deleted = 0;
                return compact('created', 'updated', 'deleted');
            }, 3);

            $saved = $result['created'] + $result['updated'];
            return response()->json([
                'success' => true,
                'count' => $saved,
                'created' => $result['created'],
                'updated' => $result['updated'],
                'deleted' => $result['deleted'],
                'message' => "{$saved} door/opening berhasil disimpan. Record yang tidak dikirim tidak dihapus.",
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan door/opening.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, Map $map, Opening $opening): JsonResponse
    {
        if ((int) $opening->map_id !== (int) $map->id) {
            return response()->json(['success' => false, 'message' => 'Bukaan/pintu bukan milik denah ini.'], 404);
        }

        $bounds = DigitalMapCanvasSettings::normalizedBounds($map);
        $maxX = $bounds['max_x'];
        $maxY = $bounds['max_y'];

        $validated = $request->validate([
            'room_id' => ['sometimes', 'nullable', 'integer'],
            'wall_id' => ['sometimes', 'nullable', 'integer'],
            'x1' => ['sometimes', 'numeric', 'min:0', 'max:' . $maxX],
            'y1' => ['sometimes', 'numeric', 'min:0', 'max:' . $maxY],
            'x2' => ['sometimes', 'numeric', 'min:0', 'max:' . $maxX],
            'y2' => ['sometimes', 'numeric', 'min:0', 'max:' . $maxY],
            'type' => ['sometimes', 'string', 'in:door,opening,gate'],
            'side' => ['sometimes', 'nullable', 'string', 'in:top,right,bottom,left,custom'],
            'swing' => ['sometimes', 'nullable', 'string', 'in:in,out,both,none'],
            'design' => ['sometimes', 'string', 'in:standard,sliding,double,folding,gate,glass,shutter'],
            'design_asset_id' => ['sometimes', 'nullable', 'integer'],
        ]);
        $editorHistory = app(\App\Support\DigitalMapEditorHistoryStore::class)->validateOptional($request);

        if (array_key_exists('room_id', $validated) && $validated['room_id'] !== null
            && !$map->rooms()->whereKey($validated['room_id'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Room tidak termasuk dalam denah ini.'], 422);
        }

        if (array_key_exists('wall_id', $validated) && $validated['wall_id'] !== null) {
            $targetWall = $map->walls()->whereKey($validated['wall_id'])->first();
            if (!$targetWall) {
                return response()->json(['success' => false, 'message' => 'Wall tujuan tidak termasuk dalam denah ini.'], 422);
            }

            $targetRoomId = array_key_exists('room_id', $validated)
                ? ($validated['room_id'] !== null ? (int) $validated['room_id'] : null)
                : ($opening->room_id !== null ? (int) $opening->room_id : null);

            if ($targetWall->room_id !== null && $targetRoomId !== null
                && (int) $targetWall->room_id !== $targetRoomId) {
                return response()->json(['success' => false, 'message' => 'Wall tujuan bukan milik Room pintu ini.'], 422);
            }

            // When an Opening has no Room yet, dragging it onto a Room-owned Wall
            // gives it a valid owner so the editor can manage it consistently.
            if ($targetRoomId === null && $targetWall->room_id !== null) {
                $validated['room_id'] = (int) $targetWall->room_id;
            }
        }

        $assetId = $validated['design_asset_id'] ?? null;
        if ($assetId !== null && !$map->digitalDesigns()->whereKey($assetId)->where('category', 'door')->exists()) {
            return response()->json(['success' => false, 'message' => 'Model pintu tidak ditemukan pada galeri denah ini.'], 422);
        }

        $values = array_intersect_key($validated, array_flip([
            'room_id', 'wall_id', 'x1', 'y1', 'x2', 'y2', 'type', 'side', 'swing', 'design', 'design_asset_id',
        ]));
        if (array_key_exists('design_asset_id', $validated) && $assetId !== null && !array_key_exists('design', $values)) {
            $values['design'] = 'standard';
        }

        $x1 = array_key_exists('x1', $values) ? (float) $values['x1'] : (float) $opening->x1;
        $y1 = array_key_exists('y1', $values) ? (float) $values['y1'] : (float) $opening->y1;
        $x2 = array_key_exists('x2', $values) ? (float) $values['x2'] : (float) $opening->x2;
        $y2 = array_key_exists('y2', $values) ? (float) $values['y2'] : (float) $opening->y2;

        if (isset($values['x1']) || isset($values['y1']) || isset($values['x2']) || isset($values['y2'])) {
            $values['x'] = round(($x1 + $x2) / 2, 4);
            $values['y'] = round(($y1 + $y2) / 2, 4);
            $values['width'] = round(max(0.25, abs($x2 - $x1)), 4);
            $values['height'] = round(max(0.25, abs($y2 - $y1)), 4);
        }

        $editorHistorySaved = DB::transaction(function () use ($opening, $values, $map, $editorHistory): ?bool {
            if ($values) $opening->forceFill($values)->save();
            if ($editorHistory === null) return null;
            $saved = app(\App\Support\DigitalMapEditorHistoryStore::class)->persist($map, (int) auth()->id(), $editorHistory);
            if (!$saved) throw new \RuntimeException('Riwayat Undo/Redo tidak tersedia; perubahan Opening dibatalkan.');
            return true;
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Pintu/bukaan berhasil diperbarui.',
            'opening' => $opening->fresh(),
            'editor_history_saved' => $editorHistorySaved,
        ]);
    }

    private function clampCoordinate(mixed $value, float $maximum): ?float
    {
        if (!is_numeric($value)) {
            return null;
        }

        return round(max(0, min($maximum, (float) $value)), 4);
    }
}
