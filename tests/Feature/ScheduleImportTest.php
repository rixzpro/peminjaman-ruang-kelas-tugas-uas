<?php

namespace Tests\Feature;

use App\Models\CourseSchedule;
use App\Models\Room;
use App\Models\User;
use App\Services\ScheduleImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T8: impor 50 baris, 3 di antaranya rusak. 47 masuk, 3 dilaporkan dengan nomor baris. */
class ScheduleImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_impor_melaporkan_baris_rusak_tanpa_menggagalkan_sisanya(): void
    {
        Room::create(['code' => 'A101', 'name' => 'Ruang A101', 'capacity' => 40, 'floor' => 1]);
        Room::create(['code' => 'B201', 'name' => 'Ruang B201', 'capacity' => 50, 'floor' => 2]);

        $baris = ['course_code,course_name,lecturer,day_of_week,start_time,end_time,room_code'];

        for ($i = 1; $i <= 50; $i++) {
            // tiga baris sengaja rusak di posisi 7, 23, 41
            $hari = ($i === 7) ? '9' : '1';
            $mulai = ($i === 23) ? '25:00' : '08:00';
            $ruang = ($i === 41) ? 'ZZZZ' : 'A101';

            $baris[] = sprintf('IF%03d,Mata Kuliah %d,Dosen %d,%s,%s,10:00,%s', $i, $i, $i, $hari, $mulai, $ruang);
        }

        $hasil = app(ScheduleImportService::class)->import(implode("\n", $baris));

        $this->assertSame(50, $hasil['total']);
        $this->assertSame(47, $hasil['imported']);
        $this->assertCount(50, $hasil['rows']);

        $gagal = array_values(array_filter($hasil['rows'], fn ($r) => $r['status'] === 'gagal'));
        $this->assertCount(3, $gagal);
        $this->assertSame([8, 24, 42], array_column($gagal, 'line'), 'nomor baris harus menunjuk baris CSV sebenarnya');
        $this->assertStringContainsString('1-7', $gagal[0]['message']);
        $this->assertStringContainsString('HH:MM', $gagal[1]['message']);
        $this->assertStringContainsString('tidak dikenal', $gagal[2]['message']);

        $this->assertSame(47, CourseSchedule::count());
    }

    public function test_admin_bisa_mengunggah_csv_dan_melihat_laporan(): void
    {
        Room::create(['code' => 'A101', 'name' => 'Ruang A101', 'capacity' => 40, 'floor' => 1]);
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@kampus.test', 'password' => 'password', 'role' => User::ROLE_ADMIN,
        ]);

        $csv = "course_code,course_name,lecturer,day_of_week,start_time,end_time,room_code\n"
            ."IF101,Pengantar,Dosen A,1,08:00,10:00,A101\n"
            ."IF102,Rusak,Dosen B,8,08:00,10:00,A101\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('jadwal.csv', $csv);

        $response = $this->actingAs($admin)->post('/impor-jadwal', ['file' => $file]);

        $response->assertOk();
        $response->assertSee('1 dari 2 baris masuk');
        $response->assertSee('day_of_week harus 1-7');
        $this->assertSame(1, CourseSchedule::count());
    }
}