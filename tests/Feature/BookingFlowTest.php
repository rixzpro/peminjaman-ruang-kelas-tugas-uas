<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\CourseSchedule;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(string $email = 'mhs@kampus.test'): User
    {
        return User::create([
            'name' => 'Mahasiswa Uji',
            'email' => $email,
            'password' => 'password',
            'role' => User::ROLE_MAHASISWA,
        ]);
    }

    private function pengelola(): User
    {
        return User::create([
            'name' => 'Pengelola Uji',
            'email' => 'pengelola@kampus.test',
            'password' => 'password',
            'role' => User::ROLE_PENGELOLA,
        ]);
    }

    private function ruang(string $kode = 'A101'): Room
    {
        return Room::create(['code' => $kode, 'name' => 'Ruang '.$kode, 'capacity' => 40, 'floor' => 1]);
    }

    /** T2: pengajuan 2 jam pada slot kosong tersimpan berstatus menunggu. */
    public function test_pengajuan_pada_slot_kosong_tersimpan_menunggu(): void
    {
        $user = $this->mahasiswa();
        $room = $this->ruang();
        $tanggal = now()->addDays(3)->toDateString();

        $response = $this->actingAs($user)->post('/peminjaman', [
            'room_id' => $room->id,
            'date' => $tanggal,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'purpose' => 'Diskusi kelompok mata kuliah basis data',
            'activity_type' => 'akademik',
        ]);

        $response->assertRedirect(route('peminjaman.index'));
        $this->assertDatabaseHas('bookings', [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => Booking::STATUS_MENUNGGU,
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);
        $this->assertDatabaseHas('booking_logs', ['to_status' => Booking::STATUS_MENUNGGU]);
    }

    /** T3: pengajuan pada slot yang sudah dipakai jadwal kuliah ditolak, slot bentrok ditunjuk. */
    public function test_pengajuan_pada_slot_jadwal_kuliah_ditolak(): void
    {
        $user = $this->mahasiswa();
        $room = $this->ruang();
        $tanggal = now()->addDays(3);
        $tanggal->setTime(0, 0);

        CourseSchedule::create([
            'room_id' => $room->id,
            'course_code' => 'IF202',
            'course_name' => 'Basis Data',
            'lecturer' => 'Dr. Arie',
            'day_of_week' => $tanggal->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'semester' => '2026-1',
            'source' => 'baak',
        ]);

        $response = $this->actingAs($user)
            ->from('/peminjaman')
            ->post('/peminjaman', [
                'room_id' => $room->id,
                'date' => $tanggal->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
                'purpose' => 'Latihan presentasi kelompok',
                'activity_type' => 'akademik',
            ]);

        $response->assertRedirect('/peminjaman');
        $response->assertSessionHasErrors('start_time');
        $this->assertStringContainsString('08:00-10:00', session('errors')->first('start_time'));
        $this->assertDatabaseCount('bookings', 0);
    }

    /** T5: durasi 6 jam dan jam lewat 22.00 ditolak validasi, tidak ada data tersimpan. */
    public function test_durasi_dan_jam_di_luar_operasional_ditolak(): void
    {
        $user = $this->mahasiswa();
        $room = $this->ruang();
        $tanggal = now()->addDays(3)->toDateString();

        $this->actingAs($user)->post('/peminjaman', [
            'room_id' => $room->id,
            'date' => $tanggal,
            'start_time' => '08:00',
            'end_time' => '14:00',
            'purpose' => 'Kegiatan terlalu panjang',
        ])->assertSessionHasErrors('end_time');

        $this->actingAs($user)->post('/peminjaman', [
            'room_id' => $room->id,
            'date' => $tanggal,
            'start_time' => '21:00',
            'end_time' => '23:00',
            'purpose' => 'Melewati jam operasional',
        ])->assertSessionHasErrors('start_time');

        $this->actingAs($user)->post('/peminjaman', [
            'room_id' => $room->id,
            'date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'purpose' => 'Diajukan hari yang sama',
        ])->assertSessionHasErrors('date');

        $this->assertDatabaseCount('bookings', 0);
    }

    /** T7: pengelola menyetujui; papan ikut terisi dan riwayat mencatat siapa dan kapan. */
    public function test_pengelola_menyetujui_dan_riwayat_mencatat(): void
    {
        $user = $this->mahasiswa();
        $pengelola = $this->pengelola();
        $room = $this->ruang();
        $tanggal = now()->addDays(3)->toDateString();

        $this->actingAs($user)->post('/peminjaman', [
            'room_id' => $room->id,
            'date' => $tanggal,
            'start_time' => '15:00',
            'end_time' => '17:00',
            'purpose' => 'Rapat organisasi mahasiswa',
            'activity_type' => 'organisasi',
        ]);

        $booking = Booking::firstOrFail();

        $this->actingAs($pengelola)
            ->post(route('kelola.approve', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_DISETUJUI, $booking->status);
        $this->assertSame($pengelola->id, $booking->decided_by);
        $this->assertNotNull($booking->decided_at);

        $log = BookingLog::where('booking_id', $booking->id)
            ->where('to_status', Booking::STATUS_DISETUJUI)->firstOrFail();
        $this->assertSame($pengelola->id, $log->actor_id);

        // papan publik menampilkan slot itu sebagai dipinjam
        $this->get('/?tanggal='.$tanggal)->assertSee('dipinjam');
    }

    /** T6: membatalkan milik orang lain ditolak 403 dan status tidak berubah. */
    public function test_membatalkan_milik_orang_lain_ditolak(): void
    {
        $pemilik = $this->mahasiswa('pemilik@kampus.test');
        $lain = $this->mahasiswa('lain@kampus.test');
        $room = $this->ruang();

        $booking = Booking::create([
            'room_id' => $room->id,
            'user_id' => $pemilik->id,
            'purpose' => 'Kegiatan pemilik',
            'activity_type' => 'akademik',
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'status' => Booking::STATUS_MENUNGGU,
        ]);

        $this->actingAs($lain)
            ->post(route('peminjaman.cancel', $booking))
            ->assertForbidden();

        $this->assertSame(Booking::STATUS_MENUNGGU, $booking->refresh()->status);
    }

    /** Mahasiswa tidak boleh mengakses halaman kelola maupun impor jadwal. */
    public function test_mahasiswa_tidak_boleh_kelola_dan_impor(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->get('/kelola')->assertForbidden();
        $this->actingAs($user)->get('/impor-jadwal')->assertForbidden();
    }
}