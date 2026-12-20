@extends('layouts.app')

@section('title', 'Papan Ketersediaan')

@section('content')
    @php
        $huruf = ['kuliah' => 'K', 'dipinjam' => 'P', 'menunggu' => 'M', 'tutup' => 'T'];
        $nama = [
            'kuliah' => 'Kuliah',
            'dipinjam' => 'Dipinjam',
            'menunggu' => 'Menunggu',
            'tutup' => 'Tutup',
        ];
        $pilihanHari = collect(range(0, 13))->map(fn ($i) => $hariIni->addDays($i));
        if (! $pilihanHari->contains(fn ($d) => $d->isSameDay($tanggal))) {
            $pilihanHari = $pilihanHari->prepend($tanggal)->sort();
        }
    @endphp

    <div class="page-head">
        <div>
            <h1>Ketersediaan ruang</h1>
            <p class="sub">{{ $tanggal->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
        </div>

        <div class="right">
            <div class="seg" role="group" aria-label="Ganti hari">
                <a href="{{ route('board', ['tanggal' => $kemarin->toDateString()]) }}" rel="prev"
                   aria-label="Hari sebelumnya">&larr;</a>
                <a href="{{ route('board', ['tanggal' => $hariIni->toDateString()]) }}">Hari ini</a>
                <a href="{{ route('board', ['tanggal' => $besok->toDateString()]) }}" rel="next"
                   aria-label="Hari berikutnya">&rarr;</a>
            </div>

            <form method="get" action="{{ route('board') }}" style="margin:0">
                <label class="skip" for="tanggal">Pilih tanggal</label>
                <select id="tanggal" name="tanggal" onchange="this.form.submit()" style="width:auto;min-height:44px">
                    @foreach($pilihanHari as $hari)
                        <option value="{{ $hari->toDateString() }}" @selected($hari->isSameDay($tanggal))>
                            {{ $hari->isSameDay($hariIni) ? 'Hari ini, ' : '' }}{{ $hari->locale('id')->isoFormat('ddd, D MMM') }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="filters">
        <ul class="metrics">
            <li><b>{{ $totalRuang }}</b> ruang</li>
            <li><b>{{ round($totalSlotKosong * 0.5, 1) }}</b> jam tersedia</li>
        </ul>

        @if(count($lantaiTersedia) > 1)
            <div class="seg" role="group" aria-label="Saring lantai">
                <a href="{{ route('board', array_filter(['tanggal' => $tanggal->toDateString()])) }}"
                   class="{{ $lantai === null ? 'now' : '' }}">Semua</a>
                @foreach($lantaiTersedia as $l)
                    <a href="{{ route('board', ['tanggal' => $tanggal->toDateString(), 'lantai' => $l]) }}"
                       class="{{ $lantai === (int) $l ? 'now' : '' }}">Lantai {{ $l }}</a>
                @endforeach
            </div>
        @endif
    </div>

    <ul class="legend">
        <li><span class="key c-kosong" aria-hidden="true"></span> kosong, bisa diajukan</li>
        <li><span class="key c-kuliah" aria-hidden="true">K</span> kuliah</li>
        <li><span class="key c-dipinjam" aria-hidden="true">P</span> dipinjam</li>
        <li><span class="key c-menunggu" aria-hidden="true">M</span> menunggu</li>
        <li><span class="key c-tutup" aria-hidden="true">T</span> tutup</li>
        @if($slotSekarang !== null)
            <li><span class="now-key" aria-hidden="true"></span> jam sekarang</li>
        @endif
    </ul>

    @if($board->isEmpty())
        <div class="card empty">
            <h3>Belum ada ruang</h3>
            <p>Tambahkan ruang lewat seeder atau formulir admin.</p>
        </div>
    @else
        <div class="board-scroll-wrap card board-card">
            <div class="board-scroll">
                <table class="matrix">
                    <caption class="skip">Ketersediaan per slot 30 menit</caption>
                    <thead>
                    <tr>
                        <th class="room-col" scope="col">Ruang</th>
                        @foreach($slotLabels as $label)
                            @if($loop->index % 4 === 0)
                                <th scope="colgroup" colspan="4">{{ str_replace(':', '.', $label) }}</th>
                            @endif
                        @endforeach
                        <th scope="col">Jam kosong</th>
                        <th scope="col">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($board as $row)
                        <tr>
                            <th scope="row">
                                <span class="code">{{ $row['room']->code }}</span>
                                <span class="meta">{{ $row['room']->capacity }} kursi &middot; lantai {{ $row['room']->floor }}</span>
                            </th>

                            @foreach($row['runs'] as $run)
                                @php
                                    $lebar = $run['span'];
                                    $kelasGaris = $run['index'] % 2 === 0 ? 'hour-start' : '';
                                    $sedangBerjalan = $slotSekarang !== null
                                        && $run['start'] <= $menitSekarang
                                        && $menitSekarang < $run['end'];
                                @endphp

                                @if($run['status'] === 'kosong')
                                    <td colspan="{{ $lebar }}" class="run c-kosong {{ $kelasGaris }} {{ $sedangBerjalan ? 'now' : '' }}">
                                        @auth
                                            <a class="run-link"
                                               href="{{ route('peminjaman.index', ['ruang' => $row['room']->id, 'tanggal' => $tanggal->toDateString(), 'mulai' => \App\Services\AvailabilityService::minutesToLabel($run['start'])]) }}"
                                               title="Ajukan {{ $row['room']->code }} {{ str_replace(':', '.', $run['label']) }}">
                                                <span class="run-tip">{{ str_replace(':', '.', $run['label']) }}</span>
                                            </a>
                                        @else
                                            <a class="run-link" href="{{ route('login') }}"
                                               title="Masuk untuk mengajukan {{ $row['room']->code }} {{ str_replace(':', '.', $run['label']) }}">
                                                <span class="run-tip">{{ str_replace(':', '.', $run['label']) }}</span>
                                            </a>
                                        @endauth
                                    </td>
                                @else
                                    <td colspan="{{ $lebar }}" class="run c-{{ $run['status'] }} {{ $kelasGaris }} {{ $sedangBerjalan ? 'now' : '' }}"
                                        title="{{ $nama[$run['status']] }} {{ str_replace(':', '.', $run['label']) }}">
                                        @if($lebar >= 4)
                                            <span class="run-name">{{ $nama[$run['status']] }}</span>
                                        @else
                                            <span class="run-letter">{{ $huruf[$run['status']] }}</span>
                                        @endif
                                    </td>
                                @endif
                            @endforeach

                            <td class="mono-num" style="padding:0 12px;font-size:13px;white-space:nowrap">
                                {{ $row['free_hours'] }} jam
                            </td>
                            <td style="padding:0 10px 0 0;white-space:nowrap">
                                @if(empty($row['free_ranges']))
                                    <span class="small muted">penuh</span>
                                @else
                                    <a class="btn sm"
                                       href="{{ auth()->check()
                                            ? route('peminjaman.index', ['ruang' => $row['room']->id, 'tanggal' => $tanggal->toDateString(), 'mulai' => $row['free_ranges'][0]['start']])
                                            : route('login') }}"
                                       title="Ajukan {{ $row['room']->code }} mulai {{ str_replace(':', '.', $row['free_ranges'][0]['start']) }}">
                                        Ajukan
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="roomlist" style="margin-top:12px">
            @foreach($board as $row)
                <article class="roomcard">
                    <div class="row1">
                        <div>
                            <h3>{{ $row['room']->code }}</h3>
                            <div class="small muted">{{ $row['room']->capacity }} kursi &middot; lantai {{ $row['room']->floor }}</div>
                        </div>
                        <div class="small muted mono-num">{{ $row['free_hours'] }} jam tersedia</div>
                    </div>

                    @if(empty($row['free_ranges']))
                        <p class="none">Tidak ada slot kosong.</p>
                    @else
                        <div class="chips">
                            @foreach($row['free_ranges'] as $range)
                                <span class="chip">{{ str_replace(':', '.', $range['label']) }}</span>
                            @endforeach
                        </div>
                        @auth
                            <a class="btn soft sm" style="margin-top:11px"
                               href="{{ route('peminjaman.index', ['ruang' => $row['room']->id, 'tanggal' => $tanggal->toDateString(), 'mulai' => $row['free_ranges'][0]['start']]) }}">
                                Ajukan
                            </a>
                        @endauth
                    @endif

                    @if(! empty($row['busy_ranges']))
                        <div class="busy">
                            @foreach($row['busy_ranges'] as $r)
                                <span class="tag c-{{ $r['status'] }}">{{ $nama[$r['status']] ?? $r['status'] }}</span>
                                <span class="mono-num">{{ str_replace(':', '.', $r['label']) }}</span>
                            @endforeach
                        </div>
                    @endif
                </article>
            @endforeach

            @guest
                <a class="btn" href="{{ route('login') }}" style="justify-self:start">Masuk untuk mengajukan</a>
            @endguest
        </div>
    @endif
@endsection