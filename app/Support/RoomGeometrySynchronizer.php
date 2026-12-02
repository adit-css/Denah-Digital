<?php

namespace App\Support;

use App\Models\Door;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;
use App\Models\Map;

/**
 * Keeps geometry attached to a Room in sync when its bounds or floor change.
 * Room/AI coordinates use 0-100; MapElement coordinates use a 1200x700 SVG.
 */
class RoomGeometrySynchronizer
{
    private const CANVAS_WIDTH = 1200.0;
    private const CANVAS_HEIGHT = 700.0;

    /**
     * @param array{x:int|float,y:int|float,width:int|float,height:int|float} $newGeometry
     * @return array{ai_walls:int,map_walls:int,map_elements:int,openings:int,doors:int}
     */
    public function transform(Room $room, array $newGeometry, ?string $newFloor = null, bool $fastRoomEdit = false): array
    {
        $old = [
            'x' => (float) $room->x,
            'y' => (float) $room->y,
            'width' => (float) $room->width,
            'height' => (float) $room->height,
        ];

        $new = [
            'x' => (float) $newGeometry['x'],
            'y' => (float) $newGeometry['y'],
            'width' => (float) $newGeometry['width'],
            'height' => (float) $newGeometry['height'],
        ];

        $floor = is_string($newFloor) && trim($newFloor) !== ''
            ? trim($newFloor)
            : (($room->floor ?: 'Lantai 1'));

        // Jalur normal (mis. halaman Rooms/AI) boleh menjalankan resolver
        // seluruh denah untuk memperbaiki relasi lama. Saat drag di Digital Map,
        // relasi sudah disiapkan saat halaman dibuka; mengulang resolver dan
        // binder seluruh denah pada setiap pointerup membuat Undo/Redo terasa
        // lambat, terutama pada denah dengan banyak Wall dan fasilitas.
        $map = null;
        if (!$fastRoomEdit) {
            $map = Map::query()->findOrFail($room->map_id);
            app(RoomAuxiliaryElementBinder::class)->bindForMap($map);

            // Whole-area sports artwork (Lapangan Upacara/Basket) is a separate
            // facility MapElement. Repair a previously detached artwork against
            // its canonical Room bounds before calculating this drag's transform.
            $this->alignRoomArtworkToRooms($map);

            $roomsForWallBinding = $map->rooms()->orderBy('id')->get();
            $wallOwnershipResolver = app(RoomWallOwnershipResolver::class);
            $map->mapElements()
                ->where('type', 'wall')
                ->orderBy('id')
                ->get()
                ->each(function (MapElement $wallElement) use ($map, $roomsForWallBinding, $wallOwnershipResolver): void {
                    // Metadata AI lebih akurat daripada geometri untuk dinding
                    // perimeter bersama: room:<id>:<side> menunjuk pemiliknya.
                    $owner = $wallOwnershipResolver->resolveMapElementOwner($wallElement, $map, $roomsForWallBinding);
                    if ($owner && (int) ($wallElement->room_id ?? 0) !== (int) $owner->id) {
                        $wallElement->forceFill([
                            'room_id' => $owner->id,
                            'floor' => $owner->floor ?: 'Lantai 1',
                        ])->save();
                    } elseif ($owner && (string) $wallElement->floor !== (string) ($owner->floor ?: 'Lantai 1')) {
                        $wallElement->forceFill(['floor' => $owner->floor ?: 'Lantai 1'])->save();
                    }
                });
        }

        $roomElement = $room->mapElements()
            ->where('map_id', $room->map_id)
            ->where('type', 'room')
            ->first();

        $roomElementBounds = $roomElement && $this->hasValidBounds([
            'x' => $roomElement->x,
            'y' => $roomElement->y,
            'width' => $roomElement->width,
            'height' => $roomElement->height,
        ])
            ? [
                'x' => (float) $roomElement->x,
                'y' => (float) $roomElement->y,
                'width' => (float) $roomElement->width,
                'height' => (float) $roomElement->height,
            ]
            : null;
        $resolvedOldCanvas = app(RoomAuxiliaryElementBinder::class)->roomCanvasBounds($room);
        $oldCanvas = $roomElementBounds
            ?? ($this->hasValidBounds($resolvedOldCanvas ?? []) ? $resolvedOldCanvas : $this->toCanvasBounds($old));

        // A number of imported Rooms have null x/y/width/height in the `rooms`
        // table, although their saved Digital Map rectangle and walls are valid.
        // The fast drag endpoint previously cast null to zero, marked the old
        // normalized bounds invalid, and therefore skipped the canonical Wall,
        // Door, and Opening tables. Only the artwork/map mirror moved. Derive
        // the old normalized rectangle from the exact geometry visible on the
        // canvas so every canonical source record transforms in the same save.
        if (!$this->hasValidBounds($old) && $this->hasValidBounds($oldCanvas)) {
            $old = [
                'x' => $oldCanvas['x'] * (100.0 / self::CANVAS_WIDTH),
                'y' => $oldCanvas['y'] * (100.0 / self::CANVAS_HEIGHT),
                'width' => $oldCanvas['width'] * (100.0 / self::CANVAS_WIDTH),
                'height' => $oldCanvas['height'] * (100.0 / self::CANVAS_HEIGHT),
            ];
        }

        $newCanvas = $this->toCanvasBounds($new);

        $canTransformNormalized = $this->hasValidBounds($old) && $this->hasValidBounds($new);
        $canTransformCanvas = $this->hasValidBounds($oldCanvas) && $this->hasValidBounds($newCanvas);
        $aiWallCount = 0;
        $mapWallCount = 0;
        $mapElementCount = 0;
        $openingCount = 0;
        $doorCount = 0;

        if ($canTransformNormalized) {
            $scaleX = $new['width'] / $old['width'];
            $scaleY = $new['height'] / $old['height'];

            $aiWalls = Wall::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->get();

            foreach ($aiWalls as $wall) {
                $wall->forceFill([
                    'x1' => $this->mapAxis((float) $wall->x1, $old['x'], $old['width'], $new['x'], $new['width']),
                    'y1' => $this->mapAxis((float) $wall->y1, $old['y'], $old['height'], $new['y'], $new['height']),
                    'x2' => $this->mapAxis((float) $wall->x2, $old['x'], $old['width'], $new['x'], $new['width']),
                    'y2' => $this->mapAxis((float) $wall->y2, $old['y'], $old['height'], $new['y'], $new['height']),
                ])->save();
                $aiWallCount++;
            }

            // Door memakai koordinat garis normalized. Lebarnya ikut skala garis.
            $doors = Door::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->get();

            foreach ($doors as $door) {
                $oldX1 = (float) $door->x1;
                $oldY1 = (float) $door->y1;
                $oldX2 = (float) $door->x2;
                $oldY2 = (float) $door->y2;
                $newX1 = $this->mapAxis($oldX1, $old['x'], $old['width'], $new['x'], $new['width']);
                $newY1 = $this->mapAxis($oldY1, $old['y'], $old['height'], $new['y'], $new['height']);
                $newX2 = $this->mapAxis($oldX2, $old['x'], $old['width'], $new['x'], $new['width']);
                $newY2 = $this->mapAxis($oldY2, $old['y'], $old['height'], $new['y'], $new['height']);

                $doorChanges = [
                    'x1' => $newX1,
                    'y1' => $newY1,
                    'x2' => $newX2,
                    'y2' => $newY2,
                ];
                if ($door->width !== null) {
                    $oldLength = hypot($oldX2 - $oldX1, $oldY2 - $oldY1);
                    $newLength = hypot($newX2 - $newX1, $newY2 - $newY1);
                    if ($oldLength > 0.000001) {
                        $doorChanges['width'] = round((float) $door->width * ($newLength / $oldLength), 4);
                    }
                }

                $door->forceFill($doorChanges)->save();
                $doorCount++;
            }

            // Opening punya pusat/ukuran dan endpoint. Sinkronkan keduanya
            // agar renderer lama dan renderer berbasis garis memakai posisi sama.
            // Opening dapat terikat langsung ke Room melalui room_id, atau
            // secara struktural melalui wall_id. Ambil kedua jalur relasi supaya
            // Opening tetap menempel pada Wall ketika Room dipindahkan/di-resize.
            $roomWallIds = Wall::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $openingsQuery = Opening::query()->where('map_id', $room->map_id);
            $openingsQuery->where(function ($query) use ($room, $roomWallIds): void {
                $query->where('room_id', $room->id);
                if ($roomWallIds !== []) {
                    $query->orWhereIn('wall_id', $roomWallIds);
                }
            });
            $openings = $openingsQuery->get();

            foreach ($openings as $opening) {
                $openingChanges = [
                    'x' => $this->mapAxis((float) $opening->x, $old['x'], $old['width'], $new['x'], $new['width']),
                    'y' => $this->mapAxis((float) $opening->y, $old['y'], $old['height'], $new['y'], $new['height']),
                    'width' => (float) $opening->width * $scaleX,
                    'height' => (float) $opening->height * $scaleY,
                ];

                $endpointValues = [$opening->x1, $opening->y1, $opening->x2, $opening->y2];
                if (!in_array(null, $endpointValues, true)
                    && count(array_filter($endpointValues, 'is_numeric')) === 4) {
                    $openingChanges += [
                        'x1' => $this->mapAxis((float) $opening->x1, $old['x'], $old['width'], $new['x'], $new['width']),
                        'y1' => $this->mapAxis((float) $opening->y1, $old['y'], $old['height'], $new['y'], $new['height']),
                        'x2' => $this->mapAxis((float) $opening->x2, $old['x'], $old['width'], $new['x'], $new['width']),
                        'y2' => $this->mapAxis((float) $opening->y2, $old['y'], $old['height'], $new['y'], $new['height']),
                    ];
                }

                $opening->forceFill($openingChanges)->save();
                $openingCount++;
            }
        }

        // Semua MapElement yang terikat ke Room ikut geometri dan floor Room,
        // bukan hanya Wall. Ini mencakup area/facility/corridor/stairs/label
        // yang menjadi desain hijau/visual di digitalmap.index dan welcome.
        $attachedElements = $room->mapElements()
            ->where('map_id', $room->map_id)
            ->where('type', '!=', 'room')
            ->orderBy('id')
            ->get();

        foreach ($attachedElements as $attachedElement) {
            // AI-managed MapElement walls are a mirror of the canonical `walls`
            // table. Do not independently scale a potentially stale copy here;
            // they are rebuilt from the transformed Wall coordinates below.
            if ($this->isManagedWallMirror($attachedElement) && !$fastRoomEdit) {
                continue;
            }

            $changes = ['floor' => $floor];

            if ($this->isRoomFillingArtwork($attachedElement)) {
                // These artwork types depict the complete sports area. Their
                // frame must exactly match the Room rectangle, including after
                // earlier saves left the two representations at different offsets.
                $changes += $newCanvas;
            } elseif ($canTransformCanvas) {
                $points = $this->transformPoints($attachedElement->points, $oldCanvas, $newCanvas);
                if ($points !== null) {
                    $changes['points'] = $points;
                } elseif ($this->hasValidBounds([
                    'x' => $attachedElement->x,
                    'y' => $attachedElement->y,
                    'width' => $attachedElement->width,
                    'height' => $attachedElement->height,
                ])) {
                    $changes += [
                        'x' => $this->mapAxis((float) $attachedElement->x, $oldCanvas['x'], $oldCanvas['width'], $newCanvas['x'], $newCanvas['width']),
                        'y' => $this->mapAxis((float) $attachedElement->y, $oldCanvas['y'], $oldCanvas['height'], $newCanvas['y'], $newCanvas['height']),
                        'width' => round((float) $attachedElement->width * ($newCanvas['width'] / $oldCanvas['width']), 4),
                        'height' => round((float) $attachedElement->height * ($newCanvas['height'] / $oldCanvas['height']), 4),
                    ];
                }
            }

            $attachedElement->forceFill($changes)->save();
            $mapElementCount++;
            if ($attachedElement->type === 'wall') {
                $mapWallCount++;
            }
        }

        // Simpan posisi/floor utama Room lebih dulu agar relasi yang dibaca ulang konsisten.
        $room->forceFill($new + ['floor' => $floor])->save();

        if ($roomElement) {
            $roomElement->forceFill($newCanvas + ['floor' => $floor, 'name' => $room->name])->save();
        }

        // Restore exact parity with the Rooms editor: its Wall layer is sourced
        // from `walls`, so every AI-managed Digital Map line must mirror those
        // coordinates rather than relying on an independent canvas transform.
        if (!$fastRoomEdit) {
            app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);
        }

        // Jalur cepat untuk drag/Undo/Redo tetap mentransformasi semua objek
        // yang sudah terikat pada Room, termasuk mirror AI Wall dan artwork
        // lapangan yang dipaksa tepat ke newCanvas di atas. Resolver seluruh
        // denah hanya diperlukan saat halaman dimuat atau penyuntingan non-editor.
        $attachedAfterSync = $fastRoomEdit
            ? $attachedElements
            : $room->mapElements()
                ->where('map_id', $room->map_id)
                ->where('type', '!=', 'room')
                ->get();
        $mapElementCount = $attachedAfterSync->count();
        $mapWallCount = $attachedAfterSync->where('type', 'wall')->count();

        return [
            'ai_walls' => $aiWallCount,
            'map_walls' => $mapWallCount,
            'map_elements' => $mapElementCount,
            'openings' => $openingCount,
            'doors' => $doorCount,
        ];
    }

    /**
     * Keep dedicated whole-room artwork exactly aligned with its owning Room.
     * Courts and Padmasana are stored as separate `facility` rows so their
     * design/rotation can be edited independently, but their outer frame
     * belongs to the Room bounds. Ordinary facilities and furniture preserve
     * their relative positions inside the Room.
     *
     * @return array{updated:int}
     */
    public function alignRoomArtworkToRooms(Map $map): array
    {
        $rooms = $map->rooms()
            ->with(['mapElements' => fn ($query) => $query
                ->where('map_id', $map->id)
                ->where('type', 'room')
                ->orderBy('id')])
            ->orderBy('id')
            ->get();
        $roomsById = $rooms->keyBy('id');
        $boundsResolver = app(RoomAuxiliaryElementBinder::class);
        $facilities = $map->mapElements()
            ->where('type', 'facility')
            ->orderBy('id')
            ->get();
        $updated = 0;

        foreach ($facilities as $facility) {
            if (!$this->isRoomFillingArtwork($facility)) {
                continue;
            }

            // Exact unique Room name is stronger than a stale imported room_id.
            // This repairs TAMAN ANGGREK which was previously attached to
            // LAPANGAN UPACARA. Duplicate names (e.g. two POS SATPAM) are never
            // inferred here and continue using their explicit room_id.
            $name = $this->normalizeArtworkName((string) ($facility->name ?? ''));
            $namedMatches = $name === '' ? collect() : $rooms->filter(function (Room $candidate) use ($name): bool {
                return $this->normalizeArtworkName((string) $candidate->name) === $name
                    || $this->normalizeArtworkName((string) ($candidate->code ?? '')) === $name;
            });
            $room = $namedMatches->count() === 1
                ? $namedMatches->first()
                : ($facility->room_id !== null ? $roomsById->get((int) $facility->room_id) : null);

            if (!$room) continue;

            // Resolve from the Room rectangle, normalized Room data, or the
            // rectangle enclosed by its own Wall segments. This supports older
            // Rooms which never received a type=room MapElement.
            $bounds = $boundsResolver->roomCanvasBounds($room);
            if (!$bounds || !$this->hasValidBounds($bounds)) continue;

            $facility->forceFill($bounds + [
                'room_id' => $room->id,
                'floor' => $room->floor ?: 'Lantai 1',
            ]);
            if ($facility->isDirty()) {
                $facility->save();
                $updated++;
            }
            continue;
        }

        return ['updated' => $updated];
    }

    public function isRoomFillingArtwork(MapElement $element): bool
    {
        if ($element->type !== 'facility') {
            return false;
        }

        $design = $this->normalizeArtworkName((string) data_get($element->metadata, 'design', ''));
        $name = $this->normalizeArtworkName((string) ($element->name ?? ''));

        // Padmasana is also drawn as one artwork over its owning Room. Older
        // imports contain a duplicate facility row without metadata.design,
        // so use its unambiguous normalized name as a safe fallback.
        return in_array($design, ['field', 'basketball', 'padmasana', 'gardenpond'], true)
            || $name === 'padmasana'
            || $name === 'tamananggrek';
    }

    private function normalizeArtworkName(string $value): string
    {
        $value = preg_replace('/[^\\pL\\pN]+/u', '', trim($value)) ?? '';
        return mb_strtolower($value, 'UTF-8');
    }

    /**
     * Repair old Digital Map Room rectangles that drifted away from the Room
     * records. The Rooms editor is canonical; attached manual artwork is
     * proportionally moved from the old canvas bounds to the canonical bounds.
     * AI-managed wall mirrors are skipped here and rebuilt from `walls` by the
     * AiWallMapElementSynchronizer immediately after this method is called.
     *
     * @return array{updated_rooms:int,updated_elements:int}
     */
    public function alignDigitalRoomElementsToRooms(Map $map): array
    {
        $rooms = $map->rooms()->with(['mapElements' => function ($query) use ($map): void {
            $query->where('map_id', $map->id)->where('type', 'room')->orderBy('id');
        }])->orderBy('id')->get();

        $updatedRooms = 0;
        $updatedElements = 0;
        $boundsResolver = app(RoomAuxiliaryElementBinder::class);

        foreach ($rooms as $room) {
            /** @var MapElement|null $roomElement */
            $roomElement = $room->mapElements->first();
            $resolvedCanvas = $boundsResolver->roomCanvasBounds($room);
            $normalizedRoomBounds = $this->toCanvasBounds([
                'x' => (float) $room->x,
                'y' => (float) $room->y,
                'width' => (float) $room->width,
                'height' => (float) $room->height,
            ]);
            $hasNormalizedRoomBounds = $this->hasValidBounds($normalizedRoomBounds);
            $newCanvas = $hasNormalizedRoomBounds ? $normalizedRoomBounds : $resolvedCanvas;

            if (!$this->hasValidBounds($newCanvas)) continue;

            // Rooms imported from the old plan can have Walls and a facility
            // but no Room rectangle. Create a real editable parent rectangle
            // from the canonical Room bounds so dragging its artwork always
            // moves the Room, not just the independent facility graphic.
            if (!$roomElement) {
                $roomElement = MapElement::create([
                    'map_id' => $map->id,
                    'room_id' => $room->id,
                    'type' => 'room',
                    'name' => $room->name,
                    'floor' => $room->floor ?: 'Lantai 1',
                    'x' => $newCanvas['x'],
                    'y' => $newCanvas['y'],
                    'width' => $newCanvas['width'],
                    'height' => $newCanvas['height'],
                    'fill' => '#c9f6dc',
                    'stroke' => '#209b61',
                    'stroke_width' => 2,
                    'z_index' => 0,
                    'metadata' => ['design' => 'default', 'auto_room_mirror' => true],
                ]);
                $room->setRelation('mapElements', collect([$roomElement]));
                $updatedRooms++;
            }

            $oldCanvas = $this->hasValidBounds([
                'x' => $roomElement->x,
                'y' => $roomElement->y,
                'width' => $roomElement->width,
                'height' => $roomElement->height,
            ])
                ? [
                    'x' => (float) $roomElement->x,
                    'y' => (float) $roomElement->y,
                    'width' => (float) $roomElement->width,
                    'height' => (float) $roomElement->height,
                ]
                : ($resolvedCanvas ?: $newCanvas);

            $geometryChanged = !$this->hasValidBounds($oldCanvas)
                || abs($oldCanvas['x'] - $newCanvas['x']) > 0.0001
                || abs($oldCanvas['y'] - $newCanvas['y']) > 0.0001
                || abs($oldCanvas['width'] - $newCanvas['width']) > 0.0001
                || abs($oldCanvas['height'] - $newCanvas['height']) > 0.0001;
            $targetFloor = $room->floor ?: 'Lantai 1';
            $roomElementChanged = $geometryChanged
                || (string) $roomElement->floor !== (string) $targetFloor
                || (string) $roomElement->name !== (string) $room->name;

            if (!$roomElementChanged) {
                continue;
            }

            if ($roomElementChanged) {
                $attachedElements = $room->mapElements()
                    ->where('map_id', $room->map_id)
                    ->where('type', '!=', 'room')
                    ->orderBy('id')
                    ->get();

                foreach ($attachedElements as $attachedElement) {
                    if ($this->isManagedWallMirror($attachedElement)) {
                        continue;
                    }

                    $changes = ['floor' => $targetFloor];
                    $points = $geometryChanged && $this->hasValidBounds($oldCanvas)
                        ? $this->transformPoints($attachedElement->points, $oldCanvas, $newCanvas)
                        : null;
                    if ($points !== null) {
                        $changes['points'] = $points;
                    } elseif ($geometryChanged && $this->hasValidBounds($oldCanvas) && $this->hasValidBounds([
                        'x' => $attachedElement->x,
                        'y' => $attachedElement->y,
                        'width' => $attachedElement->width,
                        'height' => $attachedElement->height,
                    ])) {
                        $changes += [
                            'x' => $this->mapAxis((float) $attachedElement->x, $oldCanvas['x'], $oldCanvas['width'], $newCanvas['x'], $newCanvas['width']),
                            'y' => $this->mapAxis((float) $attachedElement->y, $oldCanvas['y'], $oldCanvas['height'], $newCanvas['y'], $newCanvas['height']),
                            'width' => round((float) $attachedElement->width * ($newCanvas['width'] / $oldCanvas['width']), 4),
                            'height' => round((float) $attachedElement->height * ($newCanvas['height'] / $oldCanvas['height']), 4),
                        ];
                    }

                    $attachedElement->forceFill($changes);
                    if ($attachedElement->isDirty()) {
                        $attachedElement->save();
                        $updatedElements++;
                    }
                }
            }

            $roomElement->forceFill($newCanvas + [
                'floor' => $targetFloor,
                'name' => $room->name,
            ]);
            if ($roomElement->isDirty()) {
                $roomElement->save();
                $updatedRooms++;
            }
        }

        // Repair whole-room artwork even when the Room rectangle itself was
        // already synchronized. Older builds only ran this while a Room was
        // being edited, leaving detached field/court artwork misplaced on both
        // the visitor page and the Digital Map editor.
        $this->alignRoomArtworkToRooms($map);

        return [
            'updated_rooms' => $updatedRooms,
            'updated_elements' => $updatedElements,
        ];
    }

    private function isManagedWallMirror(MapElement $element): bool
    {
        if ($element->type !== 'wall') {
            return false;
        }

        $managed = data_get($element->metadata, 'ai_wall_managed');
        $wallId = data_get($element->metadata, 'ai_wall_id');
        $hasSourceIdentity = is_numeric($wallId) && (int) $wallId > 0
            || (is_string(data_get($element->metadata, 'ai_wall_sync_key'))
                && trim((string) data_get($element->metadata, 'ai_wall_sync_key')) !== '');

        return ($managed === true || $managed === 1 || $managed === '1') && $hasSourceIdentity;
    }

    private function hasValidBounds(array $bounds): bool
    {
        return is_numeric($bounds['x'] ?? null)
            && is_numeric($bounds['y'] ?? null)
            && is_numeric($bounds['width'] ?? null)
            && is_numeric($bounds['height'] ?? null)
            && (float) $bounds['width'] > 0
            && (float) $bounds['height'] > 0;
    }

    private function toCanvasBounds(array $bounds): array
    {
        return [
            'x' => $bounds['x'] * (self::CANVAS_WIDTH / 100),
            'y' => $bounds['y'] * (self::CANVAS_HEIGHT / 100),
            'width' => $bounds['width'] * (self::CANVAS_WIDTH / 100),
            'height' => $bounds['height'] * (self::CANVAS_HEIGHT / 100),
        ];
    }

    private function mapAxis(float $value, float $oldOrigin, float $oldSize, float $newOrigin, float $newSize): float
    {
        if (abs($oldSize) < 0.000001) {
            return $value;
        }

        $relative = ($value - $oldOrigin) / $oldSize;

        return round($newOrigin + ($relative * $newSize), 4);
    }

    private function transformPoints(mixed $points, array $oldBounds, array $newBounds): ?array
    {
        if (!is_array($points) || count($points) < 2 || !$this->hasValidBounds($oldBounds) || !$this->hasValidBounds($newBounds)) {
            return null;
        }

        $transformed = [];
        foreach ($points as $point) {
            if (!is_array($point) || !isset($point[0], $point[1]) || !is_numeric($point[0]) || !is_numeric($point[1])) {
                return null;
            }

            $transformed[] = [
                $this->mapAxis((float) $point[0], $oldBounds['x'], $oldBounds['width'], $newBounds['x'], $newBounds['width']),
                $this->mapAxis((float) $point[1], $oldBounds['y'], $oldBounds['height'], $newBounds['y'], $newBounds['height']),
            ];
        }

        return $transformed;
    }
}
