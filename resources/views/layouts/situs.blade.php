<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <meta name="theme-color" content="#2d673e">
    <meta name="description" content="NESATECH Undangan Digital">
    <title>@yield('judul', 'NESATECH')</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/situs.css') }}?v=20261215-3">
    <script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
    <script>
    // Penjaga signature: form POST tidak boleh terkirim native sebelum nesa.js
    // (defer) siap memasang header Sign/X-Nesa-* — di halaman berat klik bisa
    // mendahului JS dan header signature hilang. Tahan, lalu kirim ulang
    // begitu nesa.js siap supaya selalu lewat fetch bertanda tangan.
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || f.tagName !== 'FORM' || (f.getAttribute('method') || 'get').toLowerCase() === 'get') return;
        if (window.Nesa && window.Nesa.headerAman) return; // nesa.js menangani
        e.preventDefault(); e.stopPropagation();
        var tombol = e.submitter, mulai = Date.now();
        (function tunggu() {
            if (window.Nesa && window.Nesa.headerAman) { f.requestSubmit(tombol || undefined); return; }
            if (Date.now() - mulai > 10000) { alert('Halaman belum siap. Muat ulang lalu coba lagi.'); return; }
            setTimeout(tunggu, 50);
        })();
    }, true);
    </script>
</head>
<body class="@yield('kelas-body')">
<a class="lewati" href="#isi">Lewati ke konten</a>
<header class="kepala" data-kepala>
    <div class="wadah kepala-isi">
        <a class="merek" href="{{ route('beranda') }}" aria-label="NESATECH beranda">
            <img src="{{ asset('img/logo.png') }}" alt="" width="26" height="33">
            <span>NESATECH</span>
        </a>
        <nav class="nav" id="nav" aria-label="Navigasi utama">
            <div class="nav-akun">
                @auth
                    @if(auth()->user()->isAdmin())
                        <a class="tombol tombol-kecil" href="{{ route('admin.dashboard') }}">Dashboard admin</a>
                    @else
                        <a class="avatar-link" href="{{ route('akun.index') }}"><span class="avatar">{{ auth()->user()->inisial() }}@if(auth()->user()->foto_profil)<img src="{{ route('akun.avatar') }}?v={{ auth()->user()->updated_at?->timestamp }}" alt="" data-avatar-img>@endif</span>Akun saya</a>
                    @endif
                    <form method="post" action="{{ route('keluar') }}">@csrf<button class="tautan-ikon" title="Keluar" aria-label="Keluar">@ikon('keluar')</button></form>
                @else
                    <a class="tombol tombol-kecil tombol-garis" href="{{ route('login') }}">Masuk</a>
                    <a class="tombol tombol-kecil" href="{{ route('daftar') }}">Daftar</a>
                @endauth
            </div>
        </nav>
        <button class="burger" type="button" aria-controls="nav" aria-expanded="false" aria-label="Menu" data-burger><span></span><span></span></button>
    </div>
</header>

@include('partials.notif')

<main id="isi">@yield('isi')</main>

<footer class="kaki">
    <div class="wadah kaki-grid">
        <div class="kaki-merek">
            <a class="merek" href="{{ route('beranda') }}"><img src="{{ asset('img/logo.png') }}" alt="" width="26" height="33"><span>NESATECH</span></a>
            <p>Undangan Digital</p>
            <a class="kaki-kontak" href="{{ \App\Models\Pengaturan::waLink() }}" target="_blank" rel="noopener">@ikon('wa') Hubungi kami</a>
        </div>
        <div>
            <h2>Jelajahi</h2>
            <a href="{{ route('tema.index') }}">Katalog tema</a>
            @if($situs['klaim_aktif'] && (!auth()->user() || auth()->user()->isAdmin() || auth()->user()->emailUnesa()))<a href="{{ route('beranda') }}#klaim">UNESA Spesial</a>@endif
            <a href="{{ route('beranda') }}#hubungi">Bantuan pemesanan</a>
        </div>
        <div>
            <h2>Akun</h2>
            @auth
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('akun.index') }}">{{ auth()->user()->isAdmin() ? 'Dashboard admin' : 'Akun saya' }}</a>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a href="{{ route('daftar') }}">Daftar</a>
            @endauth
        </div>
        <div>
            <h2>Kontak</h2>
            <a class="kaki-maps" href="https://maps.google.com/?q=UNESA+Ketintang+Surabaya" target="_blank" rel="noopener">@ikon('lokasi') Kampus UNESA Ketintang, Surabaya (lokasi pengembangan)</a>
            <a href="{{ \App\Models\Pengaturan::waLink() }}" target="_blank" rel="noopener">@ikon('wa') {{ \App\Models\Pengaturan::waTampil() }}</a>
        </div>
    </div>
    <div class="wadah kaki-sosial">
        <a href="https://instagram.com/{{ $situs['instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram NESATECH">@ikon('ig') <span>{{ '@' . $situs['instagram'] }}</span></a>
        <a href="{{ 'https://www.tiktok.com/@' . $situs['tiktok'] }}" target="_blank" rel="noopener" aria-label="TikTok NESATECH">@ikon('tiktok') <span>{{ '@' . $situs['tiktok'] }}</span></a>
    </div>
    <div class="wadah kaki-hak">
        <span>&copy; {{ date('Y') }} NESATECH. Hak cipta dilindungi.</span>
    </div>
</footer>

@include('partials.melayang')
@stack('skrip')
</body>
</html>
