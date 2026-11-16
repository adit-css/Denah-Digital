<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('maps') && !Schema::hasColumn('maps', 'digital_design_settings')) {
            Schema::table('maps', function (Blueprint $table) {
                $table->json('digital_design_settings')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('maps') && Schema::hasColumn('maps', 'digital_design_settings')) {
            Schema::table('maps', function (Blueprint $table) {
                $table->dropColumn('digital_design_settings');
            });
        }
    }
};
