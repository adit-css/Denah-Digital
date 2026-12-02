<?php

namespace App\Support;

use App\Models\Map;
use App\Models\Room;

class RoomIdentityFields
{
    /** Return the union of identity labels used by Rooms on this Map. */
    public function keysForMap(Map $map): array
    {
        $fields = [];
        $rooms = $map->rooms()->get(['id', 'custom_fields']);

        foreach ($rooms as $room) {
            $customFields = is_array($room->custom_fields) ? $room->custom_fields : [];
            foreach ($customFields as $label => $_value) {
                $label = trim((string) $label);
                if ($label !== '' && !$this->hasLabel($fields, $label)) {
                    $fields[$label] = '';
                }
            }
        }

        return $fields;
    }

    /**
     * Ensure every identity label supplied by a Room form exists on all Rooms
     * of the Map. Existing values are kept; only missing cells become blank.
     */
    public function propagateFieldsToAllRooms(Map $map, array $sourceFields): void
    {
        $labels = [];
        foreach (array_keys($sourceFields) as $label) {
            $label = trim((string) $label);
            if ($label !== '' && !$this->hasLabel($labels, $label)) {
                $labels[$label] = '';
            }
        }
        if (!$labels) return;

        $rooms = $map->rooms()->orderBy('id')->get(['id', 'custom_fields']);
        foreach ($rooms as $room) {
            $fields = is_array($room->custom_fields) ? $room->custom_fields : [];
            $changed = false;
            foreach (array_keys($labels) as $label) {
                if (!$this->hasLabel($fields, $label)) {
                    $fields[$label] = '';
                    $changed = true;
                }
            }
            if ($changed) {
                $room->forceFill(['custom_fields' => array_slice($fields, 0, 30, true)])->save();
            }
        }
    }

    /** Keep every shared identity key when a Room is created or edited. */
    public function mergeDefaults(Map $map, array $customFields): array
    {
        $result = $customFields;
        foreach ($this->keysForMap($map) as $label => $_emptyValue) {
            if (!$this->hasLabel($result, $label)) {
                $result[$label] = '';
            }
        }

        return array_slice($result, 0, 30, true);
    }

    public function hasLabel(array $fields, string $label): bool
    {
        $needle = mb_strtolower(trim($label));
        foreach (array_keys($fields) as $existing) {
            if (mb_strtolower(trim((string) $existing)) === $needle) return true;
        }
        return false;
    }
}
