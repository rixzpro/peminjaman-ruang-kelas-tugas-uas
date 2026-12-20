<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Penutupan ruang (pemeliharaan, ujian, kegiatan kampus) juga memotong ketersediaan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_blackouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason', 40)->default('pemeliharaan');
            $table->timestamps();

            $table->index(['room_id', 'date']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE room_blackouts
            ADD CONSTRAINT blackouts_no_overlap
            EXCLUDE USING gist (
                room_id WITH =,
                tsrange((date + start_time), (date + end_time)) WITH &&
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE room_blackouts DROP CONSTRAINT IF EXISTS blackouts_no_overlap');
        Schema::dropIfExists('room_blackouts');
    }
};