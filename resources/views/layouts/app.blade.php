<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Peminjaman Ruang Kelas')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#1d4ed8">
    <style>
        :root {
            /* Palet biru dominan. Setiap pasangan diukur, bukan diperkirakan:
               ink 17,85:1 · muted 5,64:1 · putih di atas biru 6,70:1. */
            --surface: #ffffff;
            --page: #f4f7fc;
            --ink: #0f172a;
            --muted: #5a6880;
            --line: #dde5f0;
            --line-strong: #c3cfe0;
            --accent: #1d4ed8;
            --accent-hover: #1e40af;
            --accent-soft: #e8effd;
            --danger: #b3261e;

            --s-kosong-bg: #e7f0fe;   --s-kosong-ink: #1d4ed8;
            --s-kuliah-bg: #e8edf5;   --s-kuliah-ink: #33415c;
            --s-dipinjam-bg: #fff0dc; --s-dipinjam-ink: #8a4b08;
            --s-menunggu-bg: #fef6cf; --s-menunggu-ink: #6b5300;
            --s-tutup-bg: #fbe0e0;    --s-tutup-ink: #8f1f1f;

            --sans: "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif;
            --r-card: 10px;
            --r-ctl: 8px;
            --shadow: 0 1px 2px rgba(14, 21, 33, .06), 0 1px 3px rgba(14, 21, 33, .04);
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0; background: var(--page); color: var(--ink);
            font: 15px/1.55 var(--sans);
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; text-underline-offset: 2px; }
        h1 { font-size: 24px; font-weight: 600; letter-spacing: -0.015em; margin: 0; }
        h2 { font-size: 16px; font-weight: 600; margin: 0; }
        h3 { font-size: 14.5px; font-weight: 600; margin: 0; }
        p { margin: 0; }
        .muted { color: var(--muted); }
        .small { font-size: 13px; }
        .mono-num { font-variant-numeric: tabular-nums; }

        .skip {
            position: absolute; left: -9999px; top: 10px; background: var(--ink); color: #fff;
            padding: 12px 16px; border-radius: var(--r-ctl); z-index: 60; font-size: 14px;
            min-height: 44px; display: inline-flex; align-items: center;
        }
        .skip:focus { left: 12px; }

        /* Kepala aplikasi menempel: tombol tanggal harus terjangkau saat matriks digulir. */
        header.app {
            position: sticky; top: 0; z-index: 40; background: var(--surface);
            border-bottom: 1px solid var(--line);
        }
        .shell { max-width: 1200px; margin: 0 auto; padding: 0 16px; }
        header.app .bar { display: flex; align-items: center; gap: 14px; height: 58px; }
        .brand { display: inline-flex; align-items: center; gap: 9px; color: var(--ink); font-weight: 600; min-height: 44px; padding-right: 4px; }
        .brand:hover { text-decoration: none; }
        .brand .mark { width: 28px; height: 28px; display: block; border-radius: 7px; }
        .brand .name { font-size: 14.5px; white-space: nowrap; }
        nav.app-nav { display: flex; gap: 2px; margin-left: auto; }
        nav.app-nav a, nav.app-nav button {
            font: inherit; font-size: 14px; color: var(--muted); background: none; border: 0;
            padding: 10px 12px; min-height: 44px; border-radius: var(--r-ctl);
            display: inline-flex; align-items: center; cursor: pointer;
        }
        nav.app-nav a:hover, nav.app-nav button:hover { background: #f1f3f7; color: var(--ink); text-decoration: none; }
        nav.app-nav a[aria-current="page"] { background: var(--accent-soft); color: var(--accent); font-weight: 600; }
        .user { display: flex; align-items: center; gap: 10px; padding-left: 10px; border-left: 1px solid var(--line); }
        .user .who { font-size: 13px; color: var(--muted); white-space: nowrap; }
        .avatar {
            width: 30px; height: 30px; border-radius: 999px; background: #eef1f6; color: #3a4657;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700;
        }

        main { padding: 22px 0 60px; }
        .page-head { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; margin-bottom: 18px; }
        .page-head .sub { color: var(--muted); font-size: 14px; margin-top: 3px; }
        .page-head .right { margin-left: auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

        .card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r-card); }
        .card.pad { padding: 18px; }

        .step { font-size: 13px; font-weight: 600; color: var(--muted); margin: 2px 0 10px;
                letter-spacing: .02em; }
        .ringkas { font-size: 13.5px; color: var(--muted); margin: 0 0 12px; padding: 10px 12px;
                   background: #f7f9fb; border: 1px dashed var(--line-strong); border-radius: var(--r-ctl); }
        .ringkas b { color: var(--ink); font-weight: 600; }
        .btn {
            font: inherit; font-size: 14px; font-weight: 600; cursor: pointer;
            background: var(--accent); color: #fff; border: 1px solid var(--accent);
            min-height: 44px; padding: 10px 15px; border-radius: var(--r-ctl);
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        }
        .btn:hover { background: var(--accent-hover); border-color: var(--accent-hover); }
        .btn:active { transform: translateY(1px); }
        .btn.ghost { background: var(--surface); color: var(--ink); border-color: var(--line-strong); }
        .btn.ghost:hover { background: #f1f3f7; }
        .btn.soft { background: var(--accent-soft); color: var(--accent); border-color: transparent; }
        .btn.soft:hover { background: #dcefe8; }
        .btn.danger { background: var(--surface); color: var(--danger); border-color: #f0c9cb; }
        .btn.danger:hover { background: #fdeaea; }
        .btn[disabled] { opacity: .65; cursor: not-allowed; }
        .btn.sm { min-height: 44px; padding: 8px 12px; font-size: 13px; }

        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #2b3543; }
        input, select, textarea {
            width: 100%; font: inherit; font-size: 14.5px; color: var(--ink); background: var(--surface);
            border: 1px solid var(--line-strong); border-radius: var(--r-ctl);
            padding: 10px 11px; min-height: 44px;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--accent); }
        textarea { min-height: 84px; resize: vertical; }
        .field { margin-bottom: 14px; }
        .hint { font-size: 12.5px; color: var(--muted); margin-top: 5px; }
        .err-msg { font-size: 12.5px; color: var(--danger); margin-top: 5px; font-weight: 600; }
        .grid2 { display: grid; gap: 14px; grid-template-columns: 1fr 1fr; }
        .grid3 { display: grid; gap: 14px; grid-template-columns: repeat(3, 1fr); }
        .grid6 { display: grid; gap: 14px; grid-template-columns: repeat(6, minmax(0, 1fr)); }
        .span2 { grid-column: span 2; }
        .span3 { grid-column: span 3; }
        @media (max-width: 760px) {
            .grid6 { grid-template-columns: 1fr; }
            .span2, .span3 { grid-column: 1 / -1; }
        }

        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible,
        textarea:focus-visible, summary:focus-visible {
            outline: 2px solid var(--ink); outline-offset: 2px;
        }

        .alert { border-radius: var(--r-ctl); padding: 11px 13px; font-size: 14px; margin-bottom: 16px; border: 1px solid; }
        .alert.ok { background: var(--accent-soft); border-color: #b7dfd2; color: #075247; }
        .alert.warn { background: var(--s-menunggu-bg); border-color: #e9d99a; color: var(--s-menunggu-ink); }
        .alert.err { background: #fdeaea; border-color: #f0c9cb; color: #8f1f1f; }
        .alert ul { margin: 6px 0 0 18px; padding: 0; }

        /* Papan */
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .seg { display: inline-flex; border: 1px solid var(--line-strong); border-radius: var(--r-ctl); overflow: hidden; background: var(--surface); }
        .seg a, .seg button {
            font: inherit; font-size: 13.5px; color: var(--ink); background: none; border: 0;
            padding: 10px 13px; min-height: 44px; display: inline-flex; align-items: center;
            cursor: pointer; border-right: 1px solid var(--line);
        }
        .seg a:last-child, .seg button:last-child { border-right: 0; }
        .seg a:hover, .seg button:hover { background: #f1f3f7; text-decoration: none; }
        .seg .now { font-weight: 600; color: var(--accent); }
        .date-jump { display: flex; gap: 6px; align-items: center; }
        .date-jump input { width: auto; min-height: 44px; }

        .filters { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
        .filters .metrics { margin: 0; }
        .seg a.now { background: var(--accent-soft); color: var(--accent); font-weight: 600; }
        .metrics { display: flex; flex-wrap: wrap; gap: 30px; margin: 0 0 16px; padding: 0; list-style: none; }
        .metrics li { font-size: 13px; color: var(--muted); min-width: 74px; }
        .metrics b { display: block; font-size: 20px; color: var(--ink); font-weight: 600; letter-spacing: -0.015em; }

        .board-card { overflow: hidden; }
        .board-scroll { overflow-x: auto; }
        table.matrix { border-collapse: separate; border-spacing: 0; width: 100%; min-width: 980px; font-size: 12.5px; }
        table.matrix th, table.matrix td { padding: 0; text-align: center; }
        /* Kepala tabel sengaja TIDAK lengket: 15 ruang tidak butuh, dan posisi sticky
           di bawah header aplikasi membuat baris pertama tampak tertutup saat digulir. */
        table.matrix thead th {
            background: #fbfcfd; color: var(--muted);
            font-size: 12px; font-weight: 600; padding: 10px 0; border-bottom: 1px solid var(--line-strong);
        }
        table.matrix thead th.room-col {
            text-align: left; padding-left: 14px; min-width: 172px; left: 0; z-index: 5;
            border-right: 1px solid var(--line);
        }
        table.matrix tbody th {
            position: sticky; left: 0; z-index: 2; background: var(--surface); text-align: left;
            padding: 9px 14px; border-bottom: 1px solid var(--line); border-right: 1px solid var(--line);
            min-width: 172px; font-weight: 500;
        }
        table.matrix tbody tr:hover th { background: #fbfcfd; }
        table.matrix tbody tr:hover td { background: #fbfcfd; }
        table.matrix tbody th .code { font-weight: 600; font-size: 13.5px; display: block; }
        table.matrix tbody th .meta { font-size: 12px; color: var(--muted); display: block; }
        table.matrix tbody td { border-bottom: 1px solid var(--line); height: 36px; }
        table.matrix tbody td.hour-start { border-left: 1px solid var(--line-strong); }
        table.matrix tbody td:last-child { padding-right: 4px !important; }
        td.run { padding: 0; height: 36px; font-weight: 600; font-size: 11.5px; }
        .run-link {
            display: flex; align-items: center; justify-content: center;
            height: 36px; text-decoration: none; color: var(--s-kosong-ink);
        }
        .run-link:hover { background: #d9ece3; }
        .run-link:focus-visible { outline-offset: -3px; }
        .run-tip { font-size: 11px; font-weight: 600; opacity: 0; }
        .run-link:hover .run-tip, .run-link:focus-visible .run-tip { opacity: 1; }
        td.run.now { box-shadow: inset 3px 0 0 0 var(--accent); }
        a.run-link.now { background: #d8e6fd; }
        .now-key { display: inline-block; width: 3px; height: 20px; background: var(--accent); border-radius: 2px; }
        .run-name { font-size: 11.5px; }
        .run-letter { font-size: 11.5px; }
        .c-kosong { background: var(--s-kosong-bg); }
        .c-kuliah { background: var(--s-kuliah-bg); color: var(--s-kuliah-ink); }
        .c-dipinjam { background: var(--s-dipinjam-bg); color: var(--s-dipinjam-ink); }
        .c-menunggu { background: var(--s-menunggu-bg); color: var(--s-menunggu-ink); }
        .c-tutup { background: var(--s-tutup-bg); color: var(--s-tutup-ink); }

        .legend { display: flex; flex-wrap: wrap; gap: 6px 12px; margin: 0 0 14px; padding: 0; list-style: none; }
        .legend li { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; color: var(--muted); }
        .key {
            display: inline-flex; align-items: center; justify-content: center;
            width: 24px; height: 20px; border-radius: 4px; font-size: 11px; font-weight: 700;
            border: 1px solid rgba(14, 21, 33, .12);
        }

        /* Daftar ruang: tampilan ponsel */
        .roomlist { display: none; gap: 10px; }
        .roomcard { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r-card); padding: 14px; }
        .roomcard .row1 { display: flex; justify-content: space-between; gap: 10px; align-items: baseline; }
        .roomcard .free { margin-top: 8px; font-size: 13.5px; }
        .roomcard .free b { font-variant-numeric: tabular-nums; font-weight: 600; }
        .roomcard .none { margin-top: 8px; font-size: 13.5px; color: var(--muted); }
        .chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 9px; }
        .busy { display: flex; flex-wrap: wrap; gap: 5px 7px; align-items: center; margin-top: 9px; font-size: 12.5px; color: var(--muted); }
        .busy .tag { padding: 2px 7px; border-radius: 4px; font-weight: 600; font-size: 11.5px; }
        .chip {
            font-size: 12.5px; padding: 3px 8px; border-radius: 6px;
            background: var(--s-kosong-bg); color: var(--s-kosong-ink); font-variant-numeric: tabular-nums;
            font-weight: 600;
        }

        /* Daftar baris */
        .rows { padding: 4px 16px; }
        .row-item { display: flex; gap: 12px; align-items: flex-start; padding: 13px 0; border-bottom: 1px solid var(--line); }
        .row-item:last-child { border-bottom: 0; }
        .row-item .main { min-width: 0; flex: 1; }
        .row-item .t1 { display: flex; flex-wrap: wrap; gap: 8px; align-items: baseline; }
        .row-item .t1 b { font-weight: 600; }
        .row-item .t2 { font-size: 13px; color: var(--muted); margin-top: 2px; }
        .row-item .acts { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .row-item .acts form { margin: 0; display: flex; gap: 8px; align-items: center; }
        .row-item .acts input[type=text] { width: 168px; min-height: 44px; font-size: 13px; }

        .pill { display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .p-menunggu { background: var(--s-menunggu-bg); color: var(--s-menunggu-ink); }
        .p-disetujui { background: var(--s-kosong-bg); color: var(--s-kosong-ink); }
        .p-ditolak { background: var(--s-tutup-bg); color: var(--s-tutup-ink); }
        .p-dibatalkan { background: var(--s-kuliah-bg); color: var(--s-kuliah-ink); }

        .split { display: grid; gap: 18px; grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr); align-items: start; }
        .stack > * + * { margin-top: 16px; }

        /* Pratinjau ketersediaan di formulir */
        .preview { border: 1px solid var(--line); border-radius: var(--r-ctl); padding: 12px 13px; background: #fbfcfd; }
        .preview-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
        .preview-title { font-size: 13px; font-weight: 600; }
        .preview-meta { font-size: 12.5px; color: var(--muted); }
        .preview-foot { margin-top: 9px; font-size: 13px; color: var(--muted); display: grid; gap: 3px; }
        .preview-foot .warn { color: #8a4b08; font-weight: 600; }
        .preview-foot .ok { color: var(--accent); font-weight: 600; }
        .bar { display: flex; gap: 2px; margin-top: 10px; }
        .bar span { flex: 1; height: 10px; border-radius: 2px; }
        .bar span.dipilih { outline: 2px solid var(--ink); outline-offset: 1px; }
        .bar span.dipilih.konflik { outline-color: var(--danger); }
        .bar-axis { display: flex; justify-content: space-between; margin-top: 5px; font-size: 11.5px; color: var(--muted); font-variant-numeric: tabular-nums; }
        .bar .s-kosong { background: #b9dfd2; }
        .bar .s-kuliah { background: #c9d0db; }
        .bar .s-dipinjam { background: #f0c896; }
        .bar .s-menunggu { background: #ecd98a; }
        .bar .s-tutup { background: #eeb8b8; }

        .empty { padding: 26px 18px; text-align: center; }
        .empty h3 { margin-bottom: 4px; }
        .empty p { color: var(--muted); font-size: 13.5px; }

        .auth-wrap { min-height: calc(100vh - 58px - 60px); display: flex; align-items: center; justify-content: center; padding: 30px 16px; }
        .auth { width: 100%; max-width: 400px; }
        .auth .brand { justify-content: center; margin-bottom: 18px; }

        @media (prefers-reduced-motion: no-preference) {
            a, button, .cell, .row-item { transition: background-color 120ms ease, color 120ms ease, box-shadow 120ms ease; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }

        @media (max-width: 980px) {
            .split { grid-template-columns: 1fr; }
        }
        @media (max-width: 759px) {
            .board-scroll-wrap { display: none; }
            .roomlist { display: grid; }
            .grid2, .grid3 { grid-template-columns: 1fr; }
            header.app .bar { height: auto; padding: 10px 0; flex-wrap: wrap; }
            nav.app-nav { order: 3; width: 100%; margin-left: 0; overflow-x: auto; }
            table.matrix thead th { top: 0; }
        }
        @media (min-width: 760px) { .roomlist { display: none; } }
        @media (max-width: 560px) {
            .row-item { flex-direction: column; }
            .row-item .acts { width: 100%; }
            .row-item .acts input[type=text] { width: 100%; }
            .user .who { display: none; }
        }
    </style>
</head>
<body>
<a class="skip" href="#konten">Lompat ke isi</a>

<header class="app">
    <div class="shell bar">
        <a class="brand" href="{{ route('board') }}">
            <img class="mark" src="{{ asset('icon.svg') }}" alt="" width="28" height="28">
            <span class="name">Ruang Kelas</span>
        </a>

        <nav class="app-nav" aria-label="Navigasi utama">
            <a href="{{ route('board') }}" @if(request()->routeIs('board', 'board.alias')) aria-current="page" @endif>Papan</a>
            @auth
                <a href="{{ route('peminjaman.index') }}" @if(request()->routeIs('peminjaman.*')) aria-current="page" @endif>Peminjaman saya</a>
                @can('decide-bookings')
                    <a href="{{ route('kelola.index') }}" @if(request()->routeIs('kelola.*')) aria-current="page" @endif>Kelola</a>
                @endcan
                @can('import-schedules')
                    <a href="{{ route('impor.index') }}" @if(request()->routeIs('impor.*')) aria-current="page" @endif>Impor jadwal</a>
                @endcan
            @else
                <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
            @endauth
        </nav>

        @auth
            <a class="btn sm" href="{{ route('peminjaman.index') }}" style="margin-left:6px">Ajukan</a>
            <div class="user">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 2)) }}</span>
                <span class="who">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}" style="margin:0">
                    @csrf
                    <button class="btn ghost sm" type="submit">Keluar</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main class="shell" id="konten">
    @if(session('status'))
        <div class="alert ok" role="status" style="margin-top:16px">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>