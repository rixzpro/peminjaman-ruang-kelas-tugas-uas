<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBoardTest extends TestCase
{
    use RefreshDatabase;

    /** T1: pengunjung membuka papan tanpa login; nama peminjam tidak tampil. */
    public function test_pengunjung_melihat_papan_tanpa_login_dan_tanpa_nama_peminjam(): void
    {
        $room = Room::create(['code' => 'A101', 'name' => 'Ruang A101', 'capacity' => 40, 'floor' => 1]);
        $peminjam = User::create([
            'name' => 'Nama Rahasia Peminjam',
            'email' => 'rahasia@kampus.test',
            'password' => 'password',
            'role' => 'mahasiswa',
        ]);

        Booking::create([
            'room_id' => $room->id,
            'user_id' => $peminjam->id,
            'purpose' => 'Rapat internal',
            'activity_type' => 'rapat',
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'status' => Booking::STATUS_DISETUJUI,
        ]);

        $response = $this->get('/?tanggal='.now()->addDays(2)->toDateString());

        $response->assertOk();
        $response->assertSee('A101');
        $response->assertSee('40 kursi');
        $response->assertDontSee('Nama Rahasia Peminjam');
        // slot 08.00 harus tampil sebagai terisi, bukan kosong
        $response->assertSee('dipinjam');
    }

    /** Saringan lantai hanya menampilkan ruang pada lantai itu. */
    public function test_saringan_lantai_menyaring_ruang(): void
    {
        Room::create(['code' => 'RK1.1', 'name' => 'Ruang 1.1', 'capacity' => 40, 'floor' => 1]);
        Room::create(['code' => 'RK2.4', 'name' => 'Ruang 2.4', 'capacity' => 45, 'floor' => 2]);

        $this->get('/?lantai=2')
            ->assertOk()
            ->assertSee('RK2.4')
            ->assertDontSee('RK1.1');
    }

    /** Keadaan kosong: belum ada ruang sama sekali, papan menjelaskan langkah berikutnya. */
    public function test_papan_memberi_keadaan_kosong_yang_jelas(): void
    {
        // Uji konkurensi memakai DatabaseTruncation, jadi sisa baris dari kelas lain
        // bisa tertinggal di basis data uji. Kosongkan dulu supaya uji ini deterministik.
        \App\Models\Room::query()->delete();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Belum ada ruang');
        $response->assertSee('seeder');
    }
}