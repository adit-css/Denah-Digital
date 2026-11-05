
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('openings', function (Blueprint $table) {
            if (!Schema::hasColumn('openings', 'wall_id')) {
                $table->foreignId('wall_id')
                    ->nullable()
                    ->constrained('walls')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('openings', 'side')) {
                $table->string('side')->nullable();
            }

            if (!Schema::hasColumn('openings', 'ai_batch_id')) {
                $table->uuid('ai_batch_id')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('openings', function (Blueprint $table) {
            if (Schema::hasColumn('openings', 'wall_id')) {
                $table->dropForeign(['wall_id']);
                $table->dropColumn('wall_id');
            }

            if (Schema::hasColumn('openings', 'side')) {
                $table->dropColumn('side');
            }

            if (Schema::hasColumn('openings', 'ai_batch_id')) {
                $table->dropColumn('ai_batch_id');
            }
        });
    }
};
