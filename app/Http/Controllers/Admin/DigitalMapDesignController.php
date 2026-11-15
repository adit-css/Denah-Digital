<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\MapElement;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DigitalMapDesignController extends Controller
{
    public function store(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'design_file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
        ]);

        $file = $validated['design_file'];
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = Str::uuid()->toString() . '.' . $extension;
        $path = $file->storeAs('digital-map-designs/' . $map->id, $filename, 'public');

        if (!$path) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan file desain.',
            ], 500);
        }

        $design = $map->digitalDesigns()->create([
            'name' => trim($validated['name'] ?? '') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?: 'image/png',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Desain berhasil diunggah.',
            'design' => [
                'id' => $design->id,
                'name' => $design->name,
                'url' => Storage::disk('public')->url($design->path),
                'mime_type' => $design->mime_type,
            ],
        ], 201);
    }

    /**
     * Terapkan desain/rotasi ke banyak Room dalam satu transaksi.
     * Target Room lama akan dibuatkan MapElement digital bila belum ada.
     */
    public function apply(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'targets' => ['required', 'array', 'min:1', 'max:100'],
            'targets.*.type' => ['required', 'in:room,map_element'],
            'targets.*.id' => ['required', 'integer', 'min:1'],
            'targets.*.x' => ['nullable', 'numeric', 'min:0', 'max:1200'],
            'targets.*.y' => ['nullable', 'numeric', 'min:0', 'max:700'],
            'targets.*.width' => ['nullable', 'numeric', 'gt:0', 'max:1200'],
            'targets.*.height' => ['nullable', 'numeric', 'gt:0', 'max:700'],
            'design' => ['sometimes', 'string', 'max:100'],
            'design_asset_id' => ['sometimes', 'nullable', 'integer'],
            'rotation_delta' => ['sometimes', 'numeric', 'between:-360,360'],
        ]);

        if (!array_key_exists('design', $validated)
            && !array_key_exists('design_asset_id', $validated)
            && !array_key_exists('rotation_delta', $validated)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada perubahan desain atau rotasi yang diminta.',
            ], 422);
        }

        $assetId = $validated['design_asset_id'] ?? null;
        if ($assetId !== null) {
            $assetExists = $map->digitalDesigns()
                ->whereKey($assetId)
                ->where('category', 'room')
                ->exists();

            if (!$assetExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Desain ruangan tidak ditemukan pada galeri denah ini.',
                ], 422);
            }
        }

        // Resolve + validate every target before writing anything.
        $resolved = [];
        $seen = [];
        foreach ($validated['targets'] as $target) {
            $key = $target['type'] . ':' . (int) $target['id'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            if ($target['type'] === 'room') {
                $room = $map->rooms()->whereKey($target['id'])->first();
                if (!$room) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Room #' . $target['id'] . ' tidak ditemukan pada denah ini.',
                    ], 422);
                }

                $element = $map->mapElements()
                    ->where('type', 'room')
                    ->where('room_id', $room->id)
                    ->first();

                if (!$element) {
                    $x = $target['x'] ?? (is_numeric($room->x) ? ((float) $room->x / 100) * 1200 : null);
                    $y = $target['y'] ?? (is_numeric($room->y) ? ((float) $room->y / 100) * 700 : null);
                    $width = $target['width'] ?? (is_numeric($room->width) ? ((float) $room->width / 100) * 1200 : null);
                    $height = $target['height'] ?? (is_numeric($room->height) ? ((float) $room->height / 100) * 700 : null);

                    if (!is_numeric($x) || !is_numeric($y) || !is_numeric($width) || !is_numeric($height)
                        || (float) $width <= 0 || (float) $height <= 0) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Geometri Room ' . $room->name . ' tidak lengkap. Simpan/atur posisi Room terlebih dahulu.',
                        ], 422);
                    }

                    $element = new MapElement([
                        'map_id' => $map->id,
                        'room_id' => $room->id,
                        'type' => 'room',
                        'name' => $room->name,
                        'floor' => $room->floor ?: 'Lantai 1',
                        'x' => (float) $x,
                        'y' => (float) $y,
                        'width' => (float) $width,
                        'height' => (float) $height,
                    ]);
                    $element->setAttribute('map_id', $map->id);
                    $element->setAttribute('room_id', $room->id);
                    $element->setAttribute('type', 'room');
                    $element->setAttribute('name', $room->name);
                    $element->setAttribute('floor', $room->floor ?: 'Lantai 1');
                    $element->setAttribute('x', (float) $x);
                    $element->setAttribute('y', (float) $y);
                    $element->setAttribute('width', (float) $width);
                    $element->setAttribute('height', (float) $height);
                }

                $resolved[] = ['key' => $key, 'label' => $room->name, 'element' => $element, 'is_new' => !$element->exists];
                continue;
            }

            $element = $map->mapElements()->whereKey($target['id'])->first();
            if (!$element || !in_array($element->type, ['room', 'facility'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Elemen #' . $target['id'] . ' bukan Room/fasilitas yang bisa diberi desain.',
                ], 422);
            }
            $resolved[] = [
                'key' => $key,
                'label' => $element->room?->name ?: ($element->name ?: ('Elemen #' . $element->id)),
                'element' => $element,
                'is_new' => false,
            ];
        }

        if (!$resolved) {
            return response()->json(['success' => false, 'message' => 'Tidak ada Room/fasilitas yang valid untuk diperbarui.'], 422);
        }

        $updatedLabels = DB::transaction(function () use ($resolved, $validated, $assetId) {
            $labels = [];
            foreach ($resolved as $item) {
                /** @var MapElement $element */
                $element = $item['element'];
                $metadata = is_array($element->metadata) ? $element->metadata : [];

                if (array_key_exists('design', $validated)) {
                    $metadata['design'] = $assetId !== null ? 'default' : $validated['design'];
                    if ($assetId === null) {
                        unset($metadata['design_asset_id']);
                    }
                }
                if (array_key_exists('design_asset_id', $validated)) {
                    if ($assetId === null) {
                        unset($metadata['design_asset_id']);
                    } else {
                        $metadata['design_asset_id'] = (int) $assetId;
                        $metadata['design'] = 'default';
                    }
                }
                if (array_key_exists('rotation_delta', $validated)) {
                    $current = (float) ($metadata['design_rotation'] ?? 0);
                    $metadata['design_rotation'] = fmod($current + (float) $validated['rotation_delta'] + 360, 360);
                }

                $element->metadata = $metadata;
                $element->save();
                $labels[] = $item['label'];
            }
            return $labels;
        });

        return response()->json([
            'success' => true,
            'updated' => count($updatedLabels),
            'received' => count($resolved),
            'labels' => $updatedLabels,
            'message' => count($updatedLabels) . ' dari ' . count($resolved) . ' Room/fasilitas berhasil diperbarui.',
        ]);
    }

    public function update(Request $request, Map $map, \App\Models\DigitalMapDesign $design): JsonResponse
    {
        if ((int) $design->map_id !== (int) $map->id) {
            return response()->json(['success' => false, 'message' => 'Desain bukan milik denah ini.'], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'design_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
        ]);

        $oldPath = $design->path;
        if ($request->hasFile('design_file')) {
            $newPath = $request->file('design_file')->store('digital-map-designs/' . $map->id, 'public');
            if (!$newPath) {
                return response()->json(['success' => false, 'message' => 'Gambar pengganti gagal disimpan.'], 500);
            }
            $design->path = $newPath;
            $design->mime_type = $request->file('design_file')->getMimeType() ?: 'image/png';
        }

        $design->name = trim($validated['name']);
        $design->save();

        if ($request->hasFile('design_file') && $oldPath && $oldPath !== $design->path) {
            Storage::disk('public')->delete($oldPath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Desain berhasil diperbarui.',
            'design' => [
                'id' => $design->id,
                'name' => $design->name,
                'url' => Storage::disk('public')->url($design->path),
                'mime_type' => $design->mime_type,
                'category' => $design->category ?? 'room',
            ],
        ]);
    }
}
