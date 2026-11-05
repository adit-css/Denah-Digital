<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('walls', function (Blueprint $table) {
            $table->id();

            /*
             * Wall selalu milik sebuah map.
             */
            $table->foreignId('map_id')
                ->constrained('maps')
                ->cascadeOnDelete();

            /*
             * Wall boleh terkait dengan room tertentu.
             *
             * Nullable karena nantinya bisa ada:
             * - wall koridor
             * - wall bangunan
             * - wall area umum
             */
            $table->foreignId('room_id')
                ->nullable()
                ->constrained('rooms')
                ->nullOnDelete();

            /*
             * ID batch analisis AI.
             *
             * Satu proses AI Wall Analysis
             * akan mempunyai satu batch ID.
             */
            $table->uuid('ai_batch_id')
                ->nullable()
                ->index();

            /*
             * Koordinat menggunakan persen 0-100.
             *
             * Contoh:
             *
             * x1 = 20
             * y1 = 30
             * x2 = 40
             * y2 = 30
             *
             * berarti wall horizontal dari
             * (20%,30%) ke (40%,30%).
             */
            $table->decimal('x1', 8, 4);
            $table->decimal('y1', 8, 4);

            $table->decimal('x2', 8, 4);
            $table->decimal('y2', 8, 4);

            /*
             * Jenis wall.
             *
             * Contoh:
             * outer
             * inner
             * corridor
             * building
             */
            $table->string('type')->default('room');

            /*
             * Sisi wall jika AI bisa mengidentifikasinya.
             *
             * Contoh:
             * top
             * right
             * bottom
             * left
             * custom
             */
            $table->string('side')->nullable();

            /*
             * Confidence dari AI.
             */
            $table->decimal('confidence', 5, 2)
                ->nullable();

            /*
             * Alasan / catatan AI.
             */
            $table->text('reason')
                ->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('walls');
    }
};