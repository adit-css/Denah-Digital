<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Models\Map;
use App\Models\Opening;
use App\Models\Room;
use App\Support\RoomIdentityFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class RoomDoorMappingController extends Controller
{
    /**
     * Overview of room access coverage and existing Door/Opening records.
     * This screen maps existing geometry only; it does not invent coordinates.
     */
    public function index(Map $map)
    {
        $identityService = app(RoomIdentityFields::class);
        $sharedRoomIdentityFields = $identityService->keysForMap($map);
        $identityService->propagateFieldsToAllRooms($map, $sharedRoomIdentityFields);

        $rooms = $map->rooms()
            ->withCount([
                'doors as access_doors_count' => fn (Builder $query) => $query->whereIn('type', ['door', 'gate']),
                'doors as other_door_records_count' => fn (Builder $query) => $query->where('type', 'opening'),
                'openings as door_openings_count' => fn (Builder $query) => $query->whereIn('type', ['door', 'gate']),
                'openings as other_openings_count' => fn (Builder $query) => $query->where('type', 'opening'),
            ])
            ->orderBy('floor')
            ->orderBy('name')
            ->get();

        foreach ($rooms as $room) {
            $room->requires_door_effective = $this->effectiveDoorRequirement($room);
            $room->linked_door_count = (int) $room->access_doors_count + (int) $room->door_openings_count;
            $room->other_openings_total = (int) $room->other_door_records_count + (int) $room->other_openings_count;
            $room->is_door_covered = $room->linked_door_count > 0;
        }

        $doors = $map->doors()
            ->with('room')
            ->orderBy('id')
            ->get();

        $openings = $map->openings()
            ->with(['room', 'wall.room'])
            ->orderBy('id')
            ->get();

        $requiredRooms = $rooms->where('requires_door_effective', true);
        $summary = [
            'rooms' => $rooms->count(),
            'required' => $requiredRooms->count(),
            'covered' => $requiredRooms->where('is_door_covered', true)->count(),
            'missing' => $requiredRooms->where('is_door_covered', false)->count(),
            'not_required' => $rooms->where('requires_door_effective', false)->count(),
            'unassigned_doors' => $doors->whereNull('room_id')->count(),
            'unassigned_openings' => $openings->whereNull('room_id')->count(),
        ];

        $floors = $rooms->pluck('floor')
            ->filter(fn ($floor) => is_string($floor) && trim($floor) !== '')
            ->unique()
            ->sort()
            ->values();

        return view('admin.door-mapping.index', compact(
            'map',
            'rooms',
            'doors',
            'openings',
            'summary',
            'floors'
        ));
    }

    public function updateDoor(Request $request, Map $map, Door $door)
    {
        abort_unless((int) $door->map_id === (int) $map->id, 404);

        $validated = $request->validate([
            'room_id' => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')->where(fn ($query) => $query->where('map_id', $map->id)),
            ],
            'type' => ['required', 'in:door,gate,opening'],
        ]);

        $door->update([
            'room_id' => $validated['room_id'] ?? null,
            'type' => $validated['type'],
        ]);

        return redirect()
            ->route('admin.maps.door-mapping.index', $map)
            ->with('success', "Door #{$door->id} berhasil dihubungkan ke ruangan.");
    }

    public function updateOpening(Request $request, Map $map, Opening $opening)
    {
        abort_unless((int) $opening->map_id === (int) $map->id, 404);

        $validated = $request->validate([
            'room_id' => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')->where(fn ($query) => $query->where('map_id', $map->id)),
            ],
            'type' => ['required', 'in:door,gate,opening'],
        ]);

        $opening->update([
            'room_id' => $validated['room_id'] ?? null,
            'type' => $validated['type'],
        ]);

        return redirect()
            ->route('admin.maps.door-mapping.index', $map)
            ->with('success', "Opening #{$opening->id} berhasil dihubungkan ke ruangan.");
    }

    /** Update flexible identity attributes without changing Room geometry or Door requirements. */
    public function updateRoomIdentities(Request $request, Map $map, Room $room): RedirectResponse
    {
        if ((int) $room->map_id !== (int) $map->id) {
            abort(404);
        }

        $validated = $request->validate([
            'capacity' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'custom_fields' => ['nullable', 'string', 'max:12000'],
        ]);

        $input = $validated['custom_fields'] ?? null;
        $decoded = is_string($input) ? json_decode($input, true) : [];
        $fields = [];
        if (is_array($decoded)) {
            foreach ($decoded as $key => $value) {
                if (!is_scalar($key) || !is_scalar($value)) continue;
                $label = trim((string) $key);
                $text = trim((string) $value);
                if ($label === '') continue;
                $fields[mb_substr($label, 0, 80)] = mb_substr($text, 0, 500);
                if (count($fields) >= 30) break;
            }
        }

        $room->forceFill([
            'capacity' => $validated['capacity'] ?? null,
            'custom_fields' => app(RoomIdentityFields::class)->mergeDefaults($map, $fields),
        ])->save();
        app(RoomIdentityFields::class)->propagateFieldsToAllRooms(
            $map,
            is_array($room->custom_fields) ? $room->custom_fields : []
        );

        return redirect()
            ->route('admin.maps.door-mapping.index', $map)
            ->with('success', "Identitas tambahan {$room->name} berhasil diperbarui.");
    }

    public function updateRoomRequirement(Request $request, Map $map, Room $room)
    {
        abort_unless((int) $room->map_id === (int) $map->id, 404);

        $validated = $request->validate([
            'requires_door' => ['nullable', 'boolean'],
        ]);

        $room->update([
            'requires_door' => $validated['requires_door'] ?? null,
        ]);

        return redirect()
            ->route('admin.maps.door-mapping.index', $map)
            ->with('success', "Kebutuhan pintu untuk {$room->name} berhasil diperbarui.");
    }

    private function effectiveDoorRequirement(Room $room): bool
    {
        if ($room->requires_door !== null) {
            return (bool) $room->requires_door;
        }

        $description = mb_strtolower(implode(' ', array_filter([
            $room->name,
            $room->function,
        ])), 'UTF-8');

        // Outdoor spaces are excluded automatically, but the admin can override this.
        return !preg_match(
            '/lapangan|taman|parkir|padmasana|tugu|gerbang|bak sampah|halaman|upacara|basket|area terbuka|koridor/i',
            $description
        );
    }
}
