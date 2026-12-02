<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rooms', 'custom_fields')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->json('custom_fields')->nullable()->after('facilities');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rooms', 'custom_fields')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->dropColumn('custom_fields');
            });
        }
    }
};
