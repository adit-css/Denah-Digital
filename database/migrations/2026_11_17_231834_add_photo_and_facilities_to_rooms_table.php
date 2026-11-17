<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rooms')) {
            return;
        }

        $addPhotoPath = !Schema::hasColumn('rooms', 'photo_path');
        $addFacilities = !Schema::hasColumn('rooms', 'facilities');

        if (!$addPhotoPath && !$addFacilities) {
            return;
        }

        Schema::table('rooms', function (Blueprint $table) use ($addPhotoPath, $addFacilities) {
            if ($addPhotoPath) {
                $table->string('photo_path')->nullable()->after('description');
            }

            if ($addFacilities) {
                $table->json('facilities')->nullable()->after('photo_path');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('rooms')) {
            return;
        }

        $dropFacilities = Schema::hasColumn('rooms', 'facilities');
        $dropPhotoPath = Schema::hasColumn('rooms', 'photo_path');

        if (!$dropFacilities && !$dropPhotoPath) {
            return;
        }

        Schema::table('rooms', function (Blueprint $table) use ($dropFacilities, $dropPhotoPath) {
            if ($dropFacilities) {
                $table->dropColumn('facilities');
            }

            if ($dropPhotoPath) {
                $table->dropColumn('photo_path');
            }
        });
    }
};
