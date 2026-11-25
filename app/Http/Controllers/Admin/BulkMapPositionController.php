<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Models\Map;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;
use App\Support\AiWallMapElementSynchronizer;
use App\Support\DigitalMapCanvasSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BulkMapPositionController extends Controller
{
    /**
     * Geser beberapa Room, Wall, Opening, dan Door dalam satu transaksi.
     * Nilai delta memakai satuan koordinat Room ternormalisasi pada basis 1200x700; batas mengikuti ukuran bidang denah aktif.
     */
    public function update(Request $request, Map $map): JsonResponse
    {
        $bounds = DigitalMapCanvasSettings::normalizedBounds($map);
        $maxX = $bounds['max_x'];
        $maxY = $bounds['max_y'];

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:2', 'max:200'],
            'items.*.type' => ['required', 'string', 'in:room,wall,opening,door'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'delta.x' => ['required', 'numeric', 'min:-' . $maxX, 'max:' . $maxX],
            'delta.y' => ['required', 'numeric', 'min:-' . $maxY, 'max:' . $maxY],
        ]);

        $items = collect($validated['items'])
            ->unique(fn (array $item) => $item['type'] . ':' . $item['id'])
            ->values();

        if ($items->count() < 2) {
            throw ValidationException::withMessages([
                'items' => ['Pilih minimal dua objek untuk menggunakan geser bersama.'],
            ]);
        }

        $dx = (float) $validated['delta']['x'];
        $dy = (float) $validated['delta']['y'];
        $moved = ['room' => 0, 'wall' => 0, 'opening' => 0, 'door' => 0];

        $openingHasEndpoints = Schema::hasColumn('openings', 'x1')
            && Schema::hasColumn('openings', 'y1')
            && Schema::hasColumn('openings', 'x2')
            && Schema::hasColumn('openings', 'y2');
        $openingHasCenter = Schema::hasColumn('openings', 'x')
            && Schema::hasColumn('openings', 'y');

        DB::transaction(function () use (
            $map,
            $items,
            $dx,
            $dy,
            $openingHasEndpoints,
            $openingHasCenter,
            &$moved,
            $maxX,
            $maxY
        ): void {
            $models = [
                'room' => Room::class,
                'wall' => Wall::class,
                'opening' => Opening::class,
                'door' => Door::class,
            ];

            foreach ($items as $item) {
                $type = $item['type'];
                $model = $models[$type];

                $record = $model::query()
                    ->where('map_id', $map->id)
                    ->whereKey((int) $item['id'])
                    ->lockForUpdate()
                    ->first();

                if (!$record) {
                    throw ValidationException::withMessages([
                        'items' => ["Objek {$type} #{$item['id']} tidak ditemukan pada denah ini. Muat ulang halaman lalu coba lagi."],
                    ]);
                }

                if ($type === 'room') {
                    $x = $this->coordinate($record->x, 'Room tidak memiliki koordinat X.');
                    $y = $this->coordinate($record->y, 'Room tidak memiliki koordinat Y.');
                    $width = (float) $record->width;
                    $height = (float) $record->height;
                    $newX = $x + $dx;
                    $newY = $y + $dy;

                    $this->assertInside($newX, $maxX, 'Room melewati batas kiri/kanan denah.');
                    $this->assertInside($newY, $maxY, 'Room melewati batas atas/bawah denah.');
                    if ($newX + $width > $maxX + 0.0001 || $newY + $height > $maxY + 0.0001) {
                        throw ValidationException::withMessages([
                            'delta' => ['Geseran dibatalkan karena sebagian objek akan keluar dari denah.'],
                        ]);
                    }

                    $record->forceFill([
                        'x' => round($newX, 4),
                        'y' => round($newY, 4),
                    ])->save();
                } elseif ($type === 'opening' && !$openingHasEndpoints) {
                    if (!$openingHasCenter) {
                        throw ValidationException::withMessages([
                            'items' => ['Struktur tabel openings tidak memiliki koordinat yang dapat diperbarui.'],
                        ]);
                    }

                    $newX = $this->coordinate($record->x, 'Opening tidak memiliki koordinat X.') + $dx;
                    $newY = $this->coordinate($record->y, 'Opening tidak memiliki koordinat Y.') + $dy;
                    $this->assertInside($newX, $maxX, 'Opening akan keluar dari denah.');
                    $this->assertInside($newY, $maxY, 'Opening akan keluar dari denah.');

                    $record->forceFill([
                        'x' => round($newX, 4),
                        'y' => round($newY, 4),
                    ])->save();
                } else {
                    $x1 = $this->coordinate($record->x1, ucfirst($type) . ' tidak memiliki koordinat X1.') + $dx;
                    $y1 = $this->coordinate($record->y1, ucfirst($type) . ' tidak memiliki koordinat Y1.') + $dy;
                    $x2 = $this->coordinate($record->x2, ucfirst($type) . ' tidak memiliki koordinat X2.') + $dx;
                    $y2 = $this->coordinate($record->y2, ucfirst($type) . ' tidak memiliki koordinat Y2.') + $dy;

                    $this->assertInside($x1, $maxX, ucfirst($type) . ' akan keluar dari denah.');
                    $this->assertInside($x2, $maxX, ucfirst($type) . ' akan keluar dari denah.');
                    $this->assertInside($y1, $maxY, ucfirst($type) . ' akan keluar dari denah.');
                    $this->assertInside($y2, $maxY, ucfirst($type) . ' akan keluar dari denah.');

                    $record->forceFill([
                        'x1' => round($x1, 4),
                        'y1' => round($y1, 4),
                        'x2' => round($x2, 4),
                        'y2' => round($y2, 4),
                    ])->save();
                }

                $moved[$type]++;
            }
        }, 3);

        if ($moved['wall'] > 0) {
            app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);
        }

        return response()->json([
            'success' => true,
            'message' => array_sum($moved) . ' objek berhasil digeser.',
            'moved' => $moved,
            'delta' => [
                'x' => round($dx, 4),
                'y' => round($dy, 4),
            ],
        ]);
    }

    private function coordinate(mixed $value, string $message): float
    {
        if (!is_numeric($value)) {
            throw ValidationException::withMessages(['items' => [$message]]);
        }

        return (float) $value;
    }

    private function assertInside(float $value, float $maximum, string $message): void
    {
        if ($value < -0.0001 || $value > $maximum + 0.0001) {
            throw ValidationException::withMessages(['delta' => [$message]]);
        }
    }
}
