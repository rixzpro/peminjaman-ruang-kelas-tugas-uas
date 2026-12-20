<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CourseSchedule;
use App\Models\Room;
use App\Models\RoomBlackout;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Ketersediaan ruang = hasil hitung, bukan kolom yang disimpan.
 *
 * Jam operasional 08.00-18.00 dipotong jadwal kuliah, peminjaman disetujui, dan
 * penutupan ruang. Karena tidak ada angka ketersediaan yang disimpan, papan
 * publik tidak mungkin basi.
 */
class AvailabilityService
{
    // Jam layanan gedung: 08.00 sampai 18.00, 20 slot 30 menit.
    public const OPEN_MINUTES = 8 * 60;      // 08:00
    public const CLOSE_MINUTES = 18 * 60;    // 18:00
    public const SLOT_MINUTES = 30;
    public const MAX_DURATION_MINUTES = 4 * 60;

    public function slotCount(): int
    {
        return intdiv(self::CLOSE_MINUTES - self::OPEN_MINUTES, self::SLOT_MINUTES);
    }

    public static function minutesToLabel(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Peta okupansi satu ruang pada satu tanggal: daftar rentang [mulai, selesai, jenis].
     *
     * @return array<int, array{0:int,1:int,2:string,3:string}>
     */
    public function occupancy(Room $room, CarbonImmutable $date, ?int $ignoreBookingId = null): array
    {
        $ranges = [];

        $schedules = CourseSchedule::query()
            ->where('room_id', $room->id)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->get();

        foreach ($schedules as $s) {
            $ranges[] = [
                Booking::toMinutes($s->start_time),
                Booking::toMinutes($s->end_time),
                'kuliah',
                $s->course_name,
            ];
        }

        $bookings = Booking::query()
            ->where('room_id', $room->id)
            ->whereDate('date', $date->toDateString())
            ->whereIn('status', [Booking::STATUS_DISETUJUI, Booking::STATUS_MENUNGGU])
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->get();

        foreach ($bookings as $b) {
            $ranges[] = [
                $b->startMinutes(),
                $b->endMinutes(),
                $b->status === Booking::STATUS_DISETUJUI ? 'dipinjam' : 'menunggu',
                $b->activity_type,
            ];
        }

        $blackouts = RoomBlackout::query()
            ->where('room_id', $room->id)
            ->whereDate('date', $date->toDateString())
            ->get();

        foreach ($blackouts as $k) {
            $ranges[] = [
                Booking::toMinutes($k->start_time),
                Booking::toMinutes($k->end_time),
                'tutup',
                $k->reason,
            ];
        }

        return $ranges;
    }

    /**
     * Matriks slot satu ruang: 20 slot 30 menit dengan status masing-masing.
     *
     * @return array<int, array{start:int,end:int,label:string,status:string,note:?string}>
     */
    public function slots(Room $room, CarbonImmutable $date): array
    {
        $ranges = $this->occupancy($room, $date);
        $slots = [];

        for ($m = self::OPEN_MINUTES; $m < self::CLOSE_MINUTES; $m += self::SLOT_MINUTES) {
            $status = 'kosong';
            $note = null;

            foreach ($ranges as [$from, $to, $jenis, $keterangan]) {
                if ($from < $m + self::SLOT_MINUTES && $m < $to) {
                    $status = $jenis;
                    $note = $keterangan;
                    break;
                }
            }

            $slots[] = [
                'start' => $m,
                'end' => $m + self::SLOT_MINUTES,
                'label' => self::minutesToLabel($m),
                'status' => $status,
                'note' => $status === 'kosong' ? null : $note,
            ];
        }

        return $slots;
    }

    /** Papan lengkap: semua ruang aktif beserta slot dan jumlah slot kosong. */
    public function board(CarbonImmutable $date): Collection
    {
        return Room::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->map(function (Room $room) use ($date) {
                $slots = $this->slots($room, $date);
                $free = count(array_filter($slots, fn ($s) => $s['status'] === 'kosong'));

                return [
                    'room' => $room,
                    'slots' => $slots,
                    'free_slots' => $free,
                    'free_hours' => round($free * self::SLOT_MINUTES / 60, 1),
                    'free_ranges' => $this->freeRanges($slots),
                    'busy_ranges' => $this->busyRanges($slots),
                    'runs' => $this->runs($slots),
                ];
            });
    }

    /**
     * Gabungkan slot kosong yang berurutan menjadi rentang jam.
     * Dipakai tampilan ponsel: "08.00-10.00, 13.00-15.00" lebih terbaca
     * daripada 32 kotak kecil.
     *
     * @param  array<int, array{start:int,end:int,label:string,status:string}>  $slots
     * @return array<int, array{start:string,end:string,label:string}>
     */
    public function freeRanges(array $slots): array
    {
        $ranges = [];
        $mulai = null;
        $selesai = null;

        foreach ($slots as $slot) {
            if ($slot['status'] === 'kosong') {
                $mulai ??= $slot['start'];
                $selesai = $slot['end'];

                continue;
            }

            if ($mulai !== null) {
                $ranges[] = $this->range($mulai, $selesai);
                $mulai = null;
                $selesai = null;
            }
        }

        if ($mulai !== null) {
            $ranges[] = $this->range($mulai, $selesai);
        }

        return $ranges;
    }

    /**
     * Rentang terpakai, digabung per status. Dipakai kartu ponsel supaya
     * pembaca tahu mengapa sebuah jam tidak kosong, bukan hanya bahwa ia kosong.
     *
     * @param  array<int, array{start:int,end:int,label:string,status:string}>  $slots
     * @return array<int, array{start:string,end:string,label:string,status:string}>
     */
    public function busyRanges(array $slots): array
    {
        $ranges = [];
        $mulai = null;
        $selesai = null;
        $status = null;

        foreach ($slots as $slot) {
            $s = $slot['status'];

            if ($s === 'kosong') {
                if ($mulai !== null) {
                    $ranges[] = $this->range($mulai, $selesai) + ['status' => $status];
                    $mulai = null;
                    $selesai = null;
                    $status = null;
                }

                continue;
            }

            if ($status !== null && $s !== $status) {
                $ranges[] = $this->range($mulai, $selesai) + ['status' => $status];
                $mulai = $slot['start'];
                $selesai = $slot['end'];
                $status = $s;

                continue;
            }

            $mulai ??= $slot['start'];
            $selesai = $slot['end'];
            $status = $s;
        }

        if ($mulai !== null) {
            $ranges[] = $this->range($mulai, $selesai) + ['status' => $status];
        }

        return $ranges;
    }

    /**
     * Gabungkan slot berurutan dengan status sama menjadi satu blok untuk matriks.
     * Satu blok "Kuliah" sepanjang dua jam lebih terbaca daripada empat kotak
     * berisi huruf K yang sama.
     *
     * @param  array<int, array{start:int,end:int,label:string,status:string,note:?string}>  $slots
     * @return array<int, array{status:string,span:int,start:int,end:int,label:string,note:?string,index:int}>
     */
    public function runs(array $slots): array
    {
        $runs = [];
        $kini = null;

        foreach ($slots as $i => $slot) {
            if ($kini !== null && $slot['status'] === $kini['status']) {
                $kini['span']++;
                $kini['end'] = $slot['end'];
                $kini['label'] = self::minutesToLabel($kini['start']).'-'.self::minutesToLabel($slot['end']);
                $runs[count($runs) - 1] = $kini;

                continue;
            }

            $kini = [
                'status' => $slot['status'],
                'span' => 1,
                'start' => $slot['start'],
                'end' => $slot['end'],
                'label' => self::minutesToLabel($slot['start']).'-'.self::minutesToLabel($slot['end']),
                'note' => $slot['note'] ?? null,
                'index' => $i,
            ];
            $runs[] = $kini;
        }

        return $runs;
    }

    private function range(int $start, int $end): array
    {
        return [
            'start' => self::minutesToLabel($start),
            'end' => self::minutesToLabel($end),
            'label' => self::minutesToLabel($start).'-'.self::minutesToLabel($end),
        ];
    }

    /**
     * Apakah rentang [mulai, selesai) bebas untuk ruang dan tanggal itu.
     * Mengembalikan null kalau bebas, atau keterangan bentrok kalau tidak.
     */
    public function conflictFor(Room $room, CarbonImmutable $date, int $startMin, int $endMin,
                                ?int $ignoreBookingId = null): ?array
    {
        foreach ($this->occupancy($room, $date, $ignoreBookingId) as [$from, $to, $jenis, $keterangan]) {
            if ($from < $endMin && $startMin < $to) {
                return [
                    'jenis' => $jenis,
                    'start' => self::minutesToLabel($from),
                    'end' => self::minutesToLabel($to),
                    'note' => $keterangan,
                ];
            }
        }

        return null;
    }
}