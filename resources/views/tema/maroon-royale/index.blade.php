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
    $aset = fn ($f) => asset('desain/maroon-royale/asli/' . $f);
    $jam = fn ($j) => str_replace(':', '.', substr((string) $j, 0, 5));
    $mapsOk = $u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>{{ $u->pasangan() }}</title>
  <meta name="description" content="{{ $u->judul_acara }} {{ $u->pasangan() }} — {{ $u->tanggal_acara->translatedFormat('d F Y') }}.">
  <meta name="theme-color" content="#7d0f1b">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{{ $u->judul_acara }} {{ $u->pasangan() }}">
  <meta property="og:description" content="Dengan penuh sukacita, kami mengundang Anda untuk hadir dalam pernikahan kami.">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Great+Vibes&family=Pinyon+Script&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <link rel="stylesheet" href="{{ $aset('css/style.css') }}">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
    <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
    <style>
    .bilah-contoh{position:fixed;inset:0 0 auto;z-index:3000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(82,8,18,.92);color:#fff;font-size:.84rem;font-family:system-ui,sans-serif;backdrop-filter:blur(8px)}
    .bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
    .bilah-contoh .bc-nama{opacity:.75}
    .bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#7d0f1b;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
    .bilah-contoh del{color:#b1392f;font-weight:500}
    .bilah-contoh .ikon{width:1.1em;height:1.1em;flex:none}
    .bilah-draft{background:#8a5a16}
    @@media (max-width:480px){.bilah-contoh .bc-nama{display:none}}
    .toast-nesa{position:fixed;left:50%;top:56px;transform:translateX(-50%);z-index:3100;background:#7d0f1b;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;font-family:system-ui,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
    .toast-nesa.toast-galat{background:#9d2c22}
    .hp{position:absolute !important;left:-10000px;width:1px;height:1px;overflow:hidden}
    
    .portrait__inisial{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-family:var(--font-name);font-size:4.5rem;color:#fff}
    .gallery__item .galeri-ornamen{width:100%;height:100%;min-height:120px;object-fit:contain;padding:12%;background:radial-gradient(circle at 50% 45%,#8e1626,#5b0a16 78%)}
    .gallery__item--big .galeri-ornamen{min-height:220px}
    .sec-ucapan,.sec-amplop{justify-content:flex-start}
    .ucapan-daftar{width:100%;max-width:420px;margin-top:1.2rem;display:flex;flex-direction:column;gap:.8rem}
    .ucapan-item{background:rgba(255,255,255,.08);border:1px solid rgba(212,175,90,.5);border-radius:14px;padding:1rem 1.1rem}
    .ucapan-item strong{color:var(--gold-soft)}
    .ucapan-item time{display:block;font-size:.85rem;opacity:.75}
    .ucapan-item p{margin-top:.25rem}
    .kartu-rekening{width:100%;max-width:420px;margin-top:1.2rem;padding:1.6rem 1.2rem;text-align:center;color:var(--ink);background:#fff;border-radius:24px;border:2px solid var(--gold-soft)}
    .kartu-rekening small{display:block;letter-spacing:.15em;text-transform:uppercase;color:var(--gold)}
    .kartu-rekening strong{display:block;font-size:1.6rem;color:var(--maroon);margin:.3rem 0}
    .konfirmasi-amplop{width:100%;max-width:420px;margin-top:1.2rem;color:var(--ink)}
    .konfirmasi-amplop summary{cursor:pointer;text-align:center;color:#fff;font-size:1.15rem;margin-bottom:1rem}
    .konfirmasi-amplop .rsvp-card{margin-top:0}
    .amplop-intro{text-align:center;max-width:420px;margin-top:.6rem}
    .kalender-burst{display:inline-block;margin-top:1.2rem;color:var(--gold-soft)}

    </style>

</head>

<body class="is-locked mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">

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
    <div class="toast-nesa {{ $errors->any() ? 'toast-galat' : '' }}" role="status" data-toast>{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif


  <audio id="bgm" loop preload="none">
    <source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('assets/audio/music.mp3') }}" type="audio/mpeg">
  </audio>

  <!-- Panel samping (hanya tampil di laptop/desktop) -->
  <aside class="side" aria-hidden="true">
    <p class="side__label">The Wedding of</p>
    <h2 class="side__names">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h2>
    <p class="side__date">{{ $u->tanggal_acara->translatedFormat('d F Y') }}</p>
  </aside>

  <section class="cover bg-leather" id="cover" aria-label="Sampul undangan">
    <h1 class="cover__title">You’re Invited!</h1>

    <div class="envelope-wrap">
      <button type="button" class="envelope" id="envelope" aria-label="Buka undangan" aria-expanded="false">
        <span class="envelope__back"></span>
        <span class="envelope__flap"></span>
        <span class="envelope__letter" aria-hidden="true">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</span>
        <span class="envelope__front"></span>
        <span class="envelope__seal" aria-hidden="true">{{ \Illuminate\Support\Str::substr($u->nama_wanita,0,1) }}&amp;{{ \Illuminate\Support\Str::substr($u->nama_pria,0,1) }}</span>
      </button>
      <span class="deco deco--lily deco--lily-tl" aria-hidden="true"></span>
      <span class="deco deco--lily deco--lily-br" aria-hidden="true"></span>
    </div>

    <p class="cover__hint">Click the envelope to open</p>

    <p class="cover__guest" id="guestBox">
      Kepada Yth.<br><strong id="guestName">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong>
    </p>
  </section>


  <main class="app" id="app">

    <section class="sec sec-ayat" id="ayat" aria-label="Ayat">
      <div class="border-band border-band--top" aria-hidden="true"></div>

      <div class="sec-ayat__body">
        <div class="lace-frame reveal reveal--zoom">
          <div class="lace-frame__plate">
            <blockquote class="lace-frame__oval">
              <p>{{ $u->kutipan ?: 'TUHAN Allah berfirman: “Tidak baik, kalau manusia itu seorang diri saja. Aku akan menjadikan penolong baginya, yang sepadan dengan dia.”' }}</p>
              @if(!$u->kutipan)<footer>Kejadian 2:18</footer>@endif
            </blockquote>
          </div>
          <span class="deco deco--flower" aria-hidden="true"></span>
        </div>
      </div>

      <div class="border-band border-band--bottom" aria-hidden="true"></div>
    </section>

    <section class="sec sec-couple" id="mempelai" aria-label="Mempelai">
      <span class="deco deco--gold deco--gold-tr" aria-hidden="true"></span>
      <span class="deco deco--gold deco--gold-bl" aria-hidden="true"></span>

      <p class="couple__intro reveal">
        Dengan penuh sukacita dan ucapan syukur kepada Tuhan, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam pernikahan:
      </p>

      <article class="couple__row couple__row--bride reveal reveal--left">
        <figure class="portrait">
          <div class="portrait__photo">
            @if($u->foto_wanita)<img class="js-photo" src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" loading="lazy">@else<div class="portrait__inisial" aria-hidden="true">{{ \Illuminate\Support\Str::substr($u->nama_wanita,0,1) }}</div>@endif
          </div>
          <span class="portrait__frame" aria-hidden="true"></span>
          <span class="portrait__bouquet" aria-hidden="true"></span>
        </figure>
        <div class="couple__info">
          <h2 class="couple__name">{{ $u->nama_wanita }}</h2>
          @if($u->ortu_wanita)<p class="couple__parents">{{ $u->ortu_wanita }}</p>@endif
        </div>
      </article>

      <div class="couple__amp reveal" aria-hidden="true">&amp;</div>

      <article class="couple__row couple__row--groom reveal reveal--right">
        <figure class="portrait">
          <div class="portrait__photo">
            @if($u->foto_pria)<img class="js-photo" src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" loading="lazy">@else<div class="portrait__inisial" aria-hidden="true">{{ \Illuminate\Support\Str::substr($u->nama_pria,0,1) }}</div>@endif
          </div>
          <span class="portrait__frame" aria-hidden="true"></span>
          <span class="portrait__bouquet" aria-hidden="true"></span>
        </figure>
        <div class="couple__info">
          <h2 class="couple__name">{{ $u->nama_pria }}</h2>
          @if($u->ortu_pria)<p class="couple__parents">{{ $u->ortu_pria }}</p>@endif
        </div>
      </article>
    </section>

    <section class="sec sec-date" id="acara" aria-label="Waktu dan tempat">
      <span class="deco deco--swirl" aria-hidden="true"></span>
      <h2 class="title-script reveal">Save The Date</h2>

      <div class="events">
        <article class="event event--right reveal reveal--right">
          <div class="event__card">
            <h3 class="event__name">{{ $u->judul_acara }}</h3>
            <time class="event__day" datetime="{{ $u->tanggal_acara->format('Y-m-d') }}">{{ $u->tanggal_acara->format('d') }}</time>
            <p class="event__month">{{ \Illuminate\Support\Str::upper($u->tanggal_acara->translatedFormat('F')) }}</p>
            <p class="event__year">{{ $u->tanggal_acara->format('Y') }}</p>
            <p class="event__time">{{ $jam($u->jam_mulai) }}{{ $u->jam_selesai ? ' - ' . $jam($u->jam_selesai) : '' }}</p>
            <p class="event__venue">{{ \Illuminate\Support\Str::upper($u->nama_tempat) }}</p>
            <p>{{ $u->alamat_tempat }}</p>
          </div>
          @if($mapsOk)
          <a class="burst" target="_blank" rel="noopener" href="{{ $u->link_maps }}">Lihat<br>Lokasi</a>
          @endif
        </article>
        @foreach($u->acara as $a)
        <article class="event event--left reveal reveal--left">
          <div class="event__card">
            <h3 class="event__name">{{ $a->nama_acara }}</h3>
            <time class="event__day" datetime="{{ $a->tanggal->format('Y-m-d') }}">{{ $a->tanggal->format('d') }}</time>
            <p class="event__month">{{ \Illuminate\Support\Str::upper($a->tanggal->translatedFormat('F')) }}</p>
            <p class="event__year">{{ $a->tanggal->format('Y') }}</p>
            <p class="event__time">{{ $jam($a->jam_mulai) }}{{ $a->jam_selesai ? ' - ' . $jam($a->jam_selesai) : '' }}</p>
            <p class="event__venue">{{ \Illuminate\Support\Str::upper($a->lokasi) }}</p>
            <p>{{ $a->alamat }}</p>
          </div>
          @if($a->link_maps)
          <a class="burst" target="_blank" rel="noopener" href="{{ $a->link_maps }}">Lihat<br>Lokasi</a>
          @endif
        </article>
        @endforeach
      </div>
      <a class="kalender-burst" href="{{ $kalender }}" target="_blank" rel="noopener">Simpan tanggal</a>

      <div class="countdown" id="countdown">
        <h2 class="title-script reveal">Count The Day</h2>
        <div class="countdown__row" role="timer" aria-live="off">
          <div class="heart">
            <svg class="heart__svg" viewBox="-3 -3 38 36" aria-hidden="true">
              <path class="heart__outer" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
              <path class="heart__inner" transform="translate(4.2 3.8) scale(.74)" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
            </svg>
            <div class="heart__text"><strong data-unit="days">0</strong><span>Hari</span></div>
          </div>
          <div class="heart">
            <svg class="heart__svg" viewBox="-3 -3 38 36" aria-hidden="true">
              <path class="heart__outer" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
              <path class="heart__inner" transform="translate(4.2 3.8) scale(.74)" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
            </svg>
            <div class="heart__text"><strong data-unit="hours">0</strong><span>Jam</span></div>
          </div>
          <div class="heart">
            <svg class="heart__svg" viewBox="-3 -3 38 36" aria-hidden="true">
              <path class="heart__outer" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
              <path class="heart__inner" transform="translate(4.2 3.8) scale(.74)" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
            </svg>
            <div class="heart__text"><strong data-unit="minutes">0</strong><span>Menit</span></div>
          </div>
          <div class="heart">
            <svg class="heart__svg" viewBox="-3 -3 38 36" aria-hidden="true">
              <path class="heart__outer" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
              <path class="heart__inner" transform="translate(4.2 3.8) scale(.74)" d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.8,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/>
            </svg>
            <div class="heart__text"><strong data-unit="seconds">0</strong><span>Detik</span></div>
          </div>
        </div>
      </div>
    </section>


    <section class="sec sec-gallery" id="galeri" aria-label="Galeri foto">
      <div class="dots dots--top">
        <h2 class="title-script">Our Gallery</h2>
        <span class="deco deco--butterfly" aria-hidden="true"></span>
      </div>

      @php
        $ornamenGaleri = ['assets/img/lily.png','assets/img/flower-corner.png','assets/img/gold-leaf.png','assets/img/lace-frame.png','assets/img/rsvp-lace.png','assets/img/ornament-band.png'];
        $galeriTampil = [];
        foreach ($u->galeri as $f) { $galeriTampil[] = ['src' => route('undangan.foto', [$u, $f]), 'full' => route('undangan.foto', [$u, $f]), 'alt' => $f->keterangan ?: 'Foto ' . $u->pasangan(), 'ornamen' => false]; }
        for ($i = count($galeriTampil); $i < 6; $i++) { $galeriTampil[] = ['src' => $aset($ornamenGaleri[$i]), 'full' => $aset($ornamenGaleri[$i]), 'alt' => '', 'ornamen' => true]; }
      @endphp
      <div class="gallery">
        <div class="gallery__block">
          <div class="gallery__col">
            <button type="button" class="gallery__item reveal" data-bs-toggle="modal" data-bs-target="#lightbox" data-full="{{ $galeriTampil[0]['full'] }}" aria-label="Perbesar foto 1">
              <img class="js-photo{{ $galeriTampil[0]['ornamen'] ? ' galeri-ornamen' : '' }}" src="{{ $galeriTampil[0]['src'] }}" alt="{{ $galeriTampil[0]['alt'] }}" loading="lazy">
            </button>
            <button type="button" class="gallery__item reveal" data-bs-toggle="modal" data-bs-target="#lightbox" data-full="{{ $galeriTampil[1]['full'] }}" aria-label="Perbesar foto 2">
              <img class="js-photo{{ $galeriTampil[1]['ornamen'] ? ' galeri-ornamen' : '' }}" src="{{ $galeriTampil[1]['src'] }}" alt="{{ $galeriTampil[1]['alt'] }}" loading="lazy">
            </button>
          </div>
          <button type="button" class="gallery__item gallery__item--big reveal" data-bs-toggle="modal" data-bs-target="#lightbox" data-full="{{ $galeriTampil[2]['full'] }}" aria-label="Perbesar foto 3">
              <img class="js-photo{{ $galeriTampil[2]['ornamen'] ? ' galeri-ornamen' : '' }}" src="{{ $galeriTampil[2]['src'] }}" alt="{{ $galeriTampil[2]['alt'] }}" loading="lazy">
            </button>
        </div>

        <div class="gallery__block gallery__block--reverse">
          <button type="button" class="gallery__item gallery__item--big reveal" data-bs-toggle="modal" data-bs-target="#lightbox" data-full="{{ $galeriTampil[3]['full'] }}" aria-label="Perbesar foto 4">
              <img class="js-photo{{ $galeriTampil[3]['ornamen'] ? ' galeri-ornamen' : '' }}" src="{{ $galeriTampil[3]['src'] }}" alt="{{ $galeriTampil[3]['alt'] }}" loading="lazy">
            </button>
          <div class="gallery__col">
            <button type="button" class="gallery__item reveal" data-bs-toggle="modal" data-bs-target="#lightbox" data-full="{{ $galeriTampil[4]['full'] }}" aria-label="Perbesar foto 5">
              <img class="js-photo{{ $galeriTampil[4]['ornamen'] ? ' galeri-ornamen' : '' }}" src="{{ $galeriTampil[4]['src'] }}" alt="{{ $galeriTampil[4]['alt'] }}" loading="lazy">
            </button>
            <button type="button" class="gallery__item reveal" data-bs-toggle="modal" data-bs-target="#lightbox" data-full="{{ $galeriTampil[5]['full'] }}" aria-label="Perbesar foto 6">
              <img class="js-photo{{ $galeriTampil[5]['ornamen'] ? ' galeri-ornamen' : '' }}" src="{{ $galeriTampil[5]['src'] }}" alt="{{ $galeriTampil[5]['alt'] }}" loading="lazy">
            </button>
          </div>
        </div>
      </div>

      <div class="dots dots--bottom" aria-hidden="true"></div>
    </section>

    <section class="sec sec-rsvp bg-leather" id="rsvp" aria-label="RSVP">
      <h2 class="rsvp__title">RSVP</h2>

      <div class="rsvp-card reveal reveal--zoom">
        <form id="rsvpForm" class="rsvp-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
          @csrf @include('partials.hp')
          <div class="mb-3">
            <label for="rsvpName" class="rsvp-label">Nama</label>
            <input type="text" class="form-control field-gold" id="rsvpName" maxlength="80" autocomplete="name" value="{{ $tamu?->nama_tamu ?? '' }}" readonly>
            <div class="invalid-feedback">Mohon isi nama Anda.</div>
          </div>

          <fieldset class="mb-3">
            <legend class="rsvp-label">Apakah Berkenan Hadir?</legend>
            <input type="radio" class="btn-check" name="status_kehadiran" id="attYes" value="hadir" autocomplete="off" @checked(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'hadir') required>
            <label class="choice" for="attYes">Ya, Hadir</label>
            <input type="radio" class="btn-check" name="status_kehadiran" id="attMaybe" value="ragu" autocomplete="off" @checked(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'ragu')>
            <label class="choice" for="attMaybe">Belum pasti</label>
            <input type="radio" class="btn-check" name="status_kehadiran" id="attNo" value="tidak_hadir" autocomplete="off" @checked(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'tidak_hadir')>
            <label class="choice" for="attNo">Maaf, Tidak Dapat Hadir</label>
            <p class="field-error" id="attError" hidden>Silakan pilih salah satu.</p>
          </fieldset>

          <div class="mb-3">
            <label for="rsvpMessage" class="rsvp-label">Ucapan &amp; Doa</label>
            <textarea class="form-control field-gold" id="rsvpMessage" name="isi_ucapan" rows="6" maxlength="350">{{ old('isi_ucapan') }}</textarea>
          </div>

          <div class="mb-3">
            <label for="rsvpJumlah" class="rsvp-label">Jumlah orang</label>
            <input type="number" class="form-control field-gold" id="rsvpJumlah" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required>
          </div>
          <div class="text-center">
            <button type="submit" class="btn btn-rsvp" id="rsvpSubmit" @disabled(!$bisaIsi)>Konfirmasi</button>
          </div>
          <div id="rsvpFeedback" class="rsvp-feedback" role="status" aria-live="polite" data-pesan></div>
        </form>
      </div>

      <p class="rsvp__quote reveal">
        “Merupakan suatu kehormatan dan kebanggaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu.”
      </p>
    </section>

    <section class="sec sec-ucapan" id="ucapan" aria-label="Ucapan dan doa">
      <h2 class="title-script reveal">Ucapan &amp; Doa</h2>
      <div class="ucapan-daftar">
        @forelse($u->ucapan as $c)
        <article class="ucapan-item reveal"><strong>{{ $c->nama_pengirim }}</strong><time>{{ $c->tanggal_kirim->diffForHumans() }}</time><p>{{ $c->isi_ucapan }}</p></article>
        @empty
        <p class="amplop-intro">Jadilah yang pertama memberi ucapan.</p>
        @endforelse
      </div>
    </section>

    @if($u->rekening->isNotEmpty())
    <section class="sec sec-amplop bg-leather" id="amplop" aria-label="Amplop digital">
      <h2 class="title-script reveal">Amplop Digital</h2>
      <p class="amplop-intro reveal">Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
      @foreach($u->rekening as $r)
      <article class="kartu-rekening reveal">
        <small>{{ $r->nama_bank }}</small>
        <strong>{{ $r->nomor_rekening }}</strong>
        <span>a.n. {{ $r->atas_nama }}</span><br>
        <button type="button" class="btn btn-rsvp" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin</button>
      </article>
      @endforeach
      @if($bisaIsi)
      <details class="konfirmasi-amplop">
        <summary>Sudah kirim? Konfirmasi di sini</summary>
        <div class="rsvp-card">
          <form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
            @csrf @include('partials.hp')
            <div class="mb-3"><label for="amplopRekening" class="rsvp-label">Ke rekening</label>
              <select class="form-control field-gold" id="amplopRekening" name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
            <div class="mb-3"><label for="amplopNominal" class="rsvp-label">Nominal (Rp)</label>
              <input type="number" class="form-control field-gold" id="amplopNominal" name="nominal" min="1000" step="1000" required></div>
            <div class="mb-3"><label for="amplopPesan" class="rsvp-label">Pesan (opsional)</label>
              <input class="form-control field-gold" id="amplopPesan" name="pesan" maxlength="255"></div>
            <div class="text-center"><button type="submit" class="btn btn-rsvp">Kirim konfirmasi</button></div>
            <p class="rsvp-feedback" data-pesan role="alert"></p>
          </form>
        </div>
      </details>
      @endif
    </section>
    @endif
  </main>

  
  <button type="button" class="music-btn" id="musicBtn" aria-label="Putar atau jeda musik" aria-pressed="false" hidden>
    <i class="bi bi-play-fill" aria-hidden="true"></i>
  </button>

  <div class="modal fade" id="lightbox" tabindex="-1" aria-label="Pratinjau foto" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content bg-transparent border-0">
        <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" aria-label="Tutup"></button>
        <img id="lightboxImg" class="img-fluid rounded" alt="">
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ $aset('js/script.js') }}"></script>
</body>
</html>
