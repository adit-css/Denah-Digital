<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Repair legacy `openings` tables that predate the width/height columns.
     * Fresh installations already have these columns, so this migration is
     * intentionally idempotent and only adds what is missing.
     */
    public function up(): void
    {
        if (!Schema::hasTable('openings')) {
            return;
        }

        $needsWidth = !Schema::hasColumn('openings', 'width');
        $needsHeight = !Schema::hasColumn('openings', 'height');

        if (!$needsWidth && !$needsHeight) {
            return;
        }

        Schema::table('openings', function (Blueprint $table) use ($needsWidth, $needsHeight): void {
            // Match the original create_openings_table migration defaults.
            // New AI/editor saves provide explicit values for both columns.
            if ($needsWidth) {
                $table->decimal('width', 8, 4)->default(2);
            }

            if ($needsHeight) {
                $table->decimal('height', 8, 4)->default(2);
            }
        });
    }

    public function down(): void
    {
        // Keep these compatibility columns on rollback. Existing installations
        // may have had them before this migration, and dropping them could
        // break saved Opening records or the current editor.
    }
};
