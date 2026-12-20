<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Papan ketersediaan publik: tanpa akun, tanpa nama peminjam.
 */
class BoardController extends Controller
{
    public function __construct(private AvailabilityService $availability) {}

    public function index(Request $request)
    {
        $tanggal = $this->parseDate($request->query('tanggal'));
        $lantai = $request->query('lantai');
        $lantai = in_array((string) $lantai, ['1', '2', '3'], true) ? (int) $lantai : null;

        $board = $this->availability->board($tanggal);

        // Posisi jam sekarang, hanya kalau yang dilihat memang hari ini.
        $sekarang = CarbonImmutable::now();
        $menitSekarang = $sekarang->hour * 60 + $sekarang->minute;
        $slotSekarang = ($tanggal->isSameDay($sekarang)
            && $menitSekarang >= AvailabilityService::OPEN_MINUTES
            && $menitSekarang < AvailabilityService::CLOSE_MINUTES)
            ? intdiv($menitSekarang - AvailabilityService::OPEN_MINUTES, AvailabilityService::SLOT_MINUTES)
            : null;
        if ($lantai !== null) {
            $board = $board->filter(fn ($row) => (int) $row['room']->floor === $lantai)->values();
        }

        return view('board', [
            'tanggal' => $tanggal,
            'kemarin' => $tanggal->subDay(),
            'besok' => $tanggal->addDay(),
            'hariIni' => CarbonImmutable::today(),
            'board' => $board,
            'slotLabels' => array_map(
                fn ($m) => AvailabilityService::minutesToLabel($m),
                range(AvailabilityService::OPEN_MINUTES, AvailabilityService::CLOSE_MINUTES - AvailabilityService::SLOT_MINUTES, AvailabilityService::SLOT_MINUTES)
            ),
            'lantai' => $lantai,
            'slotSekarang' => $slotSekarang,
            'menitSekarang' => $menitSekarang,
            'lantaiTersedia' => \App\Models\Room::query()->where('is_active', true)
                ->distinct()->orderBy('floor')->pluck('floor')->all(),
            'totalRuang' => $board->count(),
            'totalSlotKosong' => $board->sum('free_slots'),
        ]);
    }

    /**
     * Ketersediaan satu ruang pada satu tanggal, untuk memperbarui papan di
     * formulir pengajuan tanpa memuat ulang halaman. Isinya status slot saja,
     * sama seperti papan publik, jadi tidak ada nama peminjam yang keluar.
     */
    public function slots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ruang' => ['required', 'integer', 'exists:rooms,id'],
            'tanggal' => ['required', 'date'],
        ]);

        $room = Room::query()->where('is_active', true)->find($data['ruang']);

        if (! $room) {
            return response()->json(['message' => 'Ruang tidak aktif.'], 404);
        }

        $tanggal = CarbonImmutable::parse($data['tanggal'])->startOfDay();
        $slots = $this->availability->slots($room, $tanggal);

        return response()->json([
            'ruang' => ['id' => $room->id, 'code' => $room->code, 'name' => $room->name],
            'tanggal' => $tanggal->toDateString(),
            'slots' => array_map(fn ($s) => [
                'start' => AvailabilityService::minutesToLabel($s['start']),
                'end' => AvailabilityService::minutesToLabel($s['end']),
                'status' => $s['status'],
            ], $slots),
            'free_ranges' => $this->availability->freeRanges($slots),
            'busy_ranges' => $this->availability->busyRanges($slots),
        ]);
    }

    private function parseDate(?string $raw): CarbonImmutable
    {
        if ($raw) {
            try {
                return CarbonImmutable::parse($raw)->startOfDay();
            } catch (Throwable) {
                // tanggal tidak valid: jatuh ke hari ini, bukan galat 500
            }
        }

        return CarbonImmutable::today();
    }
}