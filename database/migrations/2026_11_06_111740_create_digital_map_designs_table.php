<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_map_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_id')->constrained('maps')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('path');
            $table->string('mime_type', 100)->default('image/png');
            $table->timestamps();
        });

        Schema::table('doors', function (Blueprint $table) {
            if (!Schema::hasColumn('doors', 'design')) {
                $table->string('design', 32)->default('standard');
            }
        });

        Schema::table('openings', function (Blueprint $table) {
            if (!Schema::hasColumn('openings', 'design')) {
                $table->string('design', 32)->default('standard');
            }
        });
    }

    public function down(): void
    {
        Schema::table('openings', function (Blueprint $table) {
            if (Schema::hasColumn('openings', 'design')) {
                $table->dropColumn('design');
            }
        });

        Schema::table('doors', function (Blueprint $table) {
            if (Schema::hasColumn('doors', 'design')) {
                $table->dropColumn('design');
            }
        });

        Schema::dropIfExists('digital_map_designs');
    }
};
