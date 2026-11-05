<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doors', function (Blueprint $table) {
            $table->id();

            // Denah tempat door berada
            $table->foreignId('map_id')
                ->constrained('maps')
                ->cascadeOnDelete();

            // Ruangan yang memiliki / terhubung dengan door
            $table->foreignId('room_id')
                ->nullable()
                ->constrained('rooms')
                ->nullOnDelete();

            // Batch AI jika nantinya door dideteksi AI
            $table->uuid('ai_batch_id')
                ->nullable()
                ->index();

            // Koordinat normalized 0–100
            $table->decimal('x1', 8, 4);
            $table->decimal('y1', 8, 4);
            $table->decimal('x2', 8, 4);
            $table->decimal('y2', 8, 4);

            // Jenis akses
            // door, gate, opening
            $table->string('type')->default('door');

            // Arah / sisi door
            // top, right, bottom, left, custom
            $table->string('side')->nullable();

            // Lebar relatif door
            $table->decimal('width', 8, 4)->nullable();

            // Confidence jika berasal dari AI
            $table->decimal('confidence', 5, 2)->nullable();

            // Keterangan AI / manual
            $table->text('reason')->nullable();

            // Apakah dibuat manual oleh admin
            $table->boolean('is_manual')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doors');
    }
};