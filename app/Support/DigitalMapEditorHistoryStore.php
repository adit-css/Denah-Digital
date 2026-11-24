<?php

namespace App\Support;

use App\Models\Map;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Validates and stores Digital Map editor history.
 *
 * Geometry controllers may receive `editor_history` and persist it inside the
 * same database transaction as the geometry mutation. This keeps an Undo
 * entry from getting ahead of (or behind) the actual saved Room coordinates.
 */
class DigitalMapEditorHistoryStore
{
    public function validateOptional(Request $request): ?array
    {
        if (!$request->exists('editor_history')) {
            return null;
        }

        $validated = $request->validate([
            'editor_history' => ['required', 'array'],
            'editor_history.entries' => ['required', 'array', 'max:50'],
            'editor_history.entries.*' => ['required', 'array'],
            'editor_history.index' => ['required', 'integer', 'min:-1'],
        ]);

        $history = $validated['editor_history'];
        $entries = array_values($history['entries']);
        $index = (int) $history['index'];

        if ($index >= count($entries)) {
            throw ValidationException::withMessages([
                'editor_history.index' => 'Posisi riwayat Undo/Redo tidak valid.',
            ]);
        }

        return ['entries' => $entries, 'index' => $index];
    }

    public function persist(Map $map, int $userId, array $history): bool
    {
        // A missing migration must not roll back an otherwise valid geometry save.
        if (!Schema::hasTable('digital_map_editor_states')) {
            return false;
        }
        $entries = array_values($history['entries'] ?? []);
        $index = (int) ($history['index'] ?? -1);

        if (count($entries) > 50 || $index < -1 || $index >= count($entries)) {
            throw ValidationException::withMessages([
                'editor_history' => 'Riwayat Undo/Redo tidak valid.',
            ]);
        }

        $now = now();
        DB::table('digital_map_editor_states')->updateOrInsert(
            ['map_id' => $map->id, 'user_id' => $userId],
            [
                'history_entries' => json_encode($entries, JSON_THROW_ON_ERROR),
                'history_index' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return true;
    }
}
