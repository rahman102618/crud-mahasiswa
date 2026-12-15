<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('judul', 'Admin')</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=20261207-3">
    <script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
</head>
<body class="hal-admin">
@php
    $menunggu = \App\Models\Pembayaran::where('status', 'menunggu')->whereNotNull('bukti')->count();
    $menu = [
        'Operasional' => [
            ['admin.dashboard', 'admin.dashboard', 'grid', 'Dashboard', null],
            ['admin.pesanan.index', 'admin.pesanan.*', 'struk', 'Pesanan', null],
            ['admin.pembayaran.index', 'admin.pembayaran.*', 'kartu', 'Pembayaran', $menunggu ?: null],
            ['admin.undangan.index', 'admin.undangan.*', 'surat', 'Undangan', null],
        ],
        'Katalog' => [
            ['admin.tema.index', 'admin.tema.*', 'palet', 'Tema', null],
            ['admin.review.index', 'admin.review.*', 'bintang', 'Review', null],
        ],
        'Pengguna' => [
            ['admin.pengguna.index', 'admin.pengguna.*', 'user', 'Pengguna', null],
            ['admin.klaim.index', 'admin.klaim.*', 'toga', 'Klaim UNESA', null],
        ],
        'Sistem' => [
            ['admin.laporan', 'admin.laporan', 'grafik', 'Laporan', null],
            ['admin.keamanan.index', 'admin.keamanan.*', 'perisai', 'Keamanan', null],
            ['admin.pengaturan', 'admin.pengaturan*', 'gear', 'Pengaturan', null],
        ],
    ];
@endphp
<div class="app">
    <aside class="sisi" id="sisi">
        <a class="sisi-merek" href="{{ route('admin.dashboard') }}">
            <img src="{{ asset('img/logo.png') }}" alt="" width="22" height="28">
            <span>NESATECH</span><small>admin</small>
        </a>
        <nav class="sisi-nav" aria-label="Menu admin">
            @foreach($menu as $grup => $item)
                <p class="sisi-grup">{{ $grup }}</p>
                @foreach($item as [$route, $pola, $ikon, $label, $badge])
                    <a href="{{ route($route) }}" @if(request()->routeIs($pola)) aria-current="page" @endif>
                        @ikon($ikon)<span>{{ $label }}</span>@if($badge)<b class="sisi-badge">{{ $badge }}</b>@endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="sisi-kaki">
            <a href="{{ route('beranda') }}" target="_blank">@ikon('luar')<span>Lihat situs</span></a>
            <form method="post" action="{{ route('keluar') }}">@csrf<button>@ikon('keluar')<span>Keluar</span></button></form>
        </div>
    </aside>

    <div class="utama">
        <header class="atas">
            <button class="atas-menu" type="button" aria-controls="sisi" aria-label="Menu" data-sisi>@ikon('menu')</button>
            <div class="atas-judul">
                <span class="mono">{{ now()->translatedFormat('l, d M Y') }}</span>
                <strong>@yield('judul', 'Admin')</strong>
            </div>
            <div class="atas-kanan">
                @if($menunggu)
                    <a class="atas-alert" href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}"><i></i>{{ $menunggu }} bukti menunggu</a>
                @endif
                <span class="atas-user"><span class="av av-logo"><img src="{{ asset('img/logo.png') }}" alt="NESATECH"></span><span>{{ \Illuminate\Support\Str::words(auth()->user()->nama, 2, '') }}</span></span>
            </div>
        </header>

        @if(session('pesan_sukses') || session('pesan_error') || $errors->any())
            <div class="kilat {{ session('pesan_error') || $errors->any() ? 'kilat-galat' : '' }}" role="status" data-notif>
                @ikon(session('pesan_error') || $errors->any() ? 'x' : 'cek')
                <div>{{ session('pesan_sukses') ?? session('pesan_error') }}@foreach($errors->all() as $g)<p>{{ $g }}</p>@endforeach</div>
                <button type="button" data-tutup aria-label="Tutup">@ikon('x')</button>
            </div>
        @endif

        <main class="isi">@yield('isi')</main>
    </div>
</div>
<script>
document.querySelector('[data-sisi]')?.addEventListener('click', () => document.body.classList.toggle('sisi-buka'));
</script>
@stack('skrip')
</body>
</html>
