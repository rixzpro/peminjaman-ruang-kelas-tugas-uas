@extends('layouts.app')

@section('title', 'Impor jadwal')

@section('content')
    <div class="page-head">
        <div>
            <h1>Impor jadwal</h1>
            <p class="sub">Berkas CSV dari BAAK. Baris rusak dilaporkan, baris sehat tetap masuk.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert err" role="alert">
            @foreach($errors->all() as $pesan)
                <div>{{ $pesan }}</div>
            @endforeach
        </div>
    @endif

    <form method="post" action="{{ route('impor.store') }}" enctype="multipart/form-data" class="card pad" style="max-width:620px">
        @csrf
        <div class="field">
            <label for="file">Berkas CSV</label>
            <input type="file" id="file" name="file" accept=".csv,text/csv" required>
            <div class="hint">
                Kolom: course_code, course_name, lecturer, day_of_week (1-7), start_time, end_time, room_code
            </div>
        </div>
        <button class="btn" type="submit" id="tombol-impor">Impor</button>
    </form>

    @if($result)
        <h2 style="margin:22px 0 10px">Hasil</h2>
        <div class="alert {{ $result['imported'] === $result['total'] ? 'ok' : 'warn' }}" role="status">
            {{ $result['imported'] }} dari {{ $result['total'] }} baris masuk.
        </div>

        <div class="card rows">
            @foreach($result['rows'] as $row)
                <div class="row-item">
                    <div class="main">
                        <div class="t1">
                            <b>Baris {{ $row['line'] }}</b>
                            <span class="pill {{ $row['status'] === 'masuk' ? 'p-disetujui' : 'p-ditolak' }}">{{ $row['status'] }}</span>
                        </div>
                        @if($row['message'])
                            <div class="t2">{{ $row['message'] }}</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <script>
        (function () {
            const form = document.querySelector('form[enctype]');
            const tombol = document.getElementById('tombol-impor');
            if (form && tombol) {
                form.addEventListener('submit', function () {
                    tombol.disabled = true;
                    tombol.textContent = 'Mengimpor...';
                });
            }
        })();
    </script>
@endsection