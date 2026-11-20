<?php

namespace App\Support;

use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use Illuminate\Support\Collection;

/**
 * Automatically attaches decorative/area MapElements to a Room only when
 * containment or a strong, unique geometric overlap identifies one owner.
 * Ambiguous/shared/outdoor geometry remains unowned.
 */
class RoomAuxiliaryElementBinder
{
    private const BINDABLE_TYPES = ['room', 'area', 'facility', 'corridor', 'stairs', 'label', 'door'];
    private const CONTAINMENT_TOLERANCE = 2.0; // SVG units on a 1200x700 canvas.

    /**
     * @return array{bound:int,by_type:array<string,int>,ambiguous:int,unmatched:int}
     */
    public function bindForMap(Map $map): array
    {
        $rooms = $map->rooms()
            ->with(['mapElements' => fn ($query) => $query->where('type', 'room')->orderBy('id')])
            ->orderBy('id')
            ->get();

        // Periksa juga elemen yang sudah punya room_id. Patch sebelumnya hanya
        // mengikat elemen NULL, sehingga elemen lama yang terikat ke Room keliru
        // tidak pernah dikoreksi meskipun geometri sekarang menunjuk Room lain.
        $elements = $map->mapElements()
            ->whereIn('type', self::BINDABLE_TYPES)
            ->orderBy('id')
            ->get();

        $bound = 0;
        $ambiguous = 0;
        $unmatched = 0;
        $byType = [];

        foreach ($elements as $element) {
            $elementBounds = $this->elementBounds($element);
            if ($elementBounds === null) {
                $unmatched++;
                continue;
            }

            $owners = [];

            foreach ($rooms as $room) {
                $roomBounds = $this->roomCanvasBounds($room);
                if ($roomBounds === null) {
                    continue;
                }

                $nameMatch = $this->matchesRoomName($element, $room);
                $geometryContained = $this->isContained($elementBounds, $roomBounds);
                $geometryNear = in_array($element->type, ['facility', 'label', 'stairs'], true)
                    && $this->isNearRoom($elementBounds, $roomBounds);
                $geometryMatch = $element->type === 'room'
                    ? $this->isSameRect($elementBounds, $roomBounds)
                    : ($geometryContained || $geometryNear);

                // Nama/kode boleh membantu elemen yang sedikit melampaui tepi
                // Room, tetapi tetap wajib punya overlap dan jarak pusat yang
                // masuk akal. Nama yang sama saja tidak pernah cukup.
                $namedNearRoom = $nameMatch && $this->isNearRoom($elementBounds, $roomBounds);

                if ($geometryMatch || $namedNearRoom) {
                    $owners[] = $room;
                }
            }

            if (count($owners) > 1) {
                // Bila relasi saat ini masih termasuk kandidat geometri yang
                // cocok, pertahankan. Jika tidak, jangan menebak pemilik baru.
                $currentIsCandidate = $element->room_id !== null
                    && collect($owners)->contains(fn (Room $candidate) => (int) $candidate->id === (int) $element->room_id);
                if ($currentIsCandidate) {
                    continue;
                }
                $ambiguous++;
                continue;
            }

            if (count($owners) === 0) {
                // Jangan memutus relasi yang sudah ada hanya karena bentuk
                // elemen sengaja sedikit keluar dari kotak Room.
                if ($element->room_id === null) {
                    $unmatched++;
                }
                continue;
            }

            /** @var Room $owner */
            $owner = $owners[0];
            $ownerId = (int) $owner->id;
            $floor = $owner->floor ?: 'Lantai 1';
            if ((int) ($element->room_id ?? 0) !== $ownerId || (string) $element->floor !== $floor) {
                $element->forceFill([
                    'room_id' => $ownerId,
                    'floor' => $floor,
                ])->save();
                $bound++;
                $byType[$element->type] = ($byType[$element->type] ?? 0) + 1;
            }
        }

        return [
            'bound' => $bound,
            'by_type' => $byType,
            'ambiguous' => $ambiguous,
            'unmatched' => $unmatched,
        ];
    }

    /** @return array{x:float,y:float,width:float,height:float}|null */
    public function roomCanvasBounds(Room $room): ?array
    {
        $roomElement = $room->mapElements
            ->first(fn (MapElement $element) => $element->type === 'room'
                && $this->validRect($element->x, $element->y, $element->width, $element->height));

        if ($roomElement) {
            return [
                'x' => (float) $roomElement->x,
                'y' => (float) $roomElement->y,
                'width' => (float) $roomElement->width,
                'height' => (float) $roomElement->height,
            ];
        }

        if (!$this->validRect($room->x, $room->y, $room->width, $room->height)) {
            return null;
        }

        return [
            'x' => (float) $room->x * 12.0,
            'y' => (float) $room->y * 7.0,
            'width' => (float) $room->width * 12.0,
            'height' => (float) $room->height * 7.0,
        ];
    }

    /** @return array{x:float,y:float,width:float,height:float}|null */
    private function elementBounds(MapElement $element): ?array
    {
        if ($this->validRect($element->x, $element->y, $element->width, $element->height)) {
            return [
                'x' => (float) $element->x,
                'y' => (float) $element->y,
                'width' => (float) $element->width,
                'height' => (float) $element->height,
            ];
        }

        if (!is_array($element->points) || count($element->points) < 3) {
            return null;
        }

        $xs = [];
        $ys = [];
        foreach ($element->points as $point) {
            if (!is_array($point) || !isset($point[0], $point[1])
                || !is_numeric($point[0]) || !is_numeric($point[1])) {
                return null;
            }
            $xs[] = (float) $point[0];
            $ys[] = (float) $point[1];
        }

        $minX = min($xs);
        $maxX = max($xs);
        $minY = min($ys);
        $maxY = max($ys);
        if ($maxX - $minX <= 0.01 || $maxY - $minY <= 0.01) {
            return null;
        }

        return ['x' => $minX, 'y' => $minY, 'width' => $maxX - $minX, 'height' => $maxY - $minY];
    }


    private function matchesRoomName(MapElement $element, Room $room): bool
    {
        $elementName = $this->normalizeName((string) ($element->name ?? ''));
        if ($elementName === '') {
            return false;
        }

        $roomNames = [
            $this->normalizeName((string) ($room->name ?? '')),
            $this->normalizeName((string) ($room->code ?? '')),
        ];

        return in_array($elementName, array_filter($roomNames), true);
    }

    private function normalizeName(string $value): string
    {
        return mb_strtolower(preg_replace('/[^\pL\pN]+/u', '', trim($value)) ?? '', 'UTF-8');
    }

    private function isNearRoom(array $element, array $room): bool
    {
        $elementCenterX = $element['x'] + ($element['width'] / 2);
        $elementCenterY = $element['y'] + ($element['height'] / 2);
        $roomCenterX = $room['x'] + ($room['width'] / 2);
        $roomCenterY = $room['y'] + ($room['height'] / 2);
        $centerDistance = hypot($elementCenterX - $roomCenterX, $elementCenterY - $roomCenterY);

        $intersectionWidth = max(0.0, min($element['x'] + $element['width'], $room['x'] + $room['width']) - max($element['x'], $room['x']));
        $intersectionHeight = max(0.0, min($element['y'] + $element['height'], $room['y'] + $room['height']) - max($element['y'], $room['y']));
        $elementArea = max(0.001, $element['width'] * $element['height']);
        $overlapRatio = ($intersectionWidth * $intersectionHeight) / $elementArea;
        $centerTolerance = max(12.0, min(30.0, min($room['width'], $room['height']) * 0.35));

        return $overlapRatio >= 0.35 && $centerDistance <= $centerTolerance;
    }

    private function isSameRect(array $a, array $b): bool
    {
        $tol = 4.0;
        return abs($a['x'] - $b['x']) <= $tol
            && abs($a['y'] - $b['y']) <= $tol
            && abs($a['width'] - $b['width']) <= $tol
            && abs($a['height'] - $b['height']) <= $tol;
    }

    private function isContained(array $element, array $room, ?float $tolerance = null): bool
    {
        $tol = $tolerance ?? self::CONTAINMENT_TOLERANCE;

        return $element['x'] >= $room['x'] - $tol
            && $element['y'] >= $room['y'] - $tol
            && ($element['x'] + $element['width']) <= ($room['x'] + $room['width'] + $tol)
            && ($element['y'] + $element['height']) <= ($room['y'] + $room['height'] + $tol);
    }

    private function validRect(mixed $x, mixed $y, mixed $width, mixed $height): bool
    {
        return is_numeric($x) && is_numeric($y) && is_numeric($width) && is_numeric($height)
            && (float) $width > 0 && (float) $height > 0;
    }
}
