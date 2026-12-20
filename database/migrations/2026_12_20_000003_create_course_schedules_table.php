<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jadwal kuliah tetap: sumber "terisi" yang tidak dibuat oleh aplikasi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('course_code', 20);
            $table->string('course_name', 120);
            $table->string('lecturer', 120)->nullable();
            $table->unsignedTinyInteger('day_of_week');          // 1 = Senin ... 7 = Minggu
            $table->time('start_time');
            $table->time('end_time');
            $table->string('semester', 20)->default('2026-1');
            $table->string('source', 20)->default('manual');     // baak | manual
            $table->timestamps();

            $table->index(['room_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_schedules');
    }
};