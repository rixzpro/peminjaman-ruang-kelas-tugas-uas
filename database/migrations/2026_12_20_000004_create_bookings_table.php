<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Peminjaman ruang. Kunci pencegahan bentrok ada di CONSTRAINT basis data,
 * bukan di controller: dua pengajuan disetujui untuk slot yang sama tidak bisa
 * dua-duanya tersimpan walau lolos validasi aplikasi karena dikirim bersamaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('purpose', 180);
            $table->string('activity_type', 40)->default('akademik');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('menunggu');   // menunggu | disetujui | ditolak | dibatalkan
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'date']);
            $table->index(['user_id', 'status']);
        });

        // btree_gist dibutuhkan supaya kolom sama (room_id) bisa digabung dengan
        // rentang waktu di satu indeks EXCLUDE.
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement(<<<'SQL'
            ALTER TABLE bookings
            ADD CONSTRAINT bookings_no_overlap
            EXCLUDE USING gist (
                room_id WITH =,
                tsrange((date + start_time), (date + end_time)) WITH &&
            ) WHERE (status = 'disetujui')
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_no_overlap');
        Schema::dropIfExists('bookings');
    }
};