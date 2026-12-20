<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Aturan pengajuan, persetujuan, dan pembatalan peminjaman.
 *
 * Semua batas di sini diuji sebagai input tidak valid: durasi maksimal 4 jam,
 * paling lambat sehari sebelum pemakaian, hanya di jam operasional, tidak
 * melewati tengah malam, dan tidak boleh menabrak jadwal/peminjaman/penutupan.
 */
class BookingService
{
    public function __construct(private AvailabilityService $availability) {}

    /**
     * @param  array{room_id:int,date:string,start_time:string,end_time:string,purpose:string,activity_type?:string}  $data
     */
    public function submit(User $user, array $data): Booking
    {
        $room = Room::query()->where('is_active', true)->find($data['room_id'] ?? null);

        if (! $room) {
            throw ValidationException::withMessages(['room_id' => 'Ruang tidak ditemukan atau tidak aktif.']);
        }

        [$date, $startMin, $endMin] = $this->parseRange($data);

        $this->guardRules($room, $date, $startMin, $endMin);

        $conflict = $this->availability->conflictFor($room, $date, $startMin, $endMin);
        if ($conflict) {
            throw ValidationException::withMessages([
                'start_time' => sprintf(
                    'Slot %s-%s sudah terpakai (%s%s). Pilih slot lain.',
                    $conflict['start'],
                    $conflict['end'],
                    $conflict['jenis'],
                    $conflict['note'] ? ': '.$conflict['note'] : ''
                ),
            ]);
        }

        return DB::transaction(function () use ($user, $room, $date, $startMin, $endMin, $data) {
            $booking = Booking::create([
                'room_id' => $room->id,
                'user_id' => $user->id,
                'purpose' => $data['purpose'],
                'activity_type' => $data['activity_type'] ?? 'akademik',
                'date' => $date->toDateString(),
                'start_time' => AvailabilityService::minutesToLabel($startMin),
                'end_time' => AvailabilityService::minutesToLabel($endMin),
                'status' => Booking::STATUS_MENUNGGU,
            ]);

            $this->log($booking, $user, null, Booking::STATUS_MENUNGGU, 'pengajuan dibuat');

            return $booking;
        });
    }

    public function approve(Booking $booking, User $manager, ?string $note = null): Booking
    {
        if ($manager->isPengelola() === false) {
            abort(403);
        }

        if ($booking->status !== Booking::STATUS_MENUNGGU) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan berstatus menunggu yang bisa disetujui.',
            ]);
        }

        $conflict = $this->availability->conflictFor(
            $booking->room,
            CarbonImmutable::parse($booking->date->toDateString()),
            $booking->startMinutes(),
            $booking->endMinutes(),
            $booking->id
        );

        // Bentrok dengan jadwal kuliah atau penutupan ruang tidak bisa ditembus
        // constraint (constraint hanya menjaga antar peminjaman), jadi dicek di sini.
        if ($conflict && $conflict['jenis'] !== 'menunggu') {
            throw ValidationException::withMessages([
                'status' => sprintf('Tidak bisa disetujui: bentrok dengan %s pada %s-%s.',
                    $conflict['jenis'], $conflict['start'], $conflict['end']),
            ]);
        }

        try {
            return DB::transaction(function () use ($booking, $manager, $note) {
                $lama = $booking->status;
                $booking->status = Booking::STATUS_DISETUJUI;
                $booking->decided_by = $manager->id;
                $booking->decided_at = now();
                $booking->note = $note ?? $booking->note;
                $booking->save();

                $this->log($booking, $manager, $lama, Booking::STATUS_DISETUJUI, $note);

                return $booking->refresh();
            });
        } catch (Throwable $e) {
            if ($this->isOverlapViolation($e)) {
                throw ValidationException::withMessages([
                    'status' => 'Tidak bisa disetujui: slot sudah dipakai peminjaman lain yang disetujui.',
                ]);
            }
            throw $e;
        }
    }

    public function reject(Booking $booking, User $manager, string $note): Booking
    {
        if ($manager->isPengelola() === false) {
            abort(403);
        }

        if ($booking->status !== Booking::STATUS_MENUNGGU) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan berstatus menunggu yang bisa ditolak.',
            ]);
        }

        return DB::transaction(function () use ($booking, $manager, $note) {
            $lama = $booking->status;
            $booking->status = Booking::STATUS_DITOLAK;
            $booking->decided_by = $manager->id;
            $booking->decided_at = now();
            $booking->note = $note;
            $booking->save();

            $this->log($booking, $manager, $lama, Booking::STATUS_DITOLAK, $note);

            return $booking->refresh();
        });
    }

    /** Mahasiswa hanya boleh membatalkan miliknya sendiri dan yang belum diputuskan. */
    public function cancel(Booking $booking, User $actor): Booking
    {
        if ($booking->user_id !== $actor->id) {
            abort(403);
        }

        if ($booking->status !== Booking::STATUS_MENUNGGU) {
            throw ValidationException::withMessages([
                'status' => 'Peminjaman yang sudah diputuskan tidak bisa dibatalkan sendiri.',
            ]);
        }

        return DB::transaction(function () use ($booking, $actor) {
            $lama = $booking->status;
            $booking->status = Booking::STATUS_DIBATALKAN;
            $booking->save();

            $this->log($booking, $actor, $lama, Booking::STATUS_DIBATALKAN, 'dibatalkan pemohon');

            return $booking->refresh();
        });
    }

    /** @return array{0:CarbonImmutable,1:int,2:int} */
    private function parseRange(array $data): array
    {
        $errors = [];

        try {
            $date = CarbonImmutable::parse($data['date'] ?? '');
        } catch (Throwable) {
            $errors['date'] = 'Tanggal tidak valid.';
            throw ValidationException::withMessages($errors);
        }

        $startMin = Booking::toMinutes($data['start_time'] ?? '00:00');
        $endMin = Booking::toMinutes($data['end_time'] ?? '00:00');

        return [$date->startOfDay(), $startMin, $endMin];
    }

    private function guardRules(Room $room, CarbonImmutable $date, int $startMin, int $endMin): void
    {
        $errors = [];

        if ($endMin <= $startMin) {
            $errors['end_time'] = 'Jam selesai harus setelah jam mulai.';
        }

        $duration = $endMin - $startMin;
        if ($duration > AvailabilityService::MAX_DURATION_MINUTES) {
            $errors['end_time'] = 'Durasi maksimal 4 jam per pengajuan.';
        }

        if ($startMin < AvailabilityService::OPEN_MINUTES || $endMin > AvailabilityService::CLOSE_MINUTES) {
            $errors['start_time'] = 'Peminjaman hanya di dalam jam operasional 06.00-22.00.';
        }

        if ($startMin % AvailabilityService::SLOT_MINUTES !== 0 || $endMin % AvailabilityService::SLOT_MINUTES !== 0) {
            $errors['start_time'] = 'Waktu harus kelipatan 30 menit.';
        }

        $batas = CarbonImmutable::today()->addDay();
        if ($date->lt($batas)) {
            $errors['date'] = 'Pengajuan paling lambat satu hari sebelum pemakaian.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function log(Booking $booking, ?User $actor, ?string $from, string $to, ?string $note): void
    {
        BookingLog::create([
            'booking_id' => $booking->id,
            'actor_id' => $actor?->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

    private function isOverlapViolation(Throwable $e): bool
    {
        return str_contains($e->getMessage(), 'bookings_no_overlap')
            || str_contains($e->getMessage(), 'conflicting key value violates exclusion constraint');
    }
}