<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('openings')) {
            return;
        }

        Schema::table('openings', function (Blueprint $table): void {
            // Older local databases may already have endpoint coordinates but
            // are missing the center coordinates expected by Opening::create().
            if (!Schema::hasColumn('openings', 'x')) {
                $table->decimal('x', 8, 4)->nullable();
            }
            if (!Schema::hasColumn('openings', 'y')) {
                $table->decimal('y', 8, 4)->nullable();
            }
        });

        if (Schema::hasColumn('openings', 'x1') && Schema::hasColumn('openings', 'x2')) {
            DB::table('openings')
                ->whereNull('x')
                ->whereNotNull('x1')
                ->whereNotNull('x2')
                ->update(['x' => DB::raw('(x1 + x2) / 2')]);
        }

        if (Schema::hasColumn('openings', 'y1') && Schema::hasColumn('openings', 'y2')) {
            DB::table('openings')
                ->whereNull('y')
                ->whereNotNull('y1')
                ->whereNotNull('y2')
                ->update(['y' => DB::raw('(y1 + y2) / 2')]);
        }
    }

    public function down(): void
    {
        // Intentionally keep x/y. The original create_openings migration also
        // defines these columns on fresh databases, so dropping them here could
        // break a database whose initial schema already contained them.
    }
};
