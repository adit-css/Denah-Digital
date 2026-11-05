<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maps', function (Blueprint $table) {
            if (!Schema::hasColumn('maps', 'digital_background_style')) {
                $table->string('digital_background_style', 30)->default('plain');
            }

            if (!Schema::hasColumn('maps', 'digital_background_image')) {
                $table->string('digital_background_image')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('maps', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('maps', 'digital_background_style')) $columns[] = 'digital_background_style';
            if (Schema::hasColumn('maps', 'digital_background_image')) $columns[] = 'digital_background_image';
            if ($columns) $table->dropColumn($columns);
        });
    }
};
