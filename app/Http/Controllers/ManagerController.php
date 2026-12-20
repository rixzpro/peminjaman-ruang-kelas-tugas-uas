<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ManagerController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /** Daftar pengajuan untuk pengelola: yang menunggu di atas. */
    public function index()
    {
        Gate::authorize('decide-bookings');

        $menunggu = Booking::query()->with(['room', 'user'])
            ->where('status', Booking::STATUS_MENUNGGU)
            ->orderBy('date')->orderBy('start_time')->get();

        $riwayat = Booking::query()->with(['room', 'user', 'decider'])
            ->whereIn('status', [Booking::STATUS_DISETUJUI, Booking::STATUS_DITOLAK, Booking::STATUS_DIBATALKAN])
            ->orderByDesc('decided_at')->orderByDesc('id')
            ->limit(20)->get();

        return view('manager.index', [
            'menunggu' => $menunggu,
            'riwayat' => $riwayat,
        ]);
    }

    public function approve(Request $request, Booking $booking)
    {
        Gate::authorize('decide-bookings');

        $this->bookings->approve($booking, $request->user(), $request->input('note'));

        return back()->with('status', 'Peminjaman '.$booking->room->code.' disetujui.');
    }

    public function reject(Request $request, Booking $booking)
    {
        Gate::authorize('decide-bookings');

        $data = $request->validate([
            'note' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['note' => 'alasan']);

        $this->bookings->reject($booking, $request->user(), $data['note']);

        return back()->with('status', 'Peminjaman '.$booking->room->code.' ditolak.');
    }
}