<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use Tests\TestCase;

/**
 * T4: dua pengajuan untuk ruang dan slot yang sama.
 *
 * Diuji dua lapis:
 * 1. Lapis basis data dengan DUA koneksi sungguhan, membuktikan constraint
 *    EXCLUDE menolak baris kedua walau keduanya lolos pemeriksaan aplikasi.
 * 2. Lapis HTTP, membuktikan pengguna mendapat pesan jelas, bukan galat 500.
 */
class ConcurrencyTest extends TestCase
{
    // DatabaseTruncation, bukan RefreshDatabase: RefreshDatabase membungkus tiap
    // uji dalam satu transaksi, sehingga koneksi kedua akan menunggu kunci dan
    // uji menggantung. Di sini koneksi kedua harus benar-benar terpisah.
    use DatabaseTruncation;

    public function test_constraint_basis_data_menolak_peminjaman_disetujui_yang_bentrok(): void
    {
        $room = Room::create(['code' => 'B201', 'name' => 'Ruang B201', 'capacity' => 40, 'floor' => 2]);
        $user = User::create([
            'name' => 'Mahasiswa Uji',
            'email' => 'mhs-concurrency@kampus.test',
            'password' => 'password',
            'role' => 'mahasiswa',
        ]);

        $tanggal = now()->addDays(4)->toDateString();

        // koneksi pertama: Laravel
        DB::table('bookings')->insert([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'purpose' => 'Pengajuan pertama',
            'activity_type' => 'akademik',
            'date' => $tanggal,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'status' => Booking::STATUS_DISETUJUI,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // koneksi kedua: PDO terpisah, seperti pengguna lain yang menekan tombol bersamaan
        $cfg = config('database.connections.pgsql');
        $pdo = new PDO(
            sprintf('pgsql:host=%s;port=%s;dbname=%s', $cfg['host'], $cfg['port'], $cfg['database']),
            $cfg['username'],
            $cfg['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        // Jangan pernah menggantung: kalau ada kunci, gagal cepat dan terlihat.
        $pdo->exec('SET statement_timeout = 5000');
        $pdo->exec('SET lock_timeout = 3000');

        $gagal = false;
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO bookings (room_id, user_id, purpose, activity_type, date, start_time, end_time, status, created_at, updated_at)
                 VALUES (:room, :user, 'Pengajuan kedua', 'akademik', :tanggal, '09:00', '11:00', 'disetujui', now(), now())"
            );
            $stmt->execute(['room' => $room->id, 'user' => $user->id, 'tanggal' => $tanggal]);
        } catch (PDOException $e) {
            $gagal = true;
            $this->assertSame('23P01', $e->getCode(), 'SQLSTATE harus exclusion_violation');
            $this->assertStringContainsString('bookings_no_overlap', $e->getMessage());
        }

        $this->assertTrue($gagal, 'Baris kedua seharusnya ditolak constraint basis data');
        $this->assertSame(1, DB::table('bookings')->count());
    }

    public function test_pengajuan_kedua_lewat_http_ditolak_dengan_pesan_jelas(): void
    {
        $room = Room::create(['code' => 'B202', 'name' => 'Ruang B202', 'capacity' => 40, 'floor' => 2]);
        $satu = User::create(['name' => 'Satu', 'email' => 'satu@kampus.test', 'password' => 'password', 'role' => 'mahasiswa']);
        $dua = User::create(['name' => 'Dua', 'email' => 'dua@kampus.test', 'password' => 'password', 'role' => 'mahasiswa']);

        $tanggal = now()->addDays(4)->toDateString();
        $payload = [
            'room_id' => $room->id,
            'date' => $tanggal,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'purpose' => 'Kegiatan yang sama pada slot yang sama',
            'activity_type' => 'akademik',
        ];

        $this->actingAs($satu)->post('/peminjaman', $payload)->assertRedirect();
        $this->assertSame(1, Booking::count());

        $response = $this->actingAs($dua)->post('/peminjaman', $payload);

        $response->assertSessionHasErrors('start_time');
        $this->assertSame(1, Booking::count(), 'Pengajuan kedua tidak boleh tersimpan');
    }
}