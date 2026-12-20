<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * Gedung tiga lantai, lima ruang per lantai. Kode ruang dibaca sebagai
 * RK<lantai>.<nomor>, jadi lokasi ruang langsung terbaca dari kodenya.
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $kapasitas = [
            1 => [40, 40, 36, 36, 30],
            2 => [45, 45, 40, 40, 36],
            3 => [50, 50, 45, 45, 40],
        ];

        $fasilitas = [
            1 => 'Proyektor, papan tulis, AC',
            2 => 'Proyektor, papan tulis, AC, colokan tiap meja',
            3 => 'Proyektor, papan tulis, AC, colokan tiap meja, layar besar',
        ];

        for ($lantai = 1; $lantai <= 3; $lantai++) {
            for ($nomor = 1; $nomor <= 5; $nomor++) {
                $kode = "RK{$lantai}.{$nomor}";

                Room::updateOrCreate(['code' => $kode], [
                    'name' => "Ruang Kuliah {$lantai}.{$nomor}",
                    'capacity' => $kapasitas[$lantai][$nomor - 1],
                    'floor' => $lantai,
                    'kind' => 'kelas',
                    'facilities' => $fasilitas[$lantai],
                    'is_active' => true,
                ]);
            }
        }

        // Ruang lama dari data contoh sebelumnya tidak dipakai lagi.
        Room::query()->whereIn('code', ['A101', 'A102', 'B201', 'B202', 'LAB1', 'LAB2'])->delete();
    }
}