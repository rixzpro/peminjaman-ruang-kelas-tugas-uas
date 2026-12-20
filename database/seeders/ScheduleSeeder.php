<?php

namespace Database\Seeders;

use App\Models\CourseSchedule;
use App\Models\Room;
use Illuminate\Database\Seeder;

/** Jadwal kuliah contoh: 15 ruang terisi tersebar di tiga lantai. */
class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $jadwal = [
            // kode ruang, kode MK, nama MK, dosen, hari (1=Senin), mulai, selesai
            ['RK1.1', 'IF101', 'Pengantar Informatika', 'Dr. Rina', 1, '08:00', '10:00'],
            ['RK1.1', 'IF202', 'Basis Data', 'Dr. Arie', 3, '08:00', '10:00'],
            ['RK1.1', 'IF305', 'Pembelajaran Mesin', 'Dr. Rina', 5, '13:00', '15:00'],
            ['RK1.2', 'IF203', 'Pemrograman Web', 'Bpk. Dedi', 2, '10:00', '12:00'],
            ['RK1.2', 'IF204', 'Struktur Data', 'Ibu Sari', 4, '08:00', '10:00'],
            ['RK1.3', 'IF102', 'Algoritma', 'Bpk. Yusuf', 1, '10:00', '12:00'],
            ['RK1.3', 'IF210', 'Praktikum Basis Data', 'Dr. Arie', 3, '13:00', '15:00'],
            ['RK1.4', 'IF205', 'Sistem Operasi', 'Ibu Sari', 2, '13:00', '15:00'],
            ['RK1.5', 'IF206', 'Matematika Diskret', 'Dr. Rina', 5, '08:00', '10:00'],
            ['RK2.1', 'IF301', 'Jaringan Komputer', 'Ibu Sari', 4, '13:00', '15:00'],
            ['RK2.1', 'IF302', 'Rekayasa Perangkat Lunak', 'Bpk. Yusuf', 5, '09:00', '11:00'],
            ['RK2.2', 'IF303', 'Interaksi Manusia Komputer', 'Bpk. Dedi', 1, '13:00', '15:00'],
            ['RK2.2', 'IF211', 'Praktikum Pemrograman Web', 'Bpk. Dedi', 4, '08:00', '10:00'],
            ['RK2.3', 'IF304', 'Kecerdasan Buatan', 'Dr. Rina', 2, '08:00', '10:00'],
            ['RK2.4', 'IF401', 'Keamanan Informasi', 'Ibu Sari', 1, '15:00', '17:00'],
            ['RK2.5', 'IF402', 'Sistem Terdistribusi', 'Bpk. Yusuf', 3, '10:00', '12:00'],
            ['RK3.1', 'IF403', 'Visi Komputer', 'Dr. Rina', 2, '15:00', '17:00'],
            ['RK3.1', 'IF404', 'Proyek Perangkat Lunak', 'Bpk. Yusuf', 5, '13:00', '16:00'],
            ['RK3.2', 'IF405', 'Penambangan Data', 'Dr. Arie', 4, '10:00', '12:00'],
            ['RK3.3', 'IF406', 'Etika Profesi', 'Bpk. Dedi', 3, '15:00', '17:00'],
            ['RK3.4', 'IF407', 'Cloud Computing', 'Ibu Sari', 1, '08:00', '10:00'],
            ['RK3.5', 'IF408', 'Proyek Akhir', 'Dr. Arie', 5, '09:00', '11:00'],
        ];

        foreach ($jadwal as [$kodeRuang, $kodeMk, $nama, $dosen, $hari, $mulai, $selesai]) {
            $room = Room::query()->where('code', $kodeRuang)->first();
            if (! $room) {
                continue;
            }

            CourseSchedule::updateOrCreate(
                ['room_id' => $room->id, 'course_code' => $kodeMk, 'day_of_week' => $hari, 'start_time' => $mulai.':00'],
                [
                    'course_name' => $nama,
                    'lecturer' => $dosen,
                    'end_time' => $selesai.':00',
                    'semester' => '2026-1',
                    'source' => 'baak',
                ]
            );
        }
    }
}