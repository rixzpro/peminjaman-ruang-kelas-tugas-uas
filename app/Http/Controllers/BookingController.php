<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookings,
        private AvailabilityService $availability,
    ) {}

    /** Daftar peminjaman milik pengguna yang login. */
    public function index()
    {
        $mine = Booking::query()
            ->with('room')
            ->where('user_id', Auth::id())
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->get();

        return view('bookings.index', [
            'bookings' => $mine,
            'rooms' => Room::query()->where('is_active', true)->orderBy('code')->get(),
            'defaultDate' => CarbonImmutable::today()->addDay()->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:5'],
            'end_time' => ['required', 'string', 'max:5'],
            'purpose' => ['required', 'string', 'min:5', 'max:180'],
            'activity_type' => ['nullable', 'string', 'in:akademik,organisasi,rapat,lainnya'],
        ]);

        $booking = $this->bookings->submit($request->user(), $data);

        return redirect()
            ->route('peminjaman.index')
            ->with('status', 'Pengajuan terkirim: '.$booking->room->code.' pada '.$booking->date->toDateString().' pukul '.substr($booking->start_time, 0, 5).'-'.substr($booking->end_time, 0, 5).'. Menunggu persetujuan pengelola.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->bookings->cancel($booking, $request->user());

        return redirect()
            ->route('peminjaman.index')
            ->with('status', 'Peminjaman dibatalkan.');
    }
}