<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rooms') && !Schema::hasColumn('rooms', 'label_visible')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->boolean('label_visible')->default(true);
            });
        }

        if (Schema::hasTable('openings')) {
            Schema::table('openings', function (Blueprint $table) {
                if (!Schema::hasColumn('openings', 'x1')) $table->decimal('x1', 8, 4)->nullable();
                if (!Schema::hasColumn('openings', 'y1')) $table->decimal('y1', 8, 4)->nullable();
                if (!Schema::hasColumn('openings', 'x2')) $table->decimal('x2', 8, 4)->nullable();
                if (!Schema::hasColumn('openings', 'y2')) $table->decimal('y2', 8, 4)->nullable();
                if (!Schema::hasColumn('openings', 'design')) $table->string('design', 32)->default('standard');
            });
        }

        if (Schema::hasTable('openings') && Schema::hasTable('digital_map_designs') && !Schema::hasColumn('openings', 'design_asset_id')) {
            Schema::table('openings', function (Blueprint $table) {
                $table->foreignId('design_asset_id')->nullable()->constrained('digital_map_designs')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('openings', 'design_asset_id')) {
            Schema::table('openings', function (Blueprint $table) {
                $table->dropConstrainedForeignId('design_asset_id');
            });
        }

        if (Schema::hasTable('openings')) {
            Schema::table('openings', function (Blueprint $table) {
                foreach (['x1', 'y1', 'x2', 'y2', 'design'] as $column) {
                    if (Schema::hasColumn('openings', $column)) $table->dropColumn($column);
                }
            });
        }

        if (Schema::hasColumn('rooms', 'label_visible')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->dropColumn('label_visible');
            });
        }
    }
};
