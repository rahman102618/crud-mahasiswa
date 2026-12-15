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
    $tgl = $u->tanggal_acara->translatedFormat('l, j F Y');
    $jamMulai = str_replace(':', '.', substr($u->jam_mulai, 0, 5));
    $jamSelesai = $u->jam_selesai ? str_replace(':', '.', substr($u->jam_selesai, 0, 5)) : null;
    $rentangJam = $jamMulai . ($jamSelesai ? ' – ' . $jamSelesai : ' – selesai') . ' WIB';
    $mapsUrl = ($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true))
        ? $u->link_maps
        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim($u->nama_tempat . ' ' . $u->alamat_tempat));
    $mapsEmbed = 'https://maps.google.com/maps?q=' . urlencode(trim($u->nama_tempat . ' ' . $u->alamat_tempat)) . '&output=embed';
    $namaTamu = $tamu?->nama_tamu ?? 'Tamu Undangan';
    $inisialP = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_pria, 0, 1));
    $inisialW = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_wanita, 0, 1));
@endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f8f5ef">
  <title>{{ $u->pasangan() }}</title>
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="nesa-k" content="{{ $kunciSesi }}">
<link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
<script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
<script>window.NESA_TANGGAL = @json($mulai->toIso8601String());</script>
<style>
.bilah-contoh{position:fixed;inset:0 0 auto;z-index:100000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(20,32,24,.92);color:#fff;font-size:.84rem;backdrop-filter:blur(8px);font-family:system-ui,sans-serif}
.bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
.bilah-contoh .bc-nama{opacity:.75}
.bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#24432f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
.bilah-contoh del{color:#b1392f;font-weight:500}
.bilah-draft{background:#8a5a16}
.bilah-contoh .ikon{width:1.1em;height:1.1em}
@media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
.nesa-toast{position:fixed;left:50%;top:60px;transform:translateX(-50%);z-index:100001;background:#24432f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
.nesa-toast-galat{background:#9d2c22}
.hp{position:absolute!important;left:-10000px;width:1px;height:1px;overflow:hidden}
</style><style>.inisial-potret{display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-family:'Playfair Display',serif;font-size:5rem;color:#B59B72;background:#f8f5ef;border-radius:48% 48% 2px 2px}</style>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('desain/champagne-noir/asli/style.css') }}">
  <audio id="weddingMusic" loop preload="{{ $mini ? 'none' : 'auto' }}">
    <source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : asset('desain/champagne-noir/asli/musik.mp3') }}" type="audio/mpeg">
  </audio>
</head>
<body class="mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">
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
    <div class="nesa-toast {{ $errors->any() ? 'nesa-toast-galat' : '' }}" role="status">{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif

<section class="opening-screen" id="openingScreen">
  <div class="opening-frame">
    <div class="opening-topline">
      THE BEGINNING OF FOREVER
    </div>
    <div class="opening-ornament">
      ✦　❦　✦
    </div>
    <p class="opening-kicker">
      YOU ARE CORDIALLY INVITED TO
    </p>
    <h1 class="opening-heading">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h1>
    <p class="opening-date">{{ $u->tanggal_acara->format('d . m . Y') }} &nbsp; | &nbsp; {{ \Illuminate\Support\Str::upper($u->nama_tempat) }}</p>
    <div class="opening-divider">
      <span></span>
      <i>❦</i>
      <span></span>
    </div>
    <p class="opening-to">Kepada Yth.</p>
    <p class="opening-guest" id="openingGuest">{{ $namaTamu }}</p>
    <p class="opening-message">
      Dengan penuh kebahagiaan, kami mengundang Anda untuk hadir dan menjadi bagian dari momen istimewa saat dua hati dipersatukan dalam cinta.
    </p>
    <button
      class="opening-button"
      id="openInvitation"
      type="button">
      Buka Undangan <span>↗</span>
    </button>
    <p class="opening-footer">
      WITH LOVE, {{ \Illuminate\Support\Str::upper($u->nama_wanita) }} &amp; {{ \Illuminate\Support\Str::upper($u->nama_pria) }}
    </p>
  </div>
</section>
  <nav class="navbar navbar-expand-lg fixed-top wedding-nav">
    <div class="container">
      <a class="navbar-brand brand-mark" href="#home">{{ $inisialW }} <span>&amp;</span> {{ $inisialP }}</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
          <li class="nav-item"><a class="nav-link" href="#couple">Mempelai</a></li>
          <li class="nav-item"><a class="nav-link" href="#story">Kisah Kami</a></li>
          <li class="nav-item"><a class="nav-link" href="#event">Acara</a></li>
          <li class="nav-item"><a class="nav-link" href="#gallery">Galeri</a></li>
          <li class="nav-item">
            <a class="btn btn-forest btn-sm px-4 rounded-pill" href="#rsvp">
            <i class="bi bi-arrow-up-right ms-1"></i>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>
  <header id="home" class="hero-section">
    <div class="hero-shade"></div>
    <div class="container hero-content text-center">
      <p class="eyebrow light-eyebrow">A CELEBRATION OF LOVE</p>
      <h1 class="hero-title">{{ $u->nama_wanita }} <span>&amp;</span> {{ $u->nama_pria }}</h1>
      <div class="hero-divider">
        <span></span>
        <i class="bi bi-flower1"></i>
        <span></span>
      </div>
      <p class="hero-date">{{ \Illuminate\Support\Str::upper($tgl) }}</p>
      <p class="hero-place">{{ $u->nama_tempat }}</p>
    </div>
    <div class="hero-bottom-note">A BEAUTIFUL BEGINNING</div>
  </header>
  <main>
    <section id="invitation" class="section-pad invitation-section">
      <div class="container text-center narrow">
        <p class="eyebrow">WITH LOVE AND JOY</p>
        <div class="ornament">
          <i class="bi bi-flower1"></i>
        </div>
        <h2 class="section-title">Sebuah Hari, Sebuah Janji</h2>
        <p class="section-lead">
          Dengan penuh kebahagiaan, kami mengundang Anda untuk
          menjadi bagian dari hari istimewa kami. Kehadiran Anda
          akan membuat momen ini semakin berkesan dan berarti
          dalam perjalanan baru yang akan kami mulai bersama.
        </p>
        <div class="quote-card">
          <p class="arabic">Two hearts, one beautiful journey.</p>
          <p class="quote-translation">{{ $u->kutipan ?: '“Setiap kisah indah memiliki awal, dan hari ini kami memilih untuk melangkah bersama menuju masa depan.”' }}</p>
          <span>{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</span>
        </div>
      </div>
    </section>
    <section id="couple" class="section-pad couple-section">
      <div class="container">
        <div class="text-center section-heading">
          <p class="eyebrow">TWO HEARTS, ONE PROMISE</p>
          <h2 class="section-title">Kedua Mempelai</h2>
          <p class="section-subtitle">
            Dua cerita, dua perjalanan, dan satu keputusan
            untuk membangun masa depan bersama.
          </p>
        </div>
        <div class="row justify-content-center align-items-center g-4 g-lg-5 couple-row">
          <div class="col-md-5">
            <article class="person-card">
              <div class="portrait-wrap">
                @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}">@else<div class="inisial-potret">{{ $inisialW }}</div>@endif
              </div>
              <p class="person-role">THE BRIDE</p>
              <h3>{{ $u->nama_wanita }}</h3>
              <p class="person-desc">
                {{ $u->ortu_wanita }}
              </p>
              <a class="social-link" href="#rsvp" aria-label="Kontak mempelai wanita">
                <i class="bi bi-envelope"></i> Hubungi keluarga
              </a>
            </article>
          </div>
          <div class="col-md-2 text-center ampersand">&</div>
          <div class="col-md-5">
            <article class="person-card">
              <div class="portrait-wrap">
                @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}">@else<div class="inisial-potret">{{ $inisialP }}</div>@endif
              </div>
              <p class="person-role">THE GROOM</p>
              <h3>{{ $u->nama_pria }}</h3>
              <p class="person-desc">
                {{ $u->ortu_pria }}
              </p>
              <a class="social-link" href="#rsvp" aria-label="Kontak mempelai pria">
                <i class="bi bi-envelope"></i> Hubungi keluarga
              </a>
            </article>
          </div>
        </div>
      </div>
    </section>
    <section id="story" class="section-pad story-section">
      <div class="container">
        <div class="text-center section-heading">
          <p class="eyebrow">A LITTLE STORY OF US</p>
          <h2 class="section-title">Kisah Kami</h2>
          <p class="section-subtitle">
            Dari pertemuan sederhana hingga keputusan
            untuk melangkah bersama selamanya.
          </p>
        </div>
        <div class="timeline">
          <article class="timeline-item">
            <div class="timeline-dot">
              <i class="bi bi-chat-heart"></i>
            </div>
            <div class="timeline-card">
              <span class="timeline-date">2022 · AWAL CERITA</span>
              <h3>Sebuah Pertemuan</h3>
              <p>
                Semuanya berawal dari perkenalan sederhana.
                Percakapan kecil perlahan menjadi semakin berarti,
                membuka kesempatan bagi kami untuk saling mengenal
                dan menciptakan cerita bersama.
              </p>
            </div>
          </article>
          <article class="timeline-item">
            <div class="timeline-dot">
              <i class="bi bi-heart"></i>
            </div>
            <div class="timeline-card">
              <span class="timeline-date">2025 · LANGKAH BERSAMA</span>
              <h3>Memantapkan Hati</h3>
              <p>
                Seiring waktu, kami belajar memahami perbedaan,
                menghargai hal-hal sederhana, dan saling mendukung
                dalam setiap langkah. Dari perjalanan itu,
                tumbuh keyakinan untuk memiliki tujuan yang sama.
              </p>
            </div>
          </article>
          <article class="timeline-item">
            <div class="timeline-dot">
              <i class="bi bi-stars"></i>
            </div>
            <div class="timeline-card">
              <span class="timeline-date">2026 · BABAK BARU</span>
              <h3>Menuju Hari Bahagia</h3>
              <p>
                Kini, dengan dukungan keluarga dan orang-orang
                terkasih, kami siap membuka lembaran baru.
                Sebuah perjalanan yang akan kami jalani bersama,
                dengan cinta, pengertian, dan harapan untuk masa depan.
              </p>
            </div>
          </article>
        </div>
      </div>
    </section>
    <section class="countdown-section">
      <div class="container text-center">
        <p class="eyebrow light-eyebrow">COUNTING DOWN TO OUR DAY</p>
        <h2 class="section-title text-white">Menuju Hari Bahagia</h2>
        <div class="countdown-grid" id="countdown" aria-live="polite">
          <div class="count-box">
            <strong id="days">00</strong>
            <span>Hari</span>
          </div>
          <div class="count-box">
            <strong id="hours">00</strong>
            <span>Jam</span>
          </div>
          <div class="count-box">
            <strong id="minutes">00</strong>
            <span>Menit</span>
          </div>
          <div class="count-box">
            <strong id="seconds">00</strong>
            <span>Detik</span>
          </div>
        </div>
        <p class="countdown-note">
          Kami menantikan kesempatan untuk berbagi kebahagiaan
          ini bersama Anda.
        </p>
      </div>
    </section>
    <section id="event" class="section-pad event-section">
      <div class="container">
        <div class="text-center section-heading">
          <p class="eyebrow">SAVE THE DATE</p>
          <h2 class="section-title">Rangkaian Acara</h2>
          <p class="section-subtitle">
            Mari luangkan waktu untuk merayakan awal perjalanan
            baru kami bersama keluarga dan sahabat.
          </p>
        </div>
        <div class="row g-4 justify-content-center">
          <div class="col-md-5"><article class="event-card">
              <div class="event-icon"><i class="bi bi-heart"></i></div>
              <p class="event-label">SAVE THE DATE</p>
              <h3>{{ $u->judul_acara }}</h3>
              <div class="event-line"></div>
              <p><i class="bi bi-calendar3"></i> {{ $tgl }}</p>
              <p><i class="bi bi-clock"></i> {{ $rentangJam }}</p>
              <p><i class="bi bi-geo-alt"></i> {{ $u->nama_tempat }}<br>{{ $u->alamat_tempat }}</p>
              <a class="btn btn-forest rounded-pill px-4 mt-3" target="_blank" rel="noopener" href="{{ $mapsUrl }}">Lihat Lokasi <i class="bi bi-arrow-up-right ms-1"></i></a>
              <a class="btn btn-forest rounded-pill px-4 mt-3" target="_blank" rel="noopener" href="{{ $kalender }}">Simpan Tanggal <i class="bi bi-calendar-plus ms-1"></i></a>
          </article></div>
          @foreach($u->acara as $a)
          <div class="col-md-5"><article class="event-card">
              <div class="event-icon"><i class="bi bi-stars"></i></div>
              <p class="event-label">ACARA LAINNYA</p>
              <h3>{{ $a->nama_acara }}</h3>
              <div class="event-line"></div>
              <p><i class="bi bi-calendar3"></i> {{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
              <p><i class="bi bi-clock"></i> {{ str_replace(':', '.', substr($a->jam_mulai,0,5)) }}{{ $a->jam_selesai ? ' – ' . str_replace(':', '.', substr($a->jam_selesai,0,5)) : ' – selesai' }} WIB</p>
              <p><i class="bi bi-geo-alt"></i> {{ $a->lokasi }}<br>{{ $a->alamat }}</p>
              @if($a->link_maps)<a class="btn btn-forest rounded-pill px-4 mt-3" target="_blank" rel="noopener" href="{{ $a->link_maps }}">Lihat Lokasi <i class="bi bi-arrow-up-right ms-1"></i></a>@endif
          </article></div>
          @endforeach
        </div>
      </div>
    </section>
    <section id="gallery" class="section-pad gallery-section">
      <div class="container">
        <div class="text-center section-heading">
          <p class="eyebrow">MOMENTS TO REMEMBER</p>
          <h2 class="section-title">Galeri Kenangan</h2>
          <p class="section-subtitle">
            Potongan cerita, tawa, dan momen berharga
            yang membawa kami hingga hari ini.
          </p>
        </div>
        <div class="gallery-grid">
          @forelse($u->galeri as $f)
          <img @if($loop->first) class="gallery-tall" @endif src="{{ route('undangan.foto', [$u, $f]) }}" alt="" loading="lazy">
          @empty
          <img class="gallery-tall" src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1000&q=85" alt="Dekorasi pernikahan elegan" loading="lazy">
          <img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=85" alt="Dekorasi pernikahan" loading="lazy" style="object-position:left">
          <img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=85" alt="Dekorasi pernikahan" loading="lazy" style="object-position:right">
          <img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=85" alt="Dekorasi pernikahan" loading="lazy" style="object-position:top">
          <img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=85" alt="Dekorasi pernikahan" loading="lazy" style="object-position:bottom">
          @endforelse
        </div>
      </div>
    </section>
    @if($tamu)
    <section id="rsvp" class="section-pad rsvp-section">
      <div class="container">
        <div class="row g-5 align-items-center">
          <div class="col-lg-5">
            <p class="eyebrow">KINDLY REPLY</p>
            <h2 class="section-title">Konfirmasi Kehadiran</h2>
            <p class="section-lead">
              Kehadiran Anda akan menjadi bagian berharga
              dari hari istimewa kami. Mohon konfirmasikan
              kehadiran agar kami dapat mempersiapkan
              perayaan ini dengan sebaik-baiknya.
            </p>
            <div class="rsvp-note">
              <i class="bi bi-envelope-heart"></i>
              <span>
                Dengan hangat,<br>
                <strong>{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</strong>
              </span>
            </div>
          </div>
          <div class="col-lg-7">
            <form id="rsvpForm" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
@csrf @include('partials.hp')
              <div class="rsvp-form">
                <div class="mb-3">
                  <label for="guestName" class="form-label">Nama lengkap</label>
                  <input type="text" class="form-control" id="guestName" value="{{ $namaTamu }}" readonly>
                </div>
                <div class="mb-3">
                  <label for="attendance" class="form-label">Konfirmasi kehadiran</label>
                  <select id="attendance" name="status_kehadiran" class="form-select" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select>
                </div>
                <div class="mb-3">
                  <label for="guestCount" class="form-label">Jumlah orang</label>
                  <input type="number" class="form-control" id="guestCount" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required>
                </div>
                <div class="mb-4">
                  <label for="guestMessage" class="form-label">Pesan untuk kedua mempelai <span class="muted">(opsional)</span></label>
                  <textarea class="form-control" id="guestMessage" name="isi_ucapan" rows="3" maxlength="350" placeholder="Tuliskan ucapan hangat…">{{ old('isi_ucapan') }}</textarea>
                </div>
                <button class="btn btn-forest w-100 py-3 rounded-pill" type="submit" @disabled(!$bisaIsi)>Kirim Konfirmasi <i class="bi bi-send ms-2"></i></button>
                <p data-pesan role="alert" class="mt-2"></p>
                @if($tamu->rsvp)<p class="mt-2">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
              </div>
            </form>
        </div>
      </div>
    </section>
  </main>
  @endif
  @if($u->rekening->isNotEmpty())
  <section id="tanda-kasih" class="gift-section">
    <div class="container">
      <div class="gift-heading">
        <span class="gift-eyebrow">A GIFT OF LOVE 🤎</span>
        <h2>Tanda Kasih</h2>
        <p>
          Kehadiran dan doa restu Anda merupakan kebahagiaan yang tak ternilai bagi kami. Bagi Anda yang berkenan berbagi tanda kasih, kami telah menyediakan pilihan berikut.
        </p>
      </div>
      <h3 class="gift-subtitle">Amplop Digital</h3>
      <div class="row g-4 justify-content-center">
        @foreach($u->rekening as $r)
        <div class="col-md-6"><div class="gift-card">
            <div class="gift-icon"><i class="bi bi-bank"></i></div>
            <span class="bank-label">{{ $r->nama_bank }}</span>
            <h4 class="account-number">{{ $r->nomor_rekening }}</h4>
            <p class="account-name">a.n. {{ $r->atas_nama }}</p>
            <button type="button" class="gift-button" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">
              <i class="bi bi-copy"></i><span>Salin Nomor Rekening</span>
            </button>
        </div></div>
        @endforeach
      </div>
      @if($bisaIsi)
<form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman style="margin-top:1.5rem;text-align:left">
@csrf @include('partials.hp')
<p style="text-align:center;font-weight:600">Sudah kirim? Konfirmasi di sini</p>
<div class="mb-3"><label class="form-label">Ke rekening</label>
<select name="id_rekening" class="form-control" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
<div class="mb-3"><label class="form-label">Nominal (Rp)</label>
<input type="number" name="nominal" class="form-control" min="1000" step="1000" required></div>
<div class="mb-3"><label class="form-label">Pesan (opsional)</label>
<input name="pesan" class="form-control" maxlength="255"></div>
<button class="btn btn-forest w-100 py-3 rounded-pill">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
@endif
      <p class="gift-thanks">Terima kasih atas doa, kasih sayang, dan perhatian yang Anda berikan.</p>
    </div>
  </section>
  @endif
  <section id="ucapan" class="section-pad rsvp-section">
    <div class="container">
      <div class="text-center section-heading">
        <p class="eyebrow">WARM WISHES</p>
        <h2 class="section-title">Ucapan &amp; Doa</h2>
      </div>
      <div class="row g-4 justify-content-center">
        @forelse($u->ucapan as $c)
        <div class="col-md-6"><div class="gift-card">
          <p class="account-name"><strong>{{ $c->nama_pengirim }}</strong> · {{ $c->tanggal_kirim->diffForHumans() }}</p>
          <p>{{ $c->isi_ucapan }}</p>
        </div></div>
        @empty
        <div class="col-md-6 text-center"><p>Jadilah yang pertama memberi ucapan.</p></div>
        @endforelse
      </div>
    </div>
  </section>
  <footer class="footer-section text-center">
    <div class="container">
      <div class="footer-mark">{{ $inisialW }} <span>&amp;</span> {{ $inisialP }}</div>
      <p class="footer-thanks">
        Terima kasih telah menjadi bagian dari cerita
        dan kebahagiaan kami.
      </p>
      <h2>{{ $u->nama_wanita }} <span>&amp;</span> {{ $u->nama_pria }}</h2>
      <p class="footer-date">{{ $u->tanggal_acara->format('d · m · Y') }}</p>
      <div class="footer-rule"></div>
      <small>
        Made with <i class="bi bi-heart-fill"></i>
        for a beautiful beginning · Digital Wedding Invitation
      </small>
    </div>
  </footer>
  <button id="backToTop" class="back-top" type="button" aria-label="Kembali ke atas">
    <i class="bi bi-arrow-up"></i>
  </button>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ asset('desain/champagne-noir/asli/script.js') }}"></script>
</body>
</html>