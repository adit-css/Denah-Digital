<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();

            $table->foreignId('map_id')
                ->constrained('maps')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('code')->nullable();

            $table->string('floor')->nullable();
            $table->string('function')->nullable();

            $table->integer('capacity')->nullable();

            // Posisi hotspot pada peta (%)
            $table->decimal('x', 8, 4)->nullable();
            $table->decimal('y', 8, 4)->nullable();
            $table->decimal('width', 8, 4)->nullable();
            $table->decimal('height', 8, 4)->nullable();

            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};