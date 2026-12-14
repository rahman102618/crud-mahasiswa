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
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <title>{{ $u->pasangan() }}</title>
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="nesa-k" content="{{ $kunciSesi }}">
<link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
<script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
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
</style><style>.mode-contoh:not(.mini){padding-top:50px} .mode-pratinjau{padding-top:50px} .mode-contoh:not(.mini) .wedding-navbar,.mode-pratinjau .wedding-navbar{top:50px} .inisial-foto{display:flex;align-items:center;justify-content:center;font-family:'Great Vibes',cursive;font-size:5rem;color:#8a6d3b;background:#f3efe4}</style>


  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('desain/sakinah-sage/asli/css/style.css') }}">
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

  <audio id="backgroundMusic" src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : asset('desain/sakinah-sage/asli/assets/audio/thousand_year.MP3') }}" loop preload="none"></audio>

  <nav class="navbar navbar-expand-lg wedding-navbar sticky-top" aria-label="Navigasi utama">
    <div class="container">
      <a class="navbar-brand script-brand" href="#home">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link active" href="#home">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="#mempelai">Mempelai</a></li>
          <li class="nav-item"><a class="nav-link" href="#acara">Acara</a></li>
          <li class="nav-item"><a class="nav-link" href="#lokasi">Lokasi</a></li>
          <li class="nav-item"><a class="nav-link" href="#galeri">Galeri</a></li>
          <li class="nav-item"><a class="nav-link" href="#rsvp">RSVP</a></li>
        </ul>
        <a class="btn btn-wedding btn-sm" href="#mempelai">Buka Undangan</a>
      </div>
    </div>
  </nav>

  <main>
    <section id="home" class="hero-section">
      <div class="hero-overlay"></div>
      <div class="hero-content container text-center">
        <p class="eyebrow">UNDANGAN PERNIKAHAN</p>
        <h1 class="hero-names">{{ $u->nama_wanita }} <span>&amp;</span> {{ $u->nama_pria }}</h1>
        <p class="hero-copy">Kepada Yth. {{ $namaTamu }}<br>Dengan penuh rasa syukur, kami mengundang Bapak/Ibu/Saudara/i<br class="d-none d-md-block"> untuk hadir dalam acara pernikahan kami.</p>
        <div class="date-block" aria-label="Tanggal pernikahan {{ $tgl }}">
          <span>{{ \Illuminate\Support\Str::upper($u->tanggal_acara->translatedFormat('l')) }}</span>
          <div class="date-row"><small>{{ \Illuminate\Support\Str::upper($u->tanggal_acara->translatedFormat('F')) }}</small><strong>{{ $u->tanggal_acara->format('d') }}</strong><small>{{ $u->tanggal_acara->format('Y') }}</small></div>
        </div>
        <div class="countdown-wrap">
          <p class="small mb-2">Menuju hari bahagia</p>
          <div id="countdown" class="countdown">
            <div><strong id="days">00</strong><span>Hari</span></div>
            <div><strong id="hours">00</strong><span>Jam</span></div>
            <div><strong id="minutes">00</strong><span>Menit</span></div>
            <div><strong id="seconds">00</strong><span>Detik</span></div>
          </div>
        </div>
        <button id="openInvitation" class="btn btn-wedding btn-open" type="button">Buka Undangan <i class="bi bi-arrow-down ms-2"></i></button>
        <p class="music-hint mt-3"><i class="bi bi-music-note-beamed"></i> Tekan untuk membuka undangan dan memutar musik</p>
      </div>
      <a href="#mempelai" class="scroll-cue" aria-label="Gulir ke bagian mempelai"><i class="bi bi-chevron-down"></i></a>
    </section>

    <section id="mempelai" class="section-pad floral-section">
      <div class="container content-container text-center">
        <p class="section-kicker">DENGAN PENUH CINTA</p>
        <h2 class="section-title">Mempelai</h2>
        <div class="title-ornament"><span></span><i class="bi bi-flower1"></i><span></span></div>
        <p class="section-intro">{{ $u->kutipan ?: 'Dua hati, satu tujuan, membangun keluarga yang sakinah, mawaddah, warahmah.' }}</p>

        <div class="row align-items-center justify-content-center couple-row g-4">
          <div class="col-10 col-md-4">
            @if($u->foto_pria)<img class="couple-photo" src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" loading="lazy">@else<div class="couple-photo inisial-foto">{{ $inisialP }}</div>@endif
            <h3 class="person-name">{{ $u->nama_pria }}</h3>
            @if($u->ortu_pria)<p class="family-copy">{{ $u->ortu_pria }}</p>@endif
          </div>
          <div class="col-12 col-md-1 ampersand">&amp;</div>
          <div class="col-10 col-md-4">
            @if($u->foto_wanita)<img class="couple-photo" src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" loading="lazy">@else<div class="couple-photo inisial-foto">{{ $inisialW }}</div>@endif
            <h3 class="person-name">{{ $u->nama_wanita }}</h3>
            @if($u->ortu_wanita)<p class="family-copy">{{ $u->ortu_wanita }}</p>@endif
          </div>
        </div>

        <h3 class="family-heading"><span></span>Keluarga Kami<span></span></h3>
        <div class="row justify-content-center g-3 family-cards">
          <div class="col-10 col-md-4"><div class="soft-card h-100"><h4>Keluarga Mempelai Pria</h4><p>{{ $u->ortu_pria }}</p></div></div>
          <div class="col-10 col-md-4"><div class="soft-card h-100"><h4>Keluarga Mempelai Wanita</h4><p>{{ $u->ortu_wanita }}</p></div></div>
        </div>
        <p class="closing-copy">Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu.</p>
      </div>
    </section>

    <section id="acara" class="section-pad event-section">
      <div class="container content-container">
        <div class="text-center">
          <p class="section-kicker">CATAT TANGGALNYA</p>
          <h2 class="section-title">Rangkaian Acara</h2>
          <div class="title-ornament"><span></span><i class="bi bi-flower1"></i><span></span></div>
          <p class="section-intro">Berikut adalah jadwal acara pernikahan kami.</p>
        </div>
        <div class="timeline">
          <article class="event-card">
            <div class="event-icon"><i class="bi bi-gem"></i></div>
            <div><h3>{{ $u->judul_acara }}</h3><p><i class="bi bi-calendar3"></i> {{ $tgl }}</p><p><i class="bi bi-clock"></i> {{ $rentangJam }}</p><p><i class="bi bi-geo-alt"></i> {{ $u->nama_tempat }}<br><span class="detail-indent">{{ $u->alamat_tempat }}</span></p></div>
          </article>
          @foreach($u->acara as $a)
          <article class="event-card">
            <div class="event-icon"><i class="bi bi-people"></i></div>
            <div><h3>{{ $a->nama_acara }}</h3><p><i class="bi bi-calendar3"></i> {{ $a->tanggal->translatedFormat('l, j F Y') }}</p><p><i class="bi bi-clock"></i> {{ str_replace(':', '.', substr($a->jam_mulai,0,5)) }}{{ $a->jam_selesai ? ' – ' . str_replace(':', '.', substr($a->jam_selesai,0,5)) : ' – Selesai' }} WIB</p><p><i class="bi bi-geo-alt"></i> {{ $a->lokasi }}<br><span class="detail-indent">{{ $a->alamat }}</span></p></div>
          </article>
          @endforeach
        </div>
        <div class="thankyou-note text-center"><i class="bi bi-heart-fill"></i><p>Kehadiran dan doa restu Bapak/Ibu/Saudara/i merupakan kebahagiaan bagi kami.</p><span>Terima kasih.</span></div>
      </div>
    </section>

    <section id="lokasi" class="section-pad floral-section location-section">
      <div class="container content-container">
        <div class="text-center">
          <p class="section-kicker">KAMI MENUNGGU KEHADIRANMU</p>
          <h2 class="section-title">Lokasi Acara</h2>
          <div class="title-ornament"><span></span><i class="bi bi-flower1"></i><span></span></div>
          <p class="section-intro">Berikut adalah lokasi acara pernikahan kami.</p>
        </div>
        <div class="row g-4 justify-content-center">
          <div class="col-12 col-lg-6">
            <div class="location-card h-100">
              <h3><i class="bi bi-building"></i> {{ $u->nama_tempat }}</h3>
              <p class="address"><i class="bi bi-geo-alt"></i> {{ $u->alamat_tempat }}</p>
              <iframe title="Peta lokasi acara" src="{{ $mapsEmbed }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
              <a class="btn btn-wedding map-button" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-geo-alt-fill me-1"></i> Lihat di Google Maps</a>
              <a class="btn btn-wedding map-button" href="{{ $kalender }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-calendar-plus me-1"></i> Simpan Tanggal</a>
            </div>
          </div>
          @foreach($u->acara as $a)
          <div class="col-12 col-lg-6">
            <div class="location-card h-100">
              <h3><i class="bi bi-building"></i> {{ $a->lokasi }}</h3>
              <p class="address"><i class="bi bi-geo-alt"></i> {{ $a->alamat }}</p>
              <iframe title="Peta lokasi {{ $a->nama_acara }}" src="https://maps.google.com/maps?q={{ urlencode(trim($a->lokasi . ' ' . $a->alamat)) }}&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
              @if($a->link_maps)<a class="btn btn-wedding map-button" href="{{ $a->link_maps }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-geo-alt-fill me-1"></i> Lihat di Google Maps</a>@endif
            </div>
          </div>
          @endforeach
        </div>
        <div class="row g-3 mt-2 align-items-stretch">
          <div class="col-12 col-md-6"><img class="venue-photo" src="{{ $u->foto_sampul ? route('undangan.media',[$u,'foto_sampul']) : asset('desain/sakinah-sage/asli/assets/background_utama.jpg') }}" alt="Tempat acara pernikahan" loading="lazy"></div>
          <div class="col-12 col-md-6"><img class="venue-photo" src="{{ asset('desain/sakinah-sage/asli/assets/footer.jpg') }}" alt="" loading="lazy"></div>
          <div class="col-12 col-md-6"><div class="travel-card h-100"><i class="bi bi-car-front-fill"></i><div><h3>Informasi Perjalanan</h3><p>Silakan buka Google Maps untuk melihat rute perjalanan menuju lokasi acara.</p></div><i class="bi bi-geo-alt-fill travel-pin"></i></div></div>
        </div>
      </div>
    </section>

    <section id="galeri" class="section-pad gallery-section">
      <div class="container content-container">
        <div class="text-center">
          <p class="section-kicker">CERITA KAMI</p>
          <h2 class="section-title">Galeri Kami</h2>
          <div class="title-ornament"><span></span><i class="bi bi-flower1"></i><span></span></div>
          <p class="section-intro">Momen-momen indah dalam perjalanan cinta kami.</p>
        </div>
        <div class="row g-3 gallery-grid">
          @forelse($u->galeri as $f)
          <div class="col-6 col-md-3"><button class="gallery-item" data-image="{{ route('undangan.foto', [$u, $f]) }}" data-caption="{{ $f->keterangan ?: 'Galeri' }}" aria-label="Perbesar foto galeri"><img src="{{ route('undangan.foto', [$u, $f]) }}" alt="" loading="lazy"></button></div>
          @empty
          @foreach(['assets/background_utama.jpg','assets/footer.jpg','assets/background_utama.jpg','assets/footer.jpg'] as $g)
          <div class="col-6 col-md-3"><button class="gallery-item" data-image="{{ asset('desain/sakinah-sage/asli/' . $g) }}" data-caption="Galeri" aria-label="Perbesar foto galeri"><img src="{{ asset('desain/sakinah-sage/asli/' . $g) }}" alt="" loading="lazy"></button></div>
          @endforeach
          @endforelse
        </div>
      </div>
    </section>

    @if($tamu)
    <section id="rsvp" class="section-pad rsvp-section floral-section">
      <div class="container content-container">
        <div class="text-center">
          <p class="section-kicker">KEHADIRAN ANDA BERARTI BAGI KAMI</p>
          <h2 class="section-title">Konfirmasi Kehadiran</h2>
          <div class="title-ornament"><span></span><i class="bi bi-flower1"></i><span></span></div>
          <p class="section-intro">Mohon konfirmasi kehadiran Anda.</p>
        </div>
        <form id="rsvpForm" class="rsvp-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
@csrf @include('partials.hp')
          <div class="row g-3">
            <div class="col-12 col-md-6"><label class="form-label" for="guestName">Nama Lengkap</label><input class="form-control" id="guestName" type="text" value="{{ $namaTamu }}" readonly></div>
            <div class="col-12 col-md-6"><label class="form-label" for="guestCount">Jumlah Tamu</label><select class="form-select" id="guestCount" name="jumlah_orang" required>
              @for($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) == $i)>{{ $i }} orang</option>@endfor
            </select></div>
            <div class="col-12"><label class="form-label" for="attendance">Konfirmasi Kehadiran</label><select class="form-select" id="attendance" name="status_kehadiran" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label" for="guestMessage">Ucapan / Doa (Opsional)</label><textarea class="form-control" id="guestMessage" name="isi_ucapan" rows="3" maxlength="350" placeholder="Tuliskan ucapan atau doa untuk kami...">{{ old('isi_ucapan') }}</textarea></div>
          </div>
          <div class="text-center mt-4"><button class="btn btn-wedding btn-submit" type="submit" @disabled(!$bisaIsi)><i class="bi bi-send-fill me-2"></i>Kirim Konfirmasi</button></div>
          <p data-pesan role="alert" class="text-center mt-2"></p>
          @if($tamu->rsvp)<p class="text-center">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
        </form>
        <h3 class="family-heading mt-5"><span></span>Ucapan &amp; Doa<span></span></h3>
        <div class="row justify-content-center g-3">
          @forelse($u->ucapan as $c)
          <div class="col-10 col-md-6"><div class="soft-card h-100 text-start"><strong>{{ $c->nama_pengirim }}</strong>
            <small>· {{ $c->tanggal_kirim->diffForHumans() }}</small><p class="mb-0">{{ $c->isi_ucapan }}</p></div></div>
          @empty
          <div class="col-10 text-center"><p>Jadilah yang pertama memberi ucapan.</p></div>
          @endforelse
        </div>
      </div>
    </section>

    @endif

    @if($u->rekening->isNotEmpty())
    <section id="hadiah" class="section-pad event-section">
      <div class="container content-container text-center">
        <p class="section-kicker">TANDA KASIH</p>
        <h2 class="section-title">Amplop Digital</h2>
        <div class="title-ornament"><span></span><i class="bi bi-flower1"></i><span></span></div>
        <p class="section-intro">Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
        <div class="row justify-content-center g-3">
          @foreach($u->rekening as $r)
          <div class="col-10 col-md-5"><div class="soft-card h-100">
            <h4>{{ $r->nama_bank }}</h4>
            <p class="fs-5 mb-1">{{ $r->nomor_rekening }}</p>
            <p>a.n. {{ $r->atas_nama }}</p>
            <button type="button" class="btn btn-wedding btn-sm" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin</button>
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
<button class="btn btn-wedding w-100">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
@endif
      </div>
    </section>
    @endif

    <section class="footer-hero text-center">
      <div class="footer-shade"></div>
      <div class="footer-content container">
        <p class="script-thanks">Terima Kasih</p>
        <p>Atas kehadiran dan doa restu Bapak/Ibu/Saudara/i.</p>
        <i class="bi bi-heart-fill"></i>
        <p class="footer-couple">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</p>
      </div>
    </section>
  </main>

  <button id="musicToggle" class="music-toggle" type="button" aria-label="Putar musik" title="Putar atau hentikan musik"><i class="bi bi-music-note"></i></button>
  <button id="backToTop" class="back-to-top" type="button" aria-label="Kembali ke atas" title="Kembali ke atas"><i class="bi bi-arrow-up"></i></button>

  <div class="modal fade" id="galleryModal" tabindex="-1" aria-labelledby="galleryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content gallery-modal-content">
      <div class="modal-header border-0"><h2 class="modal-title fs-6" id="galleryModalLabel">Galeri Kami</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body pt-0"><img id="modalGalleryImage" class="modal-gallery-image" src="" alt=""><p id="modalGalleryCaption" class="text-center mt-3 mb-1"></p></div>
    </div></div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ asset('desain/sakinah-sage/asli/js/script.js') }}"></script>
</body>
</html>
