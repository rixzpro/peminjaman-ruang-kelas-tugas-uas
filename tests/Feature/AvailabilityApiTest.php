<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Endpoint ketersediaan dipakai formulir pengajuan untuk menampilkan slot
 * kosong tanpa memuat ulang halaman. Isinya harus sama terbatasnya dengan
 * papan publik: status slot, tanpa nama peminjam.
 */
class AvailabilityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengunjung_mendapat_20_slot_dan_rentang_kosong_tanpa_nama_peminjam(): void
    {
        $room = Room::create(['code' => 'RK1.1', 'name' => 'Ruang Kuliah 1.1', 'capacity' => 40, 'floor' => 1]);
        $peminjam = User::create([
            'name' => 'Nama Yang Tidak Boleh Muncul',
            'email' => 'rahasia@kampus.test',
            'password' => 'password',
            'role' => 'mahasiswa',
        ]);

        $tanggal = now()->addDays(3)->toDateString();

        Booking::create([
            'room_id' => $room->id,
            'user_id' => $peminjam->id,
            'purpose' => 'Kegiatan rahasia',
            'activity_type' => 'rapat',
            'date' => $tanggal,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'status' => Booking::STATUS_DISETUJUI,
        ]);

        $response = $this->getJson('/ketersediaan?ruang='.$room->id.'&tanggal='.$tanggal);

        $response->assertOk();
        $response->assertJsonCount(20, 'slots'); // 08.00-18.00, slot 30 menit
        $response->assertJsonPath('ruang.code', 'RK1.1');
        $response->assertJsonPath('slots.0.status', 'dipinjam'); // 08.00-08.30, jam layanan mulai 08.00

        $teks = $response->getContent();
        $this->assertStringNotContainsString('Nama Yang Tidak Boleh Muncul', $teks);
        $this->assertStringNotContainsString('Kegiatan rahasia', $teks);

        $ranges = $response->json('free_ranges');
        $this->assertNotEmpty($ranges);
        $this->assertSame('10:00', $ranges[0]['start']);
        $this->assertSame('18:00', $ranges[0]['end']);
    }

    public function test_ruang_tidak_dikenal_atau_tidak_aktif_ditolak_dengan_rapi(): void
    {
        $this->getJson('/ketersediaan?ruang=999&tanggal='.now()->toDateString())
            ->assertStatus(422);

        $room = Room::create([
            'code' => 'RK9.9', 'name' => 'Ruang Nonaktif', 'capacity' => 20, 'floor' => 9, 'is_active' => false,
        ]);

        $this->getJson('/ketersediaan?ruang='.$room->id.'&tanggal='.now()->toDateString())
            ->assertStatus(404)
            ->assertJsonPath('message', 'Ruang tidak aktif.');
    }
}