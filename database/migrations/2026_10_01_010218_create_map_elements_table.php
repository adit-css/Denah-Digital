<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('map_elements', function (Blueprint $table) {
            $table->id();

            // Denah yang memiliki elemen ini
            $table->foreignId('map_id')
                ->constrained('maps')
                ->cascadeOnDelete();

            // Bisa terhubung ke room lama
            // NULL = elemen bukan ruangan, misalnya dinding, pintu, tangga, dll.
            $table->foreignId('room_id')
                ->nullable()
                ->constrained('rooms')
                ->nullOnDelete();

            // Jenis elemen digital
            // room, wall, door, corridor, stairs, facility, label, dll.
            $table->string('type', 50);

            // Nama elemen
            $table->string('name')->nullable();

            // Posisi / ukuran dalam koordinat SVG
            $table->decimal('x', 10, 4)->nullable();
            $table->decimal('y', 10, 4)->nullable();
            $table->decimal('width', 10, 4)->nullable();
            $table->decimal('height', 10, 4)->nullable();

            // Untuk polygon / garis / bentuk bebas
            $table->json('points')->nullable();

            // Rotasi elemen
            $table->decimal('rotation', 10, 4)->default(0);

            // Tampilan SVG
            $table->string('fill')->nullable();
            $table->string('stroke')->nullable();
            $table->decimal('stroke_width', 10, 4)->nullable();

            // Urutan layer
            $table->integer('z_index')->default(0);

            // Data tambahan jika nanti diperlukan
            $table->json('metadata')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('map_elements');
    }
};