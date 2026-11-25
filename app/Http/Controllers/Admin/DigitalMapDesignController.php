<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\MapElement;
use App\Support\DigitalMapCanvasSettings;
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
            'settings' => ['scale' => 1, 'offset_x' => 0, 'offset_y' => 0, 'rotation' => 0, 'opacity' => 1, 'fit' => 'cover'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Desain berhasil diunggah.',
            'design' => [
                'id' => $design->id,
                'name' => $design->name,
                'url' => Storage::disk('public')->url($design->path),
                'mime_type' => $design->mime_type,
                'settings' => $design->settings ?? ['scale' => 1, 'offset_x' => 0, 'offset_y' => 0, 'rotation' => 0, 'opacity' => 1, 'fit' => 'cover'],
            ],
        ], 201);
    }

    /**
     * Terapkan desain/rotasi ke banyak Room dalam satu transaksi.
     * Target Room lama akan dibuatkan MapElement digital bila belum ada.
     */
    public function apply(Request $request, Map $map): JsonResponse
    {
        $canvas = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = (float) $canvas['width'];
        $canvasHeight = (float) $canvas['height'];

        $builtinDesignKeys = [
            'basketball', 'field', 'wc', 'padmasana', 'tugu', 'parking', 'garden', 'canteen', 'classroom',
            'aula', 'laboratory', 'computer-lab', 'library', 'office', 'prayer-room', 'storage', 'clinic',
            'meeting-room', 'music-room', 'badminton-court', 'volleyball-court', 'futsal-court', 'science-lab',
            'language-lab', 'auditorium', 'security-post', 'canteen-kitchen', 'bicycle-parking', 'workshop',
            'lobby', 'cooperative', 'reception', 'canteen-seating', 'science-storage', 'changing-room',
            'playground', 'amphitheater', 'toilet-public', 'classroom-exam', 'canteen-counter',
            'motorcycle-parking', 'garden-courtyard', 'reading-lounge', 'science-practical', 'school-gate',
            'flag-field', 'staff-room', 'toilet-accessible', 'chemistry-lab', 'biology-lab', 'classroom-u-shape',
            'canteen-kiosk', 'bus-parking', 'tropical-garden', 'school-entrance', 'flag-ceremony',
            'multipurpose-hall', 'first-aid-room', 'library-study', 'art-room', 'drama-room', 'teacher-meeting',
            'toilet-stall', 'garden-pond', 'bike-shelter', 'bus-stop', 'basketball-training', 'ceremony-stage',
            'prayer-wash',
        ];

        $validated = $request->validate([
            'builtin_design_key' => ['sometimes', 'required', 'string', 'in:' . implode(',', $builtinDesignKeys)],
            'targets' => ['required_without:builtin_design_key', 'array', 'min:1', 'max:100'],
            'targets.*.type' => ['required', 'in:room,map_element'],
            'targets.*.id' => ['required', 'integer', 'min:1'],
            'targets.*.x' => ['nullable', 'numeric', 'min:0', 'max:' . $canvasWidth],
            'targets.*.y' => ['nullable', 'numeric', 'min:0', 'max:' . $canvasHeight],
            'targets.*.width' => ['nullable', 'numeric', 'gt:0', 'max:' . $canvasWidth],
            'targets.*.height' => ['nullable', 'numeric', 'gt:0', 'max:' . $canvasHeight],
            'design' => ['sometimes', 'string', 'max:100'],
            'design_asset_id' => ['sometimes', 'nullable', 'integer'],
            'rotation_delta' => ['sometimes', 'numeric', 'between:-360,360'],
            'design_transform' => ['sometimes', 'array'],
            'design_transform.scale' => ['required_with:design_transform', 'numeric', 'between:0.5,5'],
            'design_transform.offset_x' => ['required_with:design_transform', 'numeric', 'between:-100,100'],
            'design_transform.offset_y' => ['required_with:design_transform', 'numeric', 'between:-100,100'],
            'design_transform.opacity' => ['required_with:design_transform', 'numeric', 'between:0.15,1'],
            'design_transform.fit' => ['required_with:design_transform', 'in:cover,contain,stretch'],
            'design_transform.rotation' => ['required_with:design_transform', 'numeric', 'between:0,360'],
        ]);

        foreach (($validated['targets'] ?? []) as $index => $target) {
            if (isset($target['x'], $target['y'], $target['width'], $target['height'])
                && ((float) $target['x'] + (float) $target['width'] > $canvasWidth + 0.0001
                    || (float) $target['y'] + (float) $target['height'] > $canvasHeight + 0.0001)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "targets.{$index}.x" => ['Batas desain harus berada di dalam bidang denah.'],
                ]);
            }
        }

        // Desain bawaan adalah template bersama untuk satu denah, bukan crop
        // milik Room tertentu. Pengaturannya disimpan pada kolom JSON Map.
        if (array_key_exists('builtin_design_key', $validated)) {
            if (!isset($validated['design_transform'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengaturan tampilan desain bawaan tidak dikirim.',
                ], 422);
            }

            $settings = $validated['design_transform'];
            $mapSettings = is_array($map->digital_design_settings) ? $map->digital_design_settings : [];
            $mapSettings[$validated['builtin_design_key']] = [
                'scale' => (float) $settings['scale'],
                'offset_x' => (float) $settings['offset_x'],
                'offset_y' => (float) $settings['offset_y'],
                'rotation' => (float) $settings['rotation'],
                'opacity' => (float) $settings['opacity'],
                'fit' => $settings['fit'],
            ];

            $map->digital_design_settings = $mapSettings;
            $map->save();
            $map->refresh();
            $saved = data_get($map->digital_design_settings, $validated['builtin_design_key'], []);

            return response()->json([
                'success' => true,
                'scope' => 'map_builtin_design',
                'design_key' => $validated['builtin_design_key'],
                'updated' => 1,
                'received' => 1,
                'settings' => $saved,
                'message' => 'Pengaturan desain bawaan tersimpan untuk seluruh Room pada denah ini yang memakai desain tersebut.',
            ]);
        }

        if (!array_key_exists('design', $validated)
            && !array_key_exists('design_asset_id', $validated)
            && !array_key_exists('rotation_delta', $validated)
            && !array_key_exists('design_transform', $validated)) {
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
                if (array_key_exists('design_transform', $validated)) {
                    $transform = $validated['design_transform'];
                    $metadata['design_scale'] = (float) $transform['scale'];
                    $metadata['design_offset_x'] = (float) $transform['offset_x'];
                    $metadata['design_offset_y'] = (float) $transform['offset_y'];
                    $metadata['design_opacity'] = (float) $transform['opacity'];
                    $metadata['design_fit'] = $transform['fit'];
                    if (array_key_exists('rotation', $transform)) {
                        $metadata['design_rotation'] = (float) $transform['rotation'];
                    }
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
            'settings' => ['sometimes', 'array'],
            'settings.scale' => ['required_with:settings', 'numeric', 'between:0.5,5'],
            'settings.offset_x' => ['required_with:settings', 'numeric', 'between:-100,100'],
            'settings.offset_y' => ['required_with:settings', 'numeric', 'between:-100,100'],
            'settings.rotation' => ['required_with:settings', 'numeric', 'between:0,360'],
            'settings.opacity' => ['required_with:settings', 'numeric', 'between:0.15,1'],
            'settings.fit' => ['required_with:settings', 'in:cover,contain,stretch'],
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
        if (array_key_exists('settings', $validated)) {
            $design->settings = $validated['settings'];
        }
        $design->save();
        $design->refresh();
        $savedSettings = is_array($design->settings) ? $design->settings : [];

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
                'settings' => array_replace(['scale' => 1, 'offset_x' => 0, 'offset_y' => 0, 'rotation' => 0, 'opacity' => 1, 'fit' => 'cover'], $savedSettings),
            ],
        ]);
    }
}
