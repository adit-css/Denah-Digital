<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('digital_map_designs') && !Schema::hasColumn('digital_map_designs', 'category')) {
            Schema::table('digital_map_designs', function (Blueprint $table) {
                $table->string('category', 20)->default('room')->index();
            });
        }

        if (Schema::hasTable('doors') && !Schema::hasColumn('doors', 'design')) {
            Schema::table('doors', function (Blueprint $table) {
                $table->string('design', 30)->default('standard');
            });
        }

        if (Schema::hasTable('doors') && Schema::hasTable('digital_map_designs') && !Schema::hasColumn('doors', 'design_asset_id')) {
            Schema::table('doors', function (Blueprint $table) {
                $table->foreignId('design_asset_id')->nullable()->constrained('digital_map_designs')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('doors', 'design_asset_id')) {
            Schema::table('doors', function (Blueprint $table) {
                $table->dropConstrainedForeignId('design_asset_id');
            });
        }
        if (Schema::hasColumn('doors', 'design')) {
            Schema::table('doors', function (Blueprint $table) {
                $table->dropColumn('design');
            });
        }
        if (Schema::hasColumn('digital_map_designs', 'category')) {
            Schema::table('digital_map_designs', function (Blueprint $table) {
                $table->dropIndex(['category']);
                $table->dropColumn('category');
            });
        }
    }
};
