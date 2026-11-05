<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('openings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('map_id')
                ->constrained('maps')
                ->cascadeOnDelete();

            $table->foreignId('room_id')
                ->nullable()
                ->constrained('rooms')
                ->nullOnDelete();

            $table->foreignId('wall_id')
                ->nullable()
                ->constrained('walls')
                ->nullOnDelete();

            /*
            * Posisi opening menggunakan koordinat 0–100
            * mengikuti sistem koordinat wall.
            */
            $table->decimal('x', 8, 4);
            $table->decimal('y', 8, 4);

            /*
            * Ukuran opening.
            */
            $table->decimal('width', 8, 4)->default(2);
            $table->decimal('height', 8, 4)->default(2);

            /*
            * door   = pintu
            * opening = bukaan biasa
            * gate   = gerbang
            */
            $table->string('type')->default('door');

            /*
            * Arah / orientasi:
            * top, right, bottom, left
            */
            $table->string('side')->nullable();

            /*
            * Arah bukaan pintu:
            * in, out, both, none
            */
            $table->string('swing')->nullable();

            $table->decimal('confidence', 5, 2)->nullable();

            $table->text('reason')->nullable();

            /*
            * Batch AI supaya hasil AI bisa dilacak.
            */
            $table->uuid('ai_batch_id')
                ->nullable()
                ->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('openings');
    }
};
