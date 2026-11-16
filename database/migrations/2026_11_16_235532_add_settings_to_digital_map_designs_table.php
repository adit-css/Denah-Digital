<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('digital_map_designs') && !Schema::hasColumn('digital_map_designs', 'settings')) {
            Schema::table('digital_map_designs', function (Blueprint $table) {
                $table->json('settings')->nullable()->after('mime_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('digital_map_designs') && Schema::hasColumn('digital_map_designs', 'settings')) {
            Schema::table('digital_map_designs', function (Blueprint $table) {
                $table->dropColumn('settings');
            });
        }
    }
};
