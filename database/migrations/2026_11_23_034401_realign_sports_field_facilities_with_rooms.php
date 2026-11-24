<?php

use App\Models\MapElement;
use App\Models\Room;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * A sports-field facility represents the full visual footprint of its
     * attached Room. Older records could drift independently, so align them
     * once using the canonical Room coordinates (0-100 -> 1200x700 SVG).
     */
    public function up(): void
    {
        MapElement::query()
            ->where('type', 'facility')
            ->whereNotNull('room_id')
            ->orderBy('id')
            ->get()
            ->each(function (MapElement $element): void {
                if (!in_array(strtolower((string) data_get($element->metadata, 'design')), ['field', 'basketball'], true)) {
                    return;
                }

                $room = Room::query()
                    ->where('map_id', $element->map_id)
                    ->whereKey($element->room_id)
                    ->first();

                if (!$room) {
                    return;
                }

                $roomGeometry = [
                    'x' => (float) $room->x,
                    'y' => (float) $room->y,
                    'width' => (float) $room->width,
                    'height' => (float) $room->height,
                ];

                if ($roomGeometry['width'] <= 0 || $roomGeometry['height'] <= 0) {
                    return;
                }

                $metadata = is_array($element->metadata) ? $element->metadata : [];
                // Ilustrasi lapangan harus mengikuti orientasi panjang Room.
                // Rotasi 90 derajat pada desain field membuat garis tengah dan
                // kotak gawang menyamping di dalam bidang Room yang portrait.
                $metadata['design_rotation'] = 0;

                $element->forceFill([
                    'x' => round($roomGeometry['x'] * 12, 4),
                    'y' => round($roomGeometry['y'] * 7, 4),
                    'width' => round($roomGeometry['width'] * 12, 4),
                    'height' => round($roomGeometry['height'] * 7, 4),
                    'floor' => $room->floor ?: 'Lantai 1',
                    'metadata' => $metadata,
                ])->save();
            });
    }

    /**
     * This is a corrective data migration. The old, detached coordinates are
     * intentionally not restored because doing so would reintroduce the bug.
     */
    public function down(): void
    {
        // Intentionally irreversible: sports-field artwork must remain aligned to its Room.
    }
};
