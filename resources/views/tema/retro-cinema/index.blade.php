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
    $aset = fn ($f) => asset('desain/retro-cinema/asli/' . $f);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Undangan Pernikahan – {{ $u->pasangan() }}</title>
  <meta name="description" content="Undangan Pernikahan {{ $u->pasangan() }}" />

  <!-- =====================================================
       BOOTSTRAP 5.3.8 (Lokal)
  ====================================================== -->
  <link href="{{ $aset('bootstrap-5.3.8-dist/css/bootstrap.min.css') }}?v=20261213b" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />

  <!-- =====================================================
       GOOGLE FONTS
  ====================================================== -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400;1,500&family=Montserrat:wght@300;400;500;600&family=Great+Vibes&display=swap" rel="stylesheet" />

  <!-- =====================================================
       ANIMATE ON SCROLL (AOS)
  ====================================================== -->
  <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css" />

  <!-- Custom CSS -->
  <link rel="stylesheet" href="{{ $aset('styleUndangan.css') }}?v=20261213b" />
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
<body>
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


  <!-- ====================================================
       COVER / LANDING SCREEN
  ==================================================== -->
  <section id="cover-screen" class="cover-screen d-flex flex-column align-items-center justify-content-center text-center">

    <!-- Dekorasi Bunga SVG Atas -->
    <div class="floral-top" aria-hidden="true">
      <svg viewBox="0 0 500 200" xmlns="http://www.w3.org/2000/svg" width="500" height="200">
        <!-- Ranting kiri -->
        <path d="M10,190 Q80,120 160,80 Q200,60 230,100" stroke="var(--accent-color)" stroke-width="1.5" fill="none" opacity="0.7"/>
        <ellipse cx="130" cy="95" rx="18" ry="10" fill="var(--floral-color)" opacity="0.5" transform="rotate(-30,130,95)"/>
        <ellipse cx="165" cy="75" rx="14" ry="8" fill="var(--floral-color)" opacity="0.6" transform="rotate(-50,165,75)"/>
        <ellipse cx="100" cy="115" rx="16" ry="9" fill="var(--floral-color2)" opacity="0.4" transform="rotate(10,100,115)"/>
        <circle cx="175" cy="68" r="6" fill="var(--petal-color)" opacity="0.8"/>
        <circle cx="143" cy="85" r="4" fill="var(--petal-color)" opacity="0.7"/>
        <!-- Ranting kanan (mirror) -->
        <path d="M490,190 Q420,120 340,80 Q300,60 270,100" stroke="var(--accent-color)" stroke-width="1.5" fill="none" opacity="0.7"/>
        <ellipse cx="370" cy="95" rx="18" ry="10" fill="var(--floral-color)" opacity="0.5" transform="rotate(30,370,95)"/>
        <ellipse cx="335" cy="75" rx="14" ry="8" fill="var(--floral-color)" opacity="0.6" transform="rotate(50,335,75)"/>
        <ellipse cx="400" cy="115" rx="16" ry="9" fill="var(--floral-color2)" opacity="0.4" transform="rotate(-10,400,115)"/>
        <circle cx="325" cy="68" r="6" fill="var(--petal-color)" opacity="0.8"/>
        <circle cx="357" cy="85" r="4" fill="var(--petal-color)" opacity="0.7"/>
        <!-- Bunga tengah atas -->
        <circle cx="250" cy="40" r="20" fill="var(--floral-color)" opacity="0.3"/>
        <circle cx="250" cy="40" r="10" fill="var(--petal-color)" opacity="0.6"/>
        <circle cx="250" cy="40" r="5" fill="var(--accent-color)" opacity="0.9"/>
        <ellipse cx="230" cy="28" rx="10" ry="6" fill="var(--floral-color2)" opacity="0.5" transform="rotate(-40,230,28)"/>
        <ellipse cx="270" cy="28" rx="10" ry="6" fill="var(--floral-color2)" opacity="0.5" transform="rotate(40,270,28)"/>
      </svg>
    </div>

    <!-- Badge -->
    <div class="cover-badge" data-aos="fade-down" data-aos-delay="200">
      <span>THE WEDDING OF</span>
    </div>

    <!-- Nama Pasangan -->
    <h1 class="couple-name" data-aos="zoom-in" data-aos-delay="400">
      {{ $u->nama_pria }} <span class="amp">&amp;</span> {{ $u->nama_wanita }}
    </h1>

    <!-- Sub teks -->
    <p class="cover-date" data-aos="fade-up" data-aos-delay="600">
      {{ $u->tanggal_acara->translatedFormat('l, j F Y') }}
    </p>
    <p class="cover-venue" data-aos="fade-up" data-aos-delay="700">
      {{ $u->nama_tempat }}
    </p>

    <!-- Separator garis dekoratif -->
    <div class="sep-line" data-aos="fade-up" data-aos-delay="800">
      <svg width="200" height="20" viewBox="0 0 200 20"><line x1="0" y1="10" x2="80" y2="10" stroke="var(--accent-color)" stroke-width="1"/><circle cx="100" cy="10" r="4" fill="var(--accent-color)"/><line x1="120" y1="10" x2="200" y2="10" stroke="var(--accent-color)" stroke-width="1"/></svg>
    </div>

    <p class="cover-venue" data-aos="fade-up" data-aos-delay="900">Kepada Yth. <strong>{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong></p>

    <!-- Tombol buka undangan -->
    <button id="btnOpen" class="btn-open" data-aos="fade-up" data-aos-delay="1000">
      <i class="bi bi-envelope-heart me-2"></i> Buka Undangan
    </button>

    <!-- Musik / Petunjuk scroll -->
    <p class="scroll-hint" data-aos="fade" data-aos-delay="1200">
      <i class="bi bi-music-note-beamed me-1"></i> Musik pengiring tersedia
    </p>
  </section>

  <!-- ====================================================
       MAIN CONTENT (Awalnya tersembunyi, muncul setelah klik)
  ==================================================== -->
  <div id="mainContent" class="main-content d-none">

    <!-- ---- NAVBAR MINI ---- -->
    <nav class="wedding-nav navbar navbar-expand-lg fixed-top">
      <div class="container-fluid justify-content-center gap-3 gap-lg-5">
        <a class="nav-link-item" href="#section-couple">Mempelai</a>
        <a class="nav-link-item" href="#section-story">Kisah Cinta</a>
        <a class="nav-link-item" href="#section-event">Acara</a>
        <a class="nav-link-item" href="#section-gallery">Galeri</a>
        <a class="nav-link-item" href="#section-rsvp">RSVP</a>
        <a class="nav-link-item" href="#section-gift">Hadiah</a>
      </div>
    </nav>

    <!-- ================================================
         SECTION BANNER PEMBUKA (fullscreen)
    ================================================= -->
    <section id="section-banner" class="section-banner">
      <!-- Video Background YouTube -->
      <div class="banner-video-wrapper">
        <iframe
          src="https://www.youtube-nocookie.com/embed/SjhSCk7B-iE?autoplay=1&mute=1&loop=1&playlist=SjhSCk7B-iE&controls=0&showinfo=0&rel=0&modestbranding=1"
          title="Banner Video"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen>
        </iframe>
      </div>
      <div class="banner-overlay"></div>

      <div class="banner-content">
        <span class="banner-label">THE WEDDING OF</span>
        <h2 class="banner-names">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h2>
        <p class="banner-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
        <div class="banner-sep">
          <svg width="160" height="16" viewBox="0 0 160 16"><line x1="0" y1="8" x2="62" y2="8" stroke="rgba(201,168,76,0.7)" stroke-width="1"/><circle cx="80" cy="8" r="3.5" fill="rgba(201,168,76,0.9)"/><line x1="98" y1="8" x2="160" y2="8" stroke="rgba(201,168,76,0.7)" stroke-width="1"/></svg>
        </div>
      </div>

      <!-- Scroll ke bawah indicator -->
      <div class="scroll-down-hint" onclick="document.getElementById('section-hero').scrollIntoView({behavior:'smooth'})">
        <span class="scroll-down-text">Scroll ke Bawah</span>
        <div class="scroll-down-arrow">
          <i class="bi bi-chevron-down"></i>
        </div>
      </div>
    </section>

    <!-- ================================================
         SECTION 1: HERO / FOTO UTAMA
    ================================================= -->
    <section id="section-hero" class="section-hero d-flex align-items-center justify-content-center">
      <div class="hero-photo-wrapper" data-aos="zoom-in">
        @if($u->foto_sampul)<img src="{{ route('undangan.media',[$u,'foto_sampul']) }}" alt="Foto {{ $u->pasangan() }}" class="hero-photo" id="heroPhoto" />@else<img src="{{ $aset('Image/netral-hero.svg') }}" alt="Ornamen bunga" class="hero-photo" id="heroPhoto" />@endif
        <div class="hero-photo-border"></div>
      </div>
      <div class="hero-text ms-lg-5 text-center text-lg-start" data-aos="fade-left" data-aos-delay="200">
        <span class="section-label">Dengan Segala Kebahagiaan</span>
        <h2 class="section-title-script">Kami Mengundang</h2>
        <p class="hero-desc">
          {{ $u->kutipan ?: 'Bismillahirrahmanirrahim. Dengan memohon Rahmat dan Ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam acara pernikahan kami.' }}
        </p>
        <div class="sep-ornament">❧</div>
      </div>
    </section>

    <!-- ================================================
         SECTION 2: MEMPELAI
    ================================================= -->
    <section id="section-couple" class="section-couple py-5">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <span class="section-label">Mempelai</span>
          <h2 class="section-title-script">Dua Jiwa, Satu Ikatan</h2>
        </div>
        <div class="row align-items-center gy-5">

          <!-- Mempelai Pria -->
          <div class="col-md-5 text-center" data-aos="fade-right">
            <div class="couple-photo-frame mx-auto">
              @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="Foto {{ $u->nama_pria }}" id="photoPria" />@else<img src="{{ $aset('Image/netral-2.svg') }}" alt="Ornamen mempelai pria" id="photoPria" />@endif
            </div>
            <div class="couple-info mt-4">
              <h3 class="couple-name-card">{{ $u->nama_pria }}</h3>
              @if($u->ortu_pria)<p class="couple-parents">{{ $u->ortu_pria }}</p>@endif
              <div class="couple-socials">
                <a href="#" class="social-link"><i class="bi bi-instagram"></i></a>
                <a href="#" class="social-link"><i class="bi bi-facebook"></i></a>
              </div>
            </div>
          </div>

          <!-- Ornamen & -->
          <div class="col-md-2 text-center" data-aos="zoom-in" data-aos-delay="200">
            <div class="couple-and">
              <span class="script-and">&amp;</span>
              <svg class="and-ornament" viewBox="0 0 60 120" width="60" height="120">
                <path d="M30,5 Q50,30 30,55 Q10,80 30,115" stroke="var(--accent-color)" stroke-width="1" fill="none" opacity="0.6"/>
                <circle cx="30" cy="5" r="3" fill="var(--accent-color)" opacity="0.8"/>
                <circle cx="30" cy="115" r="3" fill="var(--accent-color)" opacity="0.8"/>
              </svg>
            </div>
          </div>

          <!-- Mempelai Wanita -->
          <div class="col-md-5 text-center" data-aos="fade-left">
            <div class="couple-photo-frame mx-auto">
              @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="Foto {{ $u->nama_wanita }}" id="photoWanita" />@else<img src="{{ $aset('Image/netral-3.svg') }}" alt="Ornamen mempelai wanita" id="photoWanita" />@endif
            </div>
            <div class="couple-info mt-4">
              <h3 class="couple-name-card">{{ $u->nama_wanita }}</h3>
              @if($u->ortu_wanita)<p class="couple-parents">{{ $u->ortu_wanita }}</p>@endif
              <div class="couple-socials">
                <a href="#" class="social-link"><i class="bi bi-instagram"></i></a>
                <a href="#" class="social-link"><i class="bi bi-facebook"></i></a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================================================
         SECTION 3: KISAH CINTA / LOVE STORY
    ================================================= -->
    <section id="section-story" class="section-story py-5">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <span class="section-label">Our Story</span>
          <h2 class="section-title-script">Kisah Cinta Kami</h2>
        </div>
        <div class="timeline">

          <!-- Item 1 -->
          <div class="timeline-item" data-aos="fade-right">
            <div class="timeline-icon"><i class="bi bi-heart-fill"></i></div>
            <div class="timeline-content">
              <span class="timeline-date">2020</span>
              <h4>Pertemuan Pertama</h4>
              <p>Kami bertemu pertama kali dan obrolan singkat itu terasa begitu berkesan.</p>
            </div>
          </div>

          <!-- Item 2 -->
          <div class="timeline-item right" data-aos="fade-left">
            <div class="timeline-icon"><i class="bi bi-chat-heart-fill"></i></div>
            <div class="timeline-content">
              <span class="timeline-date">2020</span>
              <h4>Mulai Dekat</h4>
              <p>Setelah pertemuan pertama, kami semakin dekat dan menyadari ada perasaan yang lebih dari sekadar teman.</p>
            </div>
          </div>

          <!-- Item 3 -->
          <div class="timeline-item" data-aos="fade-right">
            <div class="timeline-icon"><i class="bi bi-person-hearts"></i></div>
            <div class="timeline-content">
              <span class="timeline-date">2020</span>
              <h4>Resmi Berpacaran</h4>
              <p>Di suatu hari, {{ $u->nama_pria }} mengungkapkan perasaannya dan {{ $u->nama_wanita }} pun menerimanya dengan senyuman.</p>
            </div>
          </div>

          <!-- Item 4 -->
          <div class="timeline-item right" data-aos="fade-left">
            <div class="timeline-icon"><i class="bi bi-gem"></i></div>
            <div class="timeline-content">
              <span class="timeline-date">2025</span>
              <h4>Lamaran</h4>
              <p>Dengan penuh keberanian dan cinta, {{ $u->nama_pria }} melamar {{ $u->nama_wanita }} di depan keluarga kedua belah pihak.</p>
            </div>
          </div>

          <!-- Item 5 -->
          <div class="timeline-item" data-aos="fade-right">
            <div class="timeline-icon"><i class="bi bi-ring"></i></div>
            <div class="timeline-content">
              <span class="timeline-date">2026</span>
              <h4>Hari Istimewa</h4>
              <p>Kini tibalah hari yang kami tunggu-tunggu. Menyatukan dua hati dalam satu ikatan suci pernikahan.</p>
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- ================================================
         SECTION 4: INFO ACARA
    ================================================= -->
    <section id="section-event" class="section-event py-5">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <span class="section-label">Tanggal & Tempat</span>
          <h2 class="section-title-script">Detail Acara</h2>
        </div>

        <!-- Countdown -->
        <div class="countdown-wrapper text-center mb-5" data-aos="zoom-in">
          <p class="countdown-label">Menghitung Hari Bahagia</p>
          <div class="countdown d-flex justify-content-center gap-3 gap-md-4" id="countdown">
            <div class="countdown-box"><span id="cntDays">00</span><small>Hari</small></div>
            <div class="countdown-sep">:</div>
            <div class="countdown-box"><span id="cntHours">00</span><small>Jam</small></div>
            <div class="countdown-sep">:</div>
            <div class="countdown-box"><span id="cntMins">00</span><small>Menit</small></div>
            <div class="countdown-sep">:</div>
            <div class="countdown-box"><span id="cntSecs">00</span><small>Detik</small></div>
          </div>
        </div>

        <div class="row gy-4 justify-content-center">
          <div class="col-md-6" data-aos="fade-right">
            <div class="event-card h-100">
              <div class="event-icon"><i class="bi bi-moon-stars-fill"></i></div>
              <h3 class="event-title">{{ $u->judul_acara }}</h3>
              <div class="event-detail"><i class="bi bi-calendar3 me-2"></i>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</div>
              <div class="event-detail"><i class="bi bi-clock me-2"></i>{{ substr($u->jam_mulai,0,5) }} – {{ $u->jam_selesai ? substr($u->jam_selesai,0,5) . ' WIB' : 'selesai' }}</div>
              <div class="event-detail"><i class="bi bi-geo-alt-fill me-2"></i>{{ $u->nama_tempat }}, {{ $u->alamat_tempat }}</div>
              <div class="d-flex flex-wrap justify-content-center gap-2">
                @if($u->link_maps)<a href="{{ $u->link_maps }}" target="_blank" rel="noopener noreferrer" class="btn-maps mt-3"><i class="bi bi-map me-2"></i>Lihat di Maps</a>@endif
                <a href="{{ $kalender }}" target="_blank" rel="noopener noreferrer" class="btn-maps mt-3"><i class="bi bi-calendar-plus me-2"></i>Simpan tanggal</a>
              </div>
            </div>
          </div>
          @foreach($u->acara as $a)
          <div class="col-md-6" data-aos="fade-left">
            <div class="event-card h-100">
              <div class="event-icon"><i class="bi bi-stars"></i></div>
              <h3 class="event-title">{{ $a->nama_acara }}</h3>
              <div class="event-detail"><i class="bi bi-calendar3 me-2"></i>{{ $a->tanggal->translatedFormat('l, j F Y') }}</div>
              <div class="event-detail"><i class="bi bi-clock me-2"></i>{{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' – ' . substr($a->jam_selesai,0,5) . ' WIB' : ' – selesai' }}</div>
              <div class="event-detail"><i class="bi bi-geo-alt-fill me-2"></i>{{ $a->lokasi }}, {{ $a->alamat }}</div>
              @if($a->link_maps)<a href="{{ $a->link_maps }}" target="_blank" rel="noopener noreferrer" class="btn-maps mt-3"><i class="bi bi-map me-2"></i>Lihat di Maps</a>@endif
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- ================================================
         SECTION 5: GALERI FOTO
    ================================================= -->
    <section id="section-gallery" class="section-gallery py-5">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <span class="section-label">Foto</span>
          <h2 class="section-title-script">Galeri Kenangan</h2>
        </div>
        <div class="row g-3">
          @if($u->galeri->isNotEmpty())
            @foreach($u->galeri as $f)
            <div class="col-6 col-md-4" data-aos="zoom-in">
              <div class="gallery-item" onclick="openLightbox(this)">
                <img src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy"/>
                <div class="gallery-overlay"><i class="bi bi-zoom-in"></i></div>
              </div>
            </div>
            @endforeach
          @else
            @for($i = 1; $i <= 6; $i++)
            <div class="col-6 col-md-4" data-aos="zoom-in">
              <div class="gallery-item" onclick="openLightbox(this)">
                <img src="{{ $aset('Image/netral-' . $i . '.svg') }}" alt="Ornamen bunga {{ $i }}" loading="lazy"/>
                <div class="gallery-overlay"><i class="bi bi-zoom-in"></i></div>
              </div>
            </div>
            @endfor
          @endif
        </div>
      </div>
    </section>

    <!-- Lightbox Modal -->
    <div id="lightbox" class="lightbox-overlay" onclick="closeLightbox()">
      <button class="lightbox-close" onclick="closeLightbox()">&times;</button>
      <img id="lightboxImg" src="" alt="Foto diperbesar" />
    </div>

    <!-- ================================================
         SECTION 6: UCAPAN AL-QURAN / QUOTE
    ================================================= -->
    <section class="section-quote py-5">
      <div class="container">
        <div class="quote-card text-center" data-aos="fade-up">
          <div class="quote-ornament">❝</div>
          <p class="quote-arabic">وَمِنْ آيَاتِهِ أَنْ خَلَقَ لَكُم مِّنْ أَنفُسِكُمْ أَزْوَاجًا لِّتَسْكُنُوا إِلَيْهَا وَجَعَلَ بَيْنَكُم مَّوَدَّةً وَرَحْمَةً</p>
          <p class="quote-trans">{{ $u->kutipan ?: '"Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu istri-istri dari jenismu sendiri supaya kamu cenderung dan merasa tenteram kepadanya, dan dijadikan-Nya di antaramu rasa kasih dan sayang."' }}</p>
          <p class="quote-source">– QS. Ar-Rum: 21</p>
        </div>
      </div>
    </section>

    <!-- ================================================
         SECTION 7: RSVP
    ================================================= -->
    @if($tamu)
    <section id="section-rsvp" class="section-rsvp py-5">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <span class="section-label">Konfirmasi Kehadiran</span>
          <h2 class="section-title-script">RSVP</h2>
        </div>
        <div class="row justify-content-center">
          <div class="col-lg-7" data-aos="fade-up" data-aos-delay="100">
            <div class="rsvp-card">
              <form id="rsvpForm" onsubmit="submitRSVP(event)" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                @csrf @include('partials.hp')
                <div class="mb-3">
                  <label for="rsvpName" class="form-label-custom">Nama Lengkap *</label>
                  <input type="text" class="form-control-custom" id="rsvpName" value="{{ $tamu->nama_tamu }}" readonly />
                </div>
                <div class="mb-3">
                  <label class="form-label-custom">Kehadiran *</label>
                  <div class="attendance-options d-flex gap-3 flex-wrap">
                    @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)
                    <label class="attendance-option">
                      <input type="radio" name="status_kehadiran" value="{{ $nilai }}" @checked(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai) required />
                      <span><i class="bi bi-check-circle-fill me-1"></i> {{ $label }}</span>
                    </label>
                    @endforeach
                  </div>
                </div>
                <div class="mb-3">
                  <label for="rsvpGuests" class="form-label-custom">Jumlah Tamu</label>
                  <select class="form-control-custom" id="rsvpGuests" name="jumlah_orang">
                    <option value="1" @selected(old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) == 1)>1 orang</option>
                    <option value="2" @selected(old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) == 2)>2 orang</option>
                    <option value="3" @selected(old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) == 3)>3 orang</option>
                    <option value="4" @selected(old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) == 4)>4 orang</option>
                    <option value="5" @selected(old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) == 5)>5 orang</option>
                  </select>
                </div>
                <div class="mb-4">
                  <label for="rsvpMsg" class="form-label-custom">Ucapan & Doa</label>
                  <textarea class="form-control-custom" id="rsvpMsg" name="isi_ucapan" rows="3" maxlength="350" placeholder="Tulis ucapan selamat dan doa untuk mempelai...">{{ old('isi_ucapan') }}</textarea>
                </div>
                <button type="submit" class="btn-submit w-100" @disabled(!$bisaIsi)>
                  <i class="bi bi-send-fill me-2"></i> {{ $bisaIsi ? 'Kirim Konfirmasi' : 'Contoh — tidak dikirim' }}
                </button>
                @if($tamu->rsvp)<p class="text-muted mt-2">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
              </form>
            </div>
          </div>
        </div>

        <!-- Daftar Ucapan -->
        <div class="row justify-content-center mt-5">
          <div class="col-lg-7">
            <h4 class="text-center mb-4 section-subtitle">Ucapan & Doa Tamu</h4>
            <div id="wishesContainer" class="wishes-container">
              @forelse($u->ucapan as $c)
              <div class="wish-item" data-aos="fade-up">
                <div class="wish-header">
                  <span class="wish-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($c->nama_pengirim, 0, 1)) }}</span>
                  <div><strong>{{ $c->nama_pengirim }}</strong><small>{{ $c->tanggal_kirim->diffForHumans() }}</small></div>
                </div>
                <p class="wish-message">{{ $c->isi_ucapan }}</p>
              </div>
              @empty
              <p class="text-center text-muted">Jadilah yang pertama memberi ucapan.</p>
              @endforelse
            </div>
          </div>
        </div>
      </div>
    </section>

    @endif

    <!-- ================================================
         SECTION 8: HADIAH / GIFT
    ================================================= -->
    @if($u->rekening->isNotEmpty())
    <section id="section-gift" class="section-gift py-5">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <span class="section-label">Hadiah</span>
          <h2 class="section-title-script">Amplop Digital</h2>
          <p class="text-muted">Doa restu Anda adalah hadiah terbaik untuk kami. Namun jika Anda ingin memberikan hadiah, kami siapkan pilihan berikut:</p>
        </div>
        <div class="row justify-content-center gy-4">
          @foreach($u->rekening as $r)
          <div class="col-md-5" data-aos="fade-up">
            <div class="gift-card">
              <div class="gift-bank">{{ $r->nama_bank }}</div>
              <div class="gift-name">{{ $r->atas_nama }}</div>
              <div class="gift-number" id="norek{{ $loop->index }}">{{ $r->nomor_rekening }}</div>
              <button class="btn-copy" onclick="copyNorek('norek{{ $loop->index }}', this)">
                <i class="bi bi-clipboard me-1"></i> Salin Nomor
              </button>
            </div>
          </div>
          @endforeach
        </div>
        @if($bisaIsi)
        <div class="row justify-content-center mt-4"><div class="col-lg-7">
          <details><summary class="text-center">Sudah kirim? Konfirmasi di sini</summary>
          <div class="rsvp-card mt-3"><form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
            @csrf @include('partials.hp')
            <div class="mb-3"><label class="form-label-custom" for="ampRek">Ke rekening</label>
            <select class="form-control-custom" id="ampRek" name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label-custom" for="ampNominal">Nominal (Rp)</label>
            <input class="form-control-custom" id="ampNominal" name="nominal" type="number" min="1000" step="1000" required></div>
            <div class="mb-4"><label class="form-label-custom" for="ampPesan">Pesan (opsional)</label>
            <input class="form-control-custom" id="ampPesan" name="pesan" maxlength="255"></div>
            <button class="btn-submit w-100">Kirim Konfirmasi</button>
          </form></div></details>
        </div></div>
        @endif
      </div>
    </section>

    @endif

    <!-- ================================================
         FOOTER
    ================================================= -->
    <footer class="wedding-footer text-center py-5">
      <div class="floral-footer" aria-hidden="true">
        <svg viewBox="0 0 500 80" xmlns="http://www.w3.org/2000/svg" width="300" height="50">
          <path d="M50,70 Q120,20 250,40 Q380,60 450,10" stroke="var(--accent-color)" stroke-width="1" fill="none" opacity="0.5"/>
          <circle cx="250" cy="40" r="5" fill="var(--petal-color)" opacity="0.7"/>
          <ellipse cx="150" cy="35" rx="12" ry="7" fill="var(--floral-color)" opacity="0.4" transform="rotate(-20,150,35)"/>
          <ellipse cx="350" cy="45" rx="12" ry="7" fill="var(--floral-color)" opacity="0.4" transform="rotate(20,350,45)"/>
        </svg>
      </div>
      <h2 class="footer-names">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h2>
      <p class="footer-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
      <p class="footer-thanks">Terima kasih atas doa dan kehadiran Anda. <br/>Kami sangat menghargai setiap momen bersama.</p>
      <div class="footer-hearts">
        <i class="bi bi-heart-fill"></i>
        <i class="bi bi-heart-fill"></i>
        <i class="bi bi-heart-fill"></i>
      </div>
      <p class="footer-copy mt-3">Made with <i class="bi bi-heart-fill text-danger"></i> – <a href="{{ route('beranda') }}" target="_blank" rel="noopener">Dibuat dengan NESATECH</a></p>
    </footer>

    <!-- Tombol scroll to top -->
    <button id="scrollTop" class="scroll-top-btn" onclick="scrollToTop()" title="Kembali ke atas">
      <i class="bi bi-arrow-up"></i>
    </button>

    <!-- Musik Player Float -->
    <div class="music-player" id="musicPlayer">
      <button class="music-btn" id="musicBtn" onclick="toggleMusic()" title="Putar/Pause musik">
        <i class="bi bi-music-note-beamed" id="musicIcon"></i>
      </button>
      <!-- Source AUDIO -->
      <audio id="bgMusic" loop>
        <source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('Audio/musik.mp3') }}" type="audio/mpeg" />
      </audio>
    </div>

  </div><!-- end #mainContent -->

  <!-- =====================================================
       SCRIPTS
  ====================================================== -->
  <script src="{{ $aset('bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js') }}?v=20261213b"></script>
  <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
  <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
  <script src="{{ $aset('undangan.js') }}?v=20261213b"></script>
</body>
</html>
