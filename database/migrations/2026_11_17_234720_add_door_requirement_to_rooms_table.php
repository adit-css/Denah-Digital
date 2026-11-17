<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rooms') && !Schema::hasColumn('rooms', 'requires_door')) {
            Schema::table('rooms', function (Blueprint $table) {
                // null = automatic classification; true/false = admin override.
                $table->boolean('requires_door')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rooms') && Schema::hasColumn('rooms', 'requires_door')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->dropColumn('requires_door');
            });
        }
    }
};
