<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pemadatan slot kosong menjadi rentang jam. Ini yang dipakai tampilan ponsel,
 * jadi salah menggabung berarti ponsel menampilkan jam kosong yang keliru.
 */
class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private function slot(string $status, int $start): array
    {
        return ['start' => $start, 'end' => $start + 30, 'label' => AvailabilityService::minutesToLabel($start), 'status' => $status, 'note' => null];
    }

    public function test_slot_kosong_berurutan_dipadatkan_jadi_satu_rentang(): void
    {
        $service = app(AvailabilityService::class);

        $slots = [
            $this->slot('kosong', 360),   // 06.00
            $this->slot('kosong', 390),   // 06.30
            $this->slot('kuliah', 420),   // 07.00
            $this->slot('kosong', 450),   // 07.30
            $this->slot('kosong', 480),   // 08.00
            $this->slot('kosong', 510),   // 08.30
        ];

        $ranges = $service->freeRanges($slots);

        $this->assertCount(2, $ranges);
        $this->assertSame('06:00', $ranges[0]['start']);
        $this->assertSame('07:00', $ranges[0]['end']);
        $this->assertSame('07:30', $ranges[1]['start']);
        $this->assertSame('09:00', $ranges[1]['end']);
        $this->assertSame('06:00-07:00', $ranges[0]['label']);
    }

    public function test_ruang_kosong_sepanjang_hari_dan_ruang_penuh_dihitung_benar(): void
    {
        $service = app(AvailabilityService::class);
        $room = Room::create(['code' => 'RK1.1', 'name' => 'Ruang Kuliah 1.1', 'capacity' => 40, 'floor' => 1]);
        $tanggal = CarbonImmutable::today()->addDays(2);

        $kosong = $service->freeRanges($service->slots($room, $tanggal));

        $this->assertCount(1, $kosong);
        $this->assertSame('06:00', $kosong[0]['start']);
        $this->assertSame('22:00', $kosong[0]['end']);

        $this->assertSame([], $service->freeRanges([
            $this->slot('tutup', 360),
            $this->slot('kuliah', 390),
        ]));
    }
}