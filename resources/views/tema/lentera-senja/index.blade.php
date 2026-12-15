@php
    $u = $undangan;
    $mini = request()->boolean('mini');
    $mulai = \Illuminate\Support\Carbon::parse($u->tanggal_acara->format('Y-m-d') . ' ' . substr($u->jam_mulai, 0, 5), 'Asia/Jakarta');
    $selesai = $u->jam_selesai ? \Illuminate\Support\Carbon::parse($u->tanggal_acara->format('Y-m-d') . ' ' . substr($u->jam_selesai, 0, 5), 'Asia/Jakarta') : $mulai->copy()->addHours(3);
    $kalender = 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $u->judul_acara . ' ' . $u->pasangan(),
        'dates' => $mulai->format('Ymd\THis') . '/' . $selesai->format('Ymd\THis'), 'ctz' => 'Asia/Jakarta',
        'location' => $u->nama_tempat . ', ' . $u->alamat_tempat,
    ]);
    $bisaIsi = $mode === 'publik' && $tamu && $tamu->exists;
    $aset = fn ($f) => asset('desain/lentera-senja/asli/' . $f);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#12263f">
    <meta name="description" content="Undangan pernikahan {{ $u->pasangan() }}">
    <title>{{ $u->pasangan() }} - Weddings</title>
    <link rel="icon" href="{{ $aset('assets/img/favicon.svg') }}" type="image/svg+xml">

    <!-- Font: serif untuk judul, sans-serif untuk isi -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Poppins:wght@300;400;500;600&display=swap">

    <!-- Bootstrap dipakai untuk grid, navbar, card, form, modal, carousel, dan toast -->
    <link rel="stylesheet" href="{{ $aset('bootstrap-5.3.8-dist/css/bootstrap.min.css') }}?v=20261213b">
    <link rel="stylesheet" href="{{ $aset('css/style.css') }}?v=20261213b">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
<style>
.bilah-contoh{position:fixed;inset:0 0 auto;z-index:9999;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(20,32,24,.92);color:#fff;font-size:.84rem;backdrop-filter:blur(8px);font-family:system-ui,sans-serif}
.bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
.bilah-contoh .bc-nama{opacity:.75}
.bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#24432f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
.bilah-contoh del{color:#b1392f;font-weight:500}
.bilah-draft{background:#8a5a16}
@media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
.toast-nesa{position:fixed;left:50%;top:64px;z-index:10000;transform:translateX(-50%);background:#24432f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;font-family:system-ui,sans-serif;text-align:center}
.toast-nesa.toast-galat{background:#9d2c22}
.hp{position:absolute!important;left:-10000px;width:1px;height:1px;overflow:hidden}
</style>
</head>
<body class="is-locked" tabindex="0">
@if($mode === 'contoh' && !$mini)
    <nav class="bilah-contoh" aria-label="Pratinjau tema">
        <a href="{{ route('tema.index') }}">@ikon('kembali') Tema</a>
        <span class="bc-nama">Contoh · {{ $template->nama_template }}</span>
        @auth
            @unless(auth()->user()->isAdmin())
                <form method="post" action="{{ route('pesanan.buat', $template) }}" data-aman>@csrf @include('partials.hp')
                    <button><del>@rupiah($template->harga)</del> @rupiah($template->hargaAkhir()) · Pesan</button></form>
            @endunless
        @else
            <a class="bc-pesan" href="{{ route('login', ['tema' => $template->slug]) }}"><del>@rupiah($template->harga)</del> @rupiah($template->hargaAkhir()) · Pesan</a>
        @endauth
    </nav>
@elseif($mode === 'pratinjau')
    <nav class="bilah-contoh bilah-draft"><a href="{{ route('editor', $u->pesanan) }}">@ikon('kembali') Editor</a><span>Pratinjau {{ $u->terbit ? '' : '· belum terbit' }}</span></nav>
@endif
@if(session('pesan_sukses') || $errors->any())
    <div class="toast-nesa {{ $errors->any() ? 'toast-galat' : '' }}" role="status">{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif


    <noscript>
        <p class="noscript-note">Aktifkan JavaScript untuk membuka undangan.</p>
    </noscript>

    <!-- Kumpulan ikon dan lentera yang dipakai ulang lewat <use> -->
    <svg class="sprite" aria-hidden="true" focusable="false">
        <symbol id="lantern" viewBox="0 0 100 170">
            <defs>
                <radialGradient id="lanternGlow" cx="50%" cy="50%" r="60%">
                    <stop offset="0%" stop-color="#fff1c4"/>
                    <stop offset="55%" stop-color="#f0c46c"/>
                    <stop offset="100%" stop-color="#c9822f"/>
                </radialGradient>
            </defs>
            <line x1="50" y1="0" x2="50" y2="22" stroke="#e0b25a" stroke-width="2"/>
            <rect x="34" y="22" width="32" height="8" rx="3" fill="#a2461f"/>
            <ellipse cx="50" cy="76" rx="42" ry="48" fill="url(#lanternGlow)" class="lantern-body"/>
            <path d="M50 28 C20 50 20 102 50 124 M50 28 C80 50 80 102 50 124 M50 28 V124" fill="none" stroke="#a2461f" stroke-width="1.5" opacity=".55"/>
            <rect x="34" y="122" width="32" height="8" rx="3" fill="#a2461f"/>
            <path d="M50 130 V158 M44 130 L42 154 M56 130 L58 154" stroke="#e0b25a" stroke-width="2" stroke-linecap="round"/>
        </symbol>
        <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="9.5" r="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/></symbol>
        <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
        <symbol id="i-copy" viewBox="0 0 24 24"><rect x="8.5" y="8.5" width="12" height="12" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M15.5 8.5V6A2.5 2.5 0 0 0 13 3.5H6A2.5 2.5 0 0 0 3.5 6v7A2.5 2.5 0 0 0 6 15.5h2.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
        <symbol id="i-play" viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5z" fill="currentColor"/></symbol>
        <symbol id="i-pause" viewBox="0 0 24 24"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/></symbol>
        <symbol id="wave" viewBox="0 0 1200 40" overflow="visible"><path d="M0 -60H1200V20Q1125 40 1050 20T900 20T750 20T600 20T450 20T300 20T150 20T0 20Z" fill="currentColor"/></symbol>
    </svg>

    <!-- F1: Cover. Tombol di sini memicu musik (browser memblokir audio otomatis) -->
    <section id="cover" class="cover" aria-label="Sampul undangan">
        <div class="stars" data-stars="46" aria-hidden="true"></div>
        <div class="cover-inner text-center">
            <p class="eyebrow">Undangan Pernikahan</p>
            <p class="cover-title">{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</p>
            <p class="cover-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>

            <button id="openBtn" class="lantern-button" type="button" aria-label="Nyalakan lentera untuk membuka undangan">
                <svg class="lantern-icon" aria-hidden="true"><use href="#lantern"/></svg>
                <span class="lantern-label">Nyalakan Lentera</span>
            </button>

            <div class="guest-block">
                <p>Kepada Yth. Bapak/Ibu/Saudara/i</p>
                <strong id="guestName">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong>
            </div>
            <p class="cover-hint">Ketuk lentera untuk membuka undangan &amp; menyalakan musik.</p>
        </div>
    </section>

    <!-- Seluruh isi undangan terkunci (inert) sampai lentera dinyalakan -->
    <div id="invitation" inert>

        <nav id="mainNav" class="navbar navbar-expand-md fixed-top site-nav" aria-label="Navigasi utama">
            <div class="container">
                <a class="navbar-brand" href="#hero">{{ $u->nama_pria }} {{ $u->nama_wanita }} <span>Weddings</span></a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navLinks" aria-controls="navLinks" aria-expanded="false" aria-label="Buka menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navLinks">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link" href="#couple">Mempelai</a></li>
                        <li class="nav-item"><a class="nav-link" href="#story">Cerita</a></li>
                        <li class="nav-item"><a class="nav-link" href="#event">Acara</a></li>
                        <li class="nav-item"><a class="nav-link" href="#gallery">Galeri</a></li>
                        <li class="nav-item"><a class="nav-link" href="#rsvp">RSVP</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- F3 dan F4: Hero dan countdown -->
        <header id="hero" class="hero">
            <div class="stars" data-stars="40" aria-hidden="true"></div>
            <svg class="drift drift-1" aria-hidden="true"><use href="#lantern"/></svg>
            <svg class="drift drift-2" aria-hidden="true"><use href="#lantern"/></svg>
            <svg class="drift drift-3" aria-hidden="true"><use href="#lantern"/></svg>

            <div class="container text-center hero-content">
                <p class="eyebrow">Selamat datang di hari bahagia kami</p>
                <h1 class="hero-title">{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</h1>
                <p class="hero-tagline">Dua cahaya kecil, satu lentera yang sama.</p>
                <p class="hero-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>

                <h2 class="countdown-title">Menuju Acara</h2>
                <div class="countdown row g-2 g-md-3 justify-content-center" role="timer" aria-label="Waktu menuju akad nikah">
                    <div class="col-6 col-md-3"><div class="count-box"><span id="cdDays">00</span><small>Hari</small></div></div>
                    <div class="col-6 col-md-3"><div class="count-box"><span id="cdHours">00</span><small>Jam</small></div></div>
                    <div class="col-6 col-md-3"><div class="count-box"><span id="cdMinutes">00</span><small>Menit</small></div></div>
                    <div class="col-6 col-md-3"><div class="count-box"><span id="cdSeconds">00</span><small>Detik</small></div></div>
                </div>
                <p id="cdMessage" class="countdown-message" aria-live="polite"></p>

                <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                    <a class="btn btn-lantern-solid w-100 w-md-auto" href="#rsvp">Konfirmasi hadir</a>
                    <a class="btn btn-lantern-outline w-100 w-md-auto" href="#event">Lihat acara</a>
                </div>
            </div>
        </header>

        <div class="wave wave--to-sand" aria-hidden="true">
            <svg class="wave-svg" aria-hidden="true" preserveAspectRatio="none"><use href="#wave"/></svg>
        </div>

        <main>
            <!-- Pembuka -->
            <section class="section section--sand pb-0" aria-labelledby="blessingTitle">
                <div class="container text-center narrow reveal">
                    <p class="eyebrow">Salam hangat</p>
                    <h2 id="blessingTitle" class="section-heading">Sebuah <em>undangan</em> dari hati.</h2>
                    <p class="lead-copy">Dengan hati yang penuh syukur, kami mengundang Bapak/Ibu/Saudara/i hadir melepas doa restu pada pernikahan kami.</p>
                    @if($u->kutipan)<p class="lead-copy"><em>{{ $u->kutipan }}</em></p>@endif
                </div>
            </section>

            <!-- F5: Profil mempelai (Bootstrap card) -->
            <section id="couple" class="section section--sand" aria-labelledby="coupleTitle">
                <div class="container">
                    <div class="section-title text-center reveal">
                        <span class="section-number">01</span>
                        <h2 id="coupleTitle" class="section-heading">Dua <em>Cahaya</em></h2>
                    </div>

                    <div class="row g-4 justify-content-center">
                        <div class="col-md-6 col-lg-5 reveal">
                            <article class="card couple-card h-100">
                                @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" class="card-img-top" alt="{{ $u->nama_wanita }}" width="400" height="500" style="object-fit:cover">@else<img src="{{ $aset('assets/img/couple-wanita.svg') }}" class="card-img-top" alt="Ilustrasi siluet mempelai wanita di dalam lengkung lentera" width="400" height="500">@endif
                                <div class="card-body text-center">
                                    <p class="eyebrow">Mempelai Wanita</p>
                                    <h3 class="card-title">{{ $u->nama_wanita }}</h3>
                                    @if($u->ortu_wanita)<p class="card-text">{{ $u->ortu_wanita }}</p>@endif
                                </div>
                            </article>
                        </div>
                        <div class="col-md-6 col-lg-5 reveal">
                            <article class="card couple-card h-100">
                                @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" class="card-img-top" alt="{{ $u->nama_pria }}" width="400" height="500" style="object-fit:cover">@else<img src="{{ $aset('assets/img/couple-pria.svg') }}" class="card-img-top" alt="Ilustrasi siluet mempelai pria di dalam lengkung lentera" width="400" height="500">@endif
                                <div class="card-body text-center">
                                    <p class="eyebrow">Mempelai Pria</p>
                                    <h3 class="card-title">{{ $u->nama_pria }}</h3>
                                    @if($u->ortu_pria)<p class="card-text">{{ $u->ortu_pria }}</p>@endif
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <div class="wave wave--to-navy" aria-hidden="true">
            <svg class="wave-svg" aria-hidden="true" preserveAspectRatio="none"><use href="#wave"/></svg>
        </div>

            <!-- F9: Kisah cinta (timeline) -->
            <section id="story" class="section section--navy" aria-labelledby="storyTitle">
                <div class="container">
                    <div class="section-title text-center reveal">
                        <span class="section-number">02</span>
                        <h2 id="storyTitle" class="section-heading">Kisah di <em>Senja</em></h2>
                    </div>

                    <ol class="timeline list-unstyled">
                        <li class="timeline-item reveal">
                            <time class="timeline-date">Musim hujan, 2021</time>
                            <h3>Pertemuan pertama</h3>
                            <p>Di sebuah pameran seni kampus, satu meminjam pulpen dan satu lagi lupa mengembalikannya. Obrolan singkat itu berlangsung sampai senja.</p>
                        </li>
                        <li class="timeline-item reveal">
                            <time class="timeline-date">2023</time>
                            <h3>Berjalan bersama</h3>
                            <p>Dari kopi yang selalu terlalu manis sampai jalan pulang yang diambil memutar, mereka belajar saling menunggu.</p>
                        </li>
                        <li class="timeline-item reveal">
                            <time class="timeline-date">2025</time>
                            <h3>Satu pertanyaan</h3>
                            <p>Di dermaga kecil saat matahari turun, sebuah lentera kertas dinyalakan dan satu pertanyaan dijawab dengan "ya".</p>
                        </li>
                        <li class="timeline-item reveal">
                            <time class="timeline-date">{{ $u->tanggal_acara->translatedFormat('j F Y') }}</time>
                            <h3>Hari bahagia</h3>
                            <p>Dua keluarga bertemu, dan lentera dinyalakan bersama untuk perjalanan yang baru.</p>
                        </li>
                    </ol>
                </div>
            </section>

            <div class="wave wave--to-sand" aria-hidden="true">
            <svg class="wave-svg" aria-hidden="true" preserveAspectRatio="none"><use href="#wave"/></svg>
        </div>

            <!-- F6 dan F15: Detail acara, Google Maps, dan kalender -->
            <section id="event" class="section section--sand" aria-labelledby="eventTitle">
                <div class="container">
                    <div class="section-title text-center reveal">
                        <span class="section-number">03</span>
                        <h2 id="eventTitle" class="section-heading">Di <em>Senja</em> yang sama.</h2>
                        <p class="lead-copy narrow mx-auto">Doa dan restu Anda adalah hadiah terindah kami — tanpa yang kami raih, lentera tidak akan pernah menyala.</p>
                    </div>

                    <div class="row g-4 justify-content-center">
                        <div class="col-md-6 col-lg-5 reveal">
                            <article class="card event-card h-100">
                                <div class="card-body">
                                    <p class="eyebrow">{{ $u->judul_acara }}</p>
                                    <h3 class="card-title">{{ substr($u->jam_mulai,0,5) }} &ndash; {{ $u->jam_selesai ? substr($u->jam_selesai,0,5) : 'selesai' }} WIB</h3>
                                    <p class="event-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
                                    <p class="card-text"><strong>{{ $u->nama_tempat }}</strong><br>{{ $u->alamat_tempat }}</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        @if($u->link_maps)<a class="btn btn-lantern-dark" href="{{ $u->link_maps }}" target="_blank" rel="noopener noreferrer"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg> Buka peta</a>@endif
                                        <a class="btn btn-lantern-line" href="{{ $kalender }}" target="_blank" rel="noopener noreferrer"><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg> Simpan tanggal</a>
                                    </div>
                                </div>
                            </article>
                        </div>
                        @foreach($u->acara as $a)
                        <div class="col-md-6 col-lg-5 reveal">
                            <article class="card event-card h-100">
                                <div class="card-body">
                                    <p class="eyebrow">{{ $a->nama_acara }}</p>
                                    <h3 class="card-title">{{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' – ' . substr($a->jam_selesai,0,5) : ' – selesai' }} WIB</h3>
                                    <p class="event-date">{{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
                                    <p class="card-text"><strong>{{ $a->lokasi }}</strong><br>{{ $a->alamat }}</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        @if($a->link_maps)<a class="btn btn-lantern-dark" href="{{ $a->link_maps }}" target="_blank" rel="noopener noreferrer"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg> Buka peta</a>@endif
                                    </div>
                                </div>
                            </article>
                        </div>
                        @endforeach
                    </div>
                    <p class="text-center dress-code reveal">Dress code: krem, terakota, atau biru laut.</p>
                </div>
            </section>

            <div class="wave wave--to-navy" aria-hidden="true">
            <svg class="wave-svg" aria-hidden="true" preserveAspectRatio="none"><use href="#wave"/></svg>
        </div>

            <!-- F10: Galeri (grid + modal Bootstrap berisi carousel) -->
            <section id="gallery" class="section section--navy" aria-labelledby="galleryTitle">
                <div class="container">
                    <div class="section-title text-center reveal">
                        <span class="section-number">04</span>
                        <h2 id="galleryTitle" class="section-heading">Potret <em>Senja</em></h2>
                        <p class="lead-copy narrow mx-auto">Ketuk salah satu gambar untuk memperbesarnya.</p>
                    </div>

                    <div id="galleryGrid" class="row g-2 g-md-3">
                        @if($u->galeri->isNotEmpty())
                            @foreach($u->galeri as $f)
                            <div class="col-6 col-md-4 reveal"><button type="button" class="gallery-tile" data-bs-toggle="modal" data-bs-target="#galleryModal" data-caption="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}"><img src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy"></button></div>
                            @endforeach
                        @else
                            <div class="col-6 col-md-4 reveal"><button type="button" class="gallery-tile" data-bs-toggle="modal" data-bs-target="#galleryModal" data-caption="Senja di tepi dermaga"><img src="{{ $aset('assets/img/gallery-1.svg') }}" alt="Ilustrasi matahari terbenam di atas laut" loading="lazy"></button></div>
                            <div class="col-6 col-md-4 reveal"><button type="button" class="gallery-tile" data-bs-toggle="modal" data-bs-target="#galleryModal" data-caption="Lentera pertama yang dinyalakan"><img src="{{ $aset('assets/img/gallery-2.svg') }}" alt="Ilustrasi lentera menyala di langit malam" loading="lazy"></button></div>
                            <div class="col-6 col-md-4 reveal"><button type="button" class="gallery-tile" data-bs-toggle="modal" data-bs-target="#galleryModal" data-caption="Langkah kecil di atas pasir"><img src="{{ $aset('assets/img/gallery-3.svg') }}" alt="Ilustrasi pantai pasir dengan ombak lembut" loading="lazy"></button></div>
                            <div class="col-6 col-md-4 reveal"><button type="button" class="gallery-tile" data-bs-toggle="modal" data-bs-target="#galleryModal" data-caption="Langit penuh bintang"><img src="{{ $aset('assets/img/gallery-4.svg') }}" alt="Ilustrasi langit malam bertabur bintang" loading="lazy"></button></div>
                            <div class="col-6 col-md-4 reveal"><button type="button" class="gallery-tile" data-bs-toggle="modal" data-bs-target="#galleryModal" data-caption="Jingga terakhir sebelum malam"><img src="{{ $aset('assets/img/gallery-5.svg') }}" alt="Ilustrasi langit jingga dengan dua lentera" loading="lazy"></button></div>
                            <div class="col-6 col-md-4 reveal"><button type="button" class="gallery-tile" data-bs-toggle="modal" data-bs-target="#galleryModal" data-caption="Pulang bersama cahaya"><img src="{{ $aset('assets/img/gallery-6.svg') }}" alt="Ilustrasi bulan di atas laut tenang" loading="lazy"></button></div>
                        @endif
                    </div>
                </div>
            </section>

            <div class="wave wave--to-sand" aria-hidden="true">
            <svg class="wave-svg" aria-hidden="true" preserveAspectRatio="none"><use href="#wave"/></svg>
        </div>

            <!-- F7: RSVP -->
            @if($tamu)
            <section id="rsvp" class="section section--sand" aria-labelledby="rsvpTitle">
                <div class="container">
                    <div class="row g-4 g-lg-5 align-items-start">
                        <div class="col-12 col-lg-5 reveal">
                            <span class="section-number">05</span>
                            <h2 id="rsvpTitle" class="section-heading">Kami menantikan <em>kehadiranmu.</em></h2>
                            <p class="lead-copy">Mohon konfirmasi kehadiran, agar kami dapat menyiapkan tempat dengan sepenuh hati untukmu.</p>
                        </div>
                        <div class="col-12 col-lg-6 offset-lg-1 reveal">
                            <form id="rsvpForm" class="invitation-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                                @csrf @include('partials.hp')
                                <div class="mb-3">
                                    <label for="rsvpName" class="form-label">Nama lengkap</label>
                                    <input id="rsvpName" type="text" class="form-control" value="{{ $tamu->nama_tamu }}" readonly>
                                    <div class="invalid-feedback">Nama wajib diisi (minimal 2 huruf).</div>
                                </div>
                                <div class="mb-3">
                                    <label for="rsvpAttendance" class="form-label">Konfirmasi kehadiran</label>
                                    <select id="rsvpAttendance" name="status_kehadiran" class="form-select" required>
                                        @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach
                                    </select>
                                    <div class="invalid-feedback">Pilih salah satu konfirmasi.</div>
                                </div>
                                <div id="guestCountGroup" class="mb-3">
                                    <label for="rsvpCount" class="form-label">Jumlah tamu (termasuk kamu)</label>
                                    <input id="rsvpCount" name="jumlah_orang" type="number" class="form-control" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" inputmode="numeric" required>
                                    <div class="invalid-feedback">Isi angka 1 sampai 5.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="rsvpWish" class="form-label">Ucapan &amp; doa <span class="text-muted">(opsional)</span></label>
                                    <textarea id="rsvpWish" name="isi_ucapan" class="form-control" rows="3" maxlength="350" placeholder="Tulis ucapan…">{{ old('isi_ucapan') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-lantern-dark w-100" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim konfirmasi' : 'Contoh — tidak dikirim' }}</button>
                                @if($tamu->rsvp)<p class="form-status">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
                                <p id="rsvpStatus" class="form-status" role="status" aria-live="polite"></p>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            @endif

            <!-- F12: Ucapan dan doa -->
            <section id="wishes" class="section section--sand pt-0" aria-labelledby="wishesTitle">
                <div class="container">
                    <hr class="section-rule">
                    <div class="section-title text-center reveal">
                        <h2 id="wishesTitle" class="section-heading">Titip <em>Kata</em></h2>
                        <p class="lead-copy narrow mx-auto">Kiriman doa dan ucapan terindah untuk kami.</p>
                    </div>

                    <div class="row g-4 g-lg-5">
                        <div class="col-12 col-lg-5 reveal">
                            @if($tamu)<form id="wishForm" class="invitation-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                                @csrf @include('partials.hp')
                                <input type="hidden" name="status_kehadiran" value="{{ $tamu->rsvp?->status_kehadiran ?? 'hadir' }}">
                                <input type="hidden" name="jumlah_orang" value="{{ max(1, $tamu->rsvp?->jumlah_orang ?? 1) }}">
                                <div class="mb-3">
                                    <label for="wishName" class="form-label">Nama pengirim</label>
                                    <input id="wishName" type="text" class="form-control" value="{{ $tamu->nama_tamu }}" readonly>
                                    <div class="invalid-feedback">Nama wajib diisi (minimal 2 huruf).</div>
                                </div>
                                <div class="mb-3">
                                    <label for="wishText" class="form-label">Ucapan dan doa</label>
                                    <textarea id="wishText" name="isi_ucapan" class="form-control" rows="4" minlength="5" maxlength="350" placeholder="Semoga lentera ini selalu menyala…" required></textarea>
                                    <div class="invalid-feedback">Ucapan minimal 5 karakter.</div>
                                    <small id="wishCounter" class="counter d-block text-end">0 / 350</small>
                                </div>
                                <button type="submit" class="btn btn-lantern-dark w-100" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim ucapan' : 'Contoh — tidak dikirim' }}</button>
                            </form>@endif
                        </div>
                        <div class="col-12 col-lg-6 offset-lg-1 reveal">
                            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                                <h3 class="wish-heading">Ucapan untuk kami</h3>
                                <span id="wishCount" class="counter">{{ $u->ucapan->count() }} ucapan</span>
                            </div>
                            <div id="wishList" class="wish-list" aria-live="polite">
                                @forelse($u->ucapan as $c)
                                <article class="wish-item"><strong>{{ $c->nama_pengirim }}</strong><small>{{ $c->tanggal_kirim->diffForHumans() }}</small><p>{{ $c->isi_ucapan }}</p></article>
                                @empty
                                <p class="lead-copy">Jadilah yang pertama memberi ucapan.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </section>


            @if($u->rekening->isNotEmpty())
            <section id="hadiah" class="section section--sand pt-0" aria-labelledby="hadiahTitle">
                <div class="container">
                    <hr class="section-rule">
                    <div class="section-title text-center reveal">
                        <h2 id="hadiahTitle" class="section-heading">Amplop <em>Digital</em></h2>
                        <p class="lead-copy narrow mx-auto">Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
                    </div>
                    <div class="row g-4 justify-content-center">
                        @foreach($u->rekening as $r)
                        <div class="col-md-6 col-lg-5 reveal">
                            <article class="card event-card h-100"><div class="card-body text-center">
                                <p class="eyebrow">{{ $r->nama_bank }}</p>
                                <h3 class="card-title" id="norek-{{ $loop->index }}">{{ $r->nomor_rekening }}</h3>
                                <p class="card-text">a.n. {{ $r->atas_nama }}</p>
                                <button type="button" class="btn btn-lantern-dark" data-copy="#norek-{{ $loop->index }}"><svg class="icon" aria-hidden="true"><use href="#i-copy"/></svg> Salin nomor</button>
                            </div></article>
                        </div>
                        @endforeach
                    </div>
                    @if($bisaIsi)
                    <div class="row justify-content-center mt-4"><div class="col-12 col-lg-6 reveal">
                        <details><summary class="text-center">Sudah kirim? Konfirmasi di sini</summary>
                        <form class="invitation-form mt-3" method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
                            @csrf @include('partials.hp')
                            <div class="mb-3"><label class="form-label" for="ampRek">Ke rekening</label>
                            <select id="ampRek" name="id_rekening" class="form-select" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
                            <div class="mb-3"><label class="form-label" for="ampNominal">Nominal (Rp)</label>
                            <input id="ampNominal" name="nominal" type="number" class="form-control" min="1000" step="1000" required></div>
                            <div class="mb-3"><label class="form-label" for="ampPesan">Pesan <span class="text-muted">(opsional)</span></label>
                            <input id="ampPesan" name="pesan" class="form-control" maxlength="255"></div>
                            <button class="btn btn-lantern-dark w-100">Kirim konfirmasi</button>
                        </form></details>
                    </div></div>
                    @endif
                </div>
            </section>
            @endif

            <div class="wave wave--to-navy" aria-hidden="true">
            <svg class="wave-svg" aria-hidden="true" preserveAspectRatio="none"><use href="#wave"/></svg>
        </div>

            <!-- Penutup -->
            <section id="closing" class="closing section--navy" aria-labelledby="closingTitle">
                <div class="stars" data-stars="40" aria-hidden="true"></div>
                <div class="container text-center reveal closing-content">
                    <svg class="closing-lantern" aria-hidden="true"><use href="#lantern"/></svg>
                    <h2 id="closingTitle" class="section-heading">Terima <em>Kasih</em></h2>
                    <p class="lead-copy narrow mx-auto">Sampai jumpa di bawah senja, saat lentera kami nyalakan bersama.</p>
                    <p class="closing-names">{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</p>
                </div>
            </section>
        </main>

        <footer class="site-footer">
            <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <span>{{ $u->pasangan() }} - Weddings</span><span><a href="{{ route('beranda') }}" target="_blank" rel="noopener">Dibuat dengan NESATECH</a></span>
                <span></span>
                <a href="#hero">Kembali ke atas</a>
            </div>
        </footer>
    </div>

    <!-- F2: Musik latar. src diisi dari assets/audio, diputar saat lentera dinyalakan -->
    <audio id="bgMusic" src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('assets/audio/lentera.mp3') }}" preload="none" loop></audio>
    <button id="musicBtn" class="music-btn" type="button" aria-label="Putar musik latar" aria-pressed="false" hidden>
        <svg class="icon" aria-hidden="true"><use id="musicIcon" href="#i-play"/></svg>
    </button>

    <!-- Toast Bootstrap untuk pesan singkat -->
    <div class="toast-container position-fixed bottom-0 start-50 translate-middle-x p-3">
        <div id="appToast" class="toast app-toast" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex">
                <div id="appToastBody" class="toast-body"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>
        </div>
    </div>

    <!-- Modal Bootstrap dengan carousel; slide dibuat oleh script.js dari kisi galeri -->
    <div id="galleryModal" class="modal fade gallery-modal" tabindex="-1" aria-labelledby="galleryCaption" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen">
            <div class="modal-content">
                <button type="button" class="btn-close btn-close-white gallery-close" data-bs-dismiss="modal" aria-label="Tutup foto"></button>
                <div id="galleryCarousel" class="carousel slide" data-bs-ride="false">
                    <div id="galleryCarouselInner" class="carousel-inner"></div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#galleryCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Sebelumnya</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#galleryCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Berikutnya</span>
                    </button>
                </div>
                <p id="galleryCaption" class="gallery-caption"></p>
            </div>
        </div>
    </div>

    <script src="{{ $aset('bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js') }}?v=20261213b"></script>
    <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
    <script src="{{ $aset('js/script.js') }}?v=20261213b"></script>
</body>
</html>
