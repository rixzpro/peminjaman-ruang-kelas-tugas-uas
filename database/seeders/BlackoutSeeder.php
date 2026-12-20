<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomBlackout;
use Illuminate\Database\Seeder;

class BlackoutSeeder extends Seeder
{
    public function run(): void
    {
        $penutupan = [
            ['RK2.3', '13:00', '16:00', 'pemeliharaan'],
            ['RK1.4', '06:00', '08:00', 'pembersihan'],
        ];

        foreach ($penutupan as [$kode, $mulai, $selesai, $alasan]) {
            $room = Room::query()->where('code', $kode)->first();
            if (! $room) {
                continue;
            }

            RoomBlackout::updateOrCreate(
                ['room_id' => $room->id, 'date' => now()->addDays(2)->toDateString(), 'start_time' => $mulai.':00'],
                ['end_time' => $selesai.':00', 'reason' => $alasan]
            );
        }
    }
}