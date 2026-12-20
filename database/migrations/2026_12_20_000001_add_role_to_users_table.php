<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah peran dan program studi ke tabel users.
 *
 * Pengunjung tidak punya akun sama sekali; peran di sini hanya untuk yang login:
 * mahasiswa (mengajukan), pengelola (memutuskan), admin (impor jadwal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('mahasiswa')->after('email');
            $table->string('prodi', 100)->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'prodi']);
        });
    }
};