@extends('layouts.app')

@section('title', 'Kelola pengajuan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kelola pengajuan</h1>
            <p class="sub">{{ $menunggu->count() }} menunggu keputusan</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert err" role="alert">
            @foreach($errors->all() as $pesan)
                <div>{{ $pesan }}</div>
            @endforeach
        </div>
    @endif

    @if($menunggu->isEmpty())
        <div class="card empty">
            <h3>Tidak ada yang menunggu</h3>
            <p>Pengajuan baru akan muncul di sini.</p>
        </div>
    @else
        <div class="card rows">
            @foreach($menunggu as $booking)
                <div class="row-item">
                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($booking->user->name, 0, 2)) }}</span>
                    <div class="main">
                        <div class="t1">
                            <b>{{ $booking->room->code }}</b>
                            <span class="small muted">{{ $booking->date->locale('id')->isoFormat('ddd, D MMM') }}</span>
                            <span class="small mono-num">{{ str_replace(':', '.', substr($booking->start_time, 0, 5)) }}-{{ str_replace(':', '.', substr($booking->end_time, 0, 5)) }}</span>
                        </div>
                        <div class="t2">{{ $booking->user->name }} &middot; {{ ucfirst($booking->activity_type) }}</div>
                        <div style="margin-top:4px">{{ $booking->purpose }}</div>
                    </div>
                    <div class="acts">
                        <form method="post" action="{{ route('kelola.approve', $booking) }}">
                            @csrf
                            <button class="btn sm" type="submit">Setujui</button>
                        </form>
                        <form method="post" action="{{ route('kelola.reject', $booking) }}">
                            @csrf
                            <label class="skip" for="note-{{ $booking->id }}">Alasan penolakan</label>
                            <input type="text" id="note-{{ $booking->id }}" name="note" required minlength="5"
                                   maxlength="255" placeholder="Alasan penolakan">
                            <button class="btn danger sm" type="submit">Tolak</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <h2 style="margin:22px 0 10px">Riwayat</h2>
    @if($riwayat->isEmpty())
        <div class="card empty">
            <p>Belum ada keputusan.</p>
        </div>
    @else
        <div class="card rows">
            @foreach($riwayat as $booking)
                <div class="row-item">
                    <div class="main">
                        <div class="t1">
                            <b>{{ $booking->room->code }}</b>
                            <span class="small muted">{{ $booking->date->locale('id')->isoFormat('D MMM') }}</span>
                            <span class="small mono-num">{{ str_replace(':', '.', substr($booking->start_time, 0, 5)) }}-{{ str_replace(':', '.', substr($booking->end_time, 0, 5)) }}</span>
                        </div>
                        <div class="t2">
                            {{ $booking->user->name }}
                            @if($booking->decider)
                                &middot; {{ $booking->decider->name }}, {{ $booking->decided_at?->format('d/m H:i') }}
                            @endif
                        </div>
                    </div>
                    <div class="acts">
                        <span class="pill p-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection