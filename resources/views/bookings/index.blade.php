@extends('layouts.app')

@section('title', 'Peminjaman saya')

@php
    $slotMulai = [];
    $slotSelesai = [];
    for ($jam = 8 * 60; $jam < 18 * 60; $jam += 30) {
        $slotMulai[] = sprintf('%02d:%02d', intdiv($jam, 60), $jam % 60);
    }
    for ($jam = 8 * 60 + 30; $jam <= 18 * 60; $jam += 30) {
        $slotSelesai[] = sprintf('%02d:%02d', intdiv($jam, 60), $jam % 60);
    }

    $ruangTerpilih = old('room_id', request('ruang'));
    $tanggalTerpilih = old('date', request('tanggal', $defaultDate));
    $mulaiTerpilih = substr((string) old('start_time', request('mulai', '08:00')), 0, 5);

    // Jam selesai bawaan = mulai + 2 jam, dibatasi 18.00. Tanpa ini, mengeklik
    // slot 16.00 dari papan akan menghasilkan selesai 10.00 dan langsung ditolak.
    $selesaiBawaan = (function (string $mulai) {
        [$h, $m] = array_map('intval', explode(':', $mulai));
        $akhir = min($h * 60 + $m + 120, 18 * 60);

        return sprintf('%02d:%02d', intdiv($akhir, 60), $akhir % 60);
    })($mulaiTerpilih);

    $selesaiTerpilih = substr((string) old('end_time', $selesaiBawaan), 0, 5);

    $pilihanTanggal = collect(range(1, 30))->map(fn ($i) => \Carbon\CarbonImmutable::today()->addDays($i));
    if (! $pilihanTanggal->contains(fn ($d) => $d->toDateString() === $tanggalTerpilih)) {
        try {
            $pilihanTanggal = $pilihanTanggal->prepend(\Carbon\CarbonImmutable::parse($tanggalTerpilih))->sort();
        } catch (\Throwable) {
            // tanggal lama tidak valid: biarkan pilihan bawaan
        }
    }
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Peminjaman saya</h1>
            <p class="sub">Paling cepat besok, antara 08.00 dan 18.00, maksimal 4 jam per pengajuan.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert err" role="alert">
            <strong>Pengajuan belum tersimpan.</strong>
            <ul>
                @foreach($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="split">
        <form method="post" action="{{ route('peminjaman.store') }}" class="card pad" id="form-pengajuan">
            @csrf

            <h3 class="step">1 · Ruang dan tanggal</h3>

            <div class="grid6">
                <div class="field span3">
                    <label for="room_id">Ruang</label>
                    <select id="room_id" name="room_id" required>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}" @selected((string) $ruangTerpilih === (string) $room->id)>
                                {{ $room->code }} &middot; {{ $room->capacity }} kursi &middot; lantai {{ $room->floor }}
                            </option>
                        @endforeach
                    </select>
                    @error('room_id') <div class="err-msg">{{ $message }}</div> @enderror
                </div>

                <div class="field span3">
                    <label for="date">Tanggal</label>
                    <select id="date" name="date" required>
                        @foreach($pilihanTanggal as $hari)
                            <option value="{{ $hari->toDateString() }}" @selected($hari->toDateString() === $tanggalTerpilih)>
                                {{ $hari->locale('id')->isoFormat('ddd, D MMM Y') }}
                            </option>
                        @endforeach
                    </select>
                    @error('date') <div class="err-msg">{{ $message }}</div> @enderror
                </div>

            </div>

            <h3 class="step">2 · Jam pemakaian</h3>

            <div class="grid6">
                <div class="field span2">
                    <label for="start_time">Mulai</label>
                    <select id="start_time" name="start_time" required>
                        @foreach($slotMulai as $jam)
                            <option value="{{ $jam }}" @selected($mulaiTerpilih === $jam)>{{ str_replace(':', '.', $jam) }}</option>
                        @endforeach
                    </select>
                    @error('start_time') <div class="err-msg">{{ $message }}</div> @enderror
                </div>

                <div class="field span2">
                    <label for="end_time">Selesai</label>
                    <select id="end_time" name="end_time" required>
                        @foreach($slotSelesai as $jam)
                            <option value="{{ $jam }}" @selected($selesaiTerpilih === $jam)>{{ str_replace(':', '.', $jam) }}</option>
                        @endforeach
                    </select>
                    @error('end_time') <div class="err-msg">{{ $message }}</div> @enderror
                </div>

                <div class="field span2">
                    <label for="activity_type">Jenis</label>
                    <select id="activity_type" name="activity_type">
                        <option value="akademik" @selected(old('activity_type', 'akademik') === 'akademik')>Akademik</option>
                        <option value="organisasi" @selected(old('activity_type') === 'organisasi')>Organisasi</option>
                        <option value="rapat" @selected(old('activity_type') === 'rapat')>Rapat</option>
                        <option value="lainnya" @selected(old('activity_type') === 'lainnya')>Lainnya</option>
                    </select>
                </div>
            </div>

            <h3 class="step">3 · Keperluan</h3>

            <div class="field">
                <div class="preview">
                    <div class="preview-head">
                        <span class="preview-title">Ketersediaan</span>
                        <span class="preview-meta" id="pratinjau-meta">&nbsp;</span>
                    </div>

                    <div class="bar" id="bar" aria-hidden="true"></div>
                    <div class="bar-axis" aria-hidden="true">
                        <span>08</span><span>10</span><span>12</span><span>14</span><span>16</span><span>18</span>
                    </div>

                    <div class="preview-foot">
                        <span id="pratinjau-waktu">Memuat.</span>
                        <span id="pratinjau-catatan" aria-live="polite"></span>
                    </div>
                </div>
            </div>

            <div class="field">
                <label for="purpose">Keperluan</label>
                <textarea id="purpose" name="purpose" maxlength="180" required
                          placeholder="Tulis keperluan">{{ old('purpose') }}</textarea>
                @error('purpose') <div class="err-msg">{{ $message }}</div> @enderror
            </div>

            <div class="ringkas" id="ringkasan" aria-live="polite"></div>

            <button class="btn" type="submit" id="tombol-kirim">Kirim pengajuan</button>
        </form>

        <section class="card" aria-labelledby="judul-riwayat">
            <div style="padding:16px 16px 10px">
                <h2 id="judul-riwayat">Riwayat</h2>
            </div>

            @if($bookings->isEmpty())
                <div class="empty" style="padding-top:4px">
                    <p>Belum ada pengajuan.</p>
                </div>
            @else
                <div class="rows" style="padding-top:0">
                    @foreach($bookings as $booking)
                        <div class="row-item">
                            <div class="main">
                                <div class="t1">
                                    <b>{{ $booking->room->code }}</b>
                                    <span class="pill p-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span>
                                </div>
                                <div class="t2 mono-num">
                                    {{ $booking->date->locale('id')->isoFormat('ddd, D MMM Y') }} &middot;
                                    {{ str_replace(':', '.', substr($booking->start_time, 0, 5)) }}-{{ str_replace(':', '.', substr($booking->end_time, 0, 5)) }}
                                </div>
                                <div class="t2">{{ $booking->purpose }}</div>
                                @if($booking->note)
                                    <div class="t2">Catatan: {{ $booking->note }}</div>
                                @endif
                            </div>
                            @if($booking->status === \App\Models\Booking::STATUS_MENUNGGU)
                                <div class="acts">
                                    <form method="post" action="{{ route('peminjaman.cancel', $booking) }}" class="batal-form">
                                        @csrf
                                        <button class="btn ghost sm" type="submit">Batalkan</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <script>
        (function () {
            const ruang = document.getElementById('room_id');
            const tanggal = document.getElementById('date');
            const mulai = document.getElementById('start_time');
            const selesai = document.getElementById('end_time');
            const bar = document.getElementById('bar');
            const waktu = document.getElementById('pratinjau-waktu');
            const catatan = document.getElementById('pratinjau-catatan');
            const meta = document.getElementById('pratinjau-meta');
            const form = document.getElementById('form-pengajuan');
            const tombol = document.getElementById('tombol-kirim');

            let slotData = [];

            const kata = { kosong: 'Kosong', kuliah: 'Kuliah', dipinjam: 'Dipinjam', menunggu: 'Menunggu', tutup: 'Ditutup' };
            const menit = (t) => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
            const titik = (t) => t.replace(':', '.');

            function gambarBar() {
                bar.innerHTML = '';
                const m1 = menit(mulai.value);
                const m2 = menit(selesai.value);

                slotData.forEach(function (s) {
                    const el = document.createElement('span');
                    el.className = 's-' + s.status;
                    const a = menit(s.start);
                    if (a >= m1 && a < m2) {
                        el.classList.add('dipilih');
                        if (s.status !== 'kosong') { el.classList.add('konflik'); }
                    }
                    el.title = titik(s.start) + '-' + titik(s.end) + ' ' + (kata[s.status] || s.status);
                    bar.appendChild(el);
                });
            }

            function tulisRingkasan() {
                const el = document.getElementById('ringkasan');
                if (!el) { return; }
                const ruangTeks = ruang.options[ruang.selectedIndex]?.text.split('·')[0].trim() || '-';
                const tanggalTeks = tanggal.options[tanggal.selectedIndex]?.text.trim() || '-';
                el.innerHTML = 'Akan diajukan: <b>' + ruangTeks + '</b> · ' + tanggalTeks +
                    ' · <b>' + titik(mulai.value) + '-' + titik(selesai.value) + '</b>';
            }

            function cekPilihan() {
                const m1 = menit(mulai.value);
                const m2 = menit(selesai.value);
                const durasi = (m2 - m1) / 60;

                tulisRingkasan();

                catatan.textContent = '';
                catatan.className = '';

                if (m2 <= m1) {
                    catatan.textContent = 'Jam selesai harus setelah jam mulai.';
                    catatan.classList.add('warn');
                    setTombol(false);
                    return;
                }

                if (durasi > 4) {
                    catatan.textContent = 'Durasi ' + durasi + ' jam, maksimal 4 jam.';
                    catatan.classList.add('warn');
                    setTombol(false);
                    return;
                }

                const bentrok = slotData.find(function (s) {
                    return s.status !== 'kosong' && menit(s.start) < m2 && m1 < menit(s.end);
                });

                if (bentrok) {
                    catatan.textContent = titik(mulai.value) + '-' + titik(selesai.value) + ' ' +
                        (kata[bentrok.status] || bentrok.status).toLowerCase() + ', pilih jam lain.';
                    catatan.classList.add('warn');
                    setTombol(false, bentrok);
                } else {
                    catatan.textContent = durasi + ' jam, tersedia.';
                    catatan.classList.add('ok');
                    setTombol(true);
                }
            }

            // Tombol hanya dimatikan saat JavaScript benar-benar menemukan bentrok.
            // Tanpa JavaScript, tombol tetap aktif dan server yang menolak.
            function setTombol(boleh, alasan) {
                tombol.disabled = !boleh;
                tombol.title = boleh ? '' : 'Pilih jam yang kosong dulu';
            }

            async function muat() {
                if (!ruang.value || !tanggal.value) { return; }
                waktu.textContent = 'Memuat.';
                meta.textContent = '';
                try {
                    const url = new URL('{{ route('ketersediaan') }}', window.location.origin);
                    url.searchParams.set('ruang', ruang.value);
                    url.searchParams.set('tanggal', tanggal.value);
                    const resp = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!resp.ok) { throw new Error(resp.status); }
                    const d = await resp.json();
                    slotData = d.slots;

                    const bebas = d.free_ranges.map(r => titik(r.start) + '-' + titik(r.end));
                    waktu.textContent = bebas.length ? 'Kosong ' + bebas.join(', ') : 'Tidak ada slot kosong.';
                    meta.textContent = d.ruang.code + ' · ' + new Date(d.tanggal).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
                    gambarBar();
                    cekPilihan();
                } catch (e) {
                    waktu.textContent = 'Ketersediaan tidak termuat, pengajuan tetap diperiksa di server.';
                    bar.innerHTML = '';
                }
            }

            ruang.addEventListener('change', function () { muat(); });
            tanggal.addEventListener('change', function () { muat(); });
            mulai.addEventListener('change', function () { gambarBar(); cekPilihan(); });
            selesai.addEventListener('change', function () { gambarBar(); cekPilihan(); });
            muat();

            form.addEventListener('submit', function () {
                tombol.disabled = true;
                tombol.textContent = 'Mengirim...';
            });

            document.querySelectorAll('.batal-form').forEach(function (f) {
                f.addEventListener('submit', function () {
                    const b = f.querySelector('button');
                    b.disabled = true;
                    b.textContent = 'Membatalkan...';
                });
            });
        })();
    </script>
@endsection