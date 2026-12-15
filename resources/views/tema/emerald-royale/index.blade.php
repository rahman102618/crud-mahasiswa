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
    $namaTamu = $tamu?->nama_tamu ?? 'Tamu Undangan';
    $inisialPria = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_pria, 0, 1));
    $inisialWanita = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_wanita, 0, 1));
    $jamAcara = substr($u->jam_mulai, 0, 5) . ($u->jam_selesai ? ' – ' . substr($u->jam_selesai, 0, 5) : ' – selesai') . ' WIB';
    $petaUrl = ($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true))
        ? $u->link_maps
        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode($u->nama_tempat . ', ' . $u->alamat_tempat);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Undangan Pernikahan {{ $u->pasangan() }}</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,700;1,400&family=Jost:wght@300;400&family=Pinyon+Script&display=swap" rel="stylesheet">
  <link href="{{ asset('desain/emerald-royale/asli/style.css') }}?v=20261213" rel="stylesheet">
<meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <style>
.bilah-contoh{position:fixed;inset:0 0 auto;z-index:9999;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(20,32,24,.92);color:#fff;font-size:.84rem;font-family:system-ui,sans-serif;backdrop-filter:blur(8px)}
.bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
.bilah-contoh .bc-nama{opacity:.75}
.bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#24432f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
.bilah-contoh del{color:#b1392f;font-weight:500}
.bilah-draft{background:#8a5a16}
.bilah-contoh .ikon{width:1.1em;height:1.1em;flex:none}
@@media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
.hp{position:absolute!important;left:-10000px;width:1px;height:1px;overflow:hidden}
.nesa-toast{position:fixed;left:50%;top:56px;z-index:10000;transform:translateX(-50%);background:#24432f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;font-family:system-ui,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
.nesa-toast-galat{background:#9d2c22}
</style>
<style>
.nesa-arch-inisial{position:absolute;inset:0;display:grid;place-items:center;font-family:'Pinyon Script',cursive;font-size:64px;color:#f5e2a3}
.nesa-arch-inisial.besar{font-size:96px}
.nesa-amplop{margin-top:22px;text-align:left}
.nesa-amplop label{display:block;margin-bottom:14px}
.nesa-amplop input,.nesa-amplop select{display:block;width:100%;margin-top:5px;padding:10px 12px;border:1px solid rgba(212,175,95,.5);border-radius:10px;background:rgba(255,255,255,.06);color:inherit}
.nesa-amplop button{width:100%;padding:12px;border:1px solid #d4af5f;border-radius:999px;background:transparent;color:#f5e2a3;letter-spacing:2px;text-transform:uppercase;font-size:11px;cursor:pointer}
</style>
<script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
</head>
<body class="locked mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">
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

<div id="progress"></div>
<canvas id="fx"></canvas>

<svg width="0" height="0" style="position:absolute"><defs>
  <path id="circ" d="M100,100 m-82,0 a82,82 0 1,1 164,0 a82,82 0 1,1 -164,0"/>
</defs></svg>

<section id="cover">
  <div class="door left"></div><div class="door right"></div>

  <svg width="0" height="0" style="position:absolute"><symbol id="cn" viewBox="0 0 80 80">
    <path d="M3 62V3H62" fill="none" stroke="#d4af5f" stroke-width="1.5"/>
    <path d="M12 48V12H48" fill="none" stroke="#d4af5f" stroke-opacity=".5"/>
    <path d="M22 16l6 6-6 6-6-6z" fill="#d4af5f"/>
  </symbol></svg>
  <div class="cv-frame"></div>
  <svg class="cv-corner c1" viewBox="0 0 80 80"><use href="#cn"/></svg>
  <svg class="cv-corner c2" viewBox="0 0 80 80"><use href="#cn"/></svg>
  <svg class="cv-corner c3" viewBox="0 0 80 80"><use href="#cn"/></svg>
  <svg class="cv-corner c4" viewBox="0 0 80 80"><use href="#cn"/></svg>

  <span class="sticker cv-s1" style="--r:-12deg">🕊️</span>
  <span class="sticker cv-s2" style="--r:10deg">💍</span>
  <span class="sticker cv-s3" style="--r:-8deg">🌹</span>
  <span class="sticker cv-s4" style="--r:12deg">✨</span>

  <div class="cover-content text-center">
    <svg class="flourish" viewBox="0 0 300 30"><path d="M5 15 H110 M190 15 H295" stroke="#d4af5f" fill="none"/><path d="M150 3 L162 15 L150 27 L138 15Z" fill="#d4af5f"/><circle cx="122" cy="15" r="3" fill="#d4af5f"/><circle cx="178" cy="15" r="3" fill="#d4af5f"/></svg>
    <p class="kicker mb-1">The Wedding of</p>
    <p class="cv-top">Undangan Pernikahan</p>

    <div class="cv-stage" id="stage">
      <div class="cv-glow"></div>
      <svg class="badge" viewBox="0 0 200 200"><text><textPath href="#circ">SAVE THE DATE ✦ {{ $u->tanggal_acara->translatedFormat('d · m · Y') }} ✦ SAVE THE DATE ✦</textPath></text></svg>
      <div class="arch ph cv-arch cv-groom pulse" id="groom" role="slider" tabindex="0"
           aria-label="Geser foto mempelai pria ke arah mempelai wanita"
           aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
        @if($u->foto_pria)<img src="{{ route('undangan.media', [$u, 'foto_pria']) }}" alt="{{ $u->nama_pria }}" draggable="false">@else<span class="nesa-arch-inisial">{{ $inisialPria }}</span>@endif
      </div>
      <div class="cv-hint"><span>Geser</span><i>→</i></div>
      <div class="arch ph cv-arch cv-bride" id="bride">
        @if($u->foto_wanita)<img src="{{ route('undangan.media', [$u, 'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" draggable="false">@else<span class="nesa-arch-inisial">{{ $inisialWanita }}</span>@endif
      </div>

      <div class="cv-track" aria-hidden="true">
        <span class="cv-rail"></span>
        <span class="cv-fill"></span>
        <span class="cv-knob">✦</span>
        <span class="cv-end">♥</span>
      </div>
      <span class="cv-heart">💞</span>
    </div>
    <p class="cv-caption" id="caption">Geser foto mempelai pria ke arah mempelai wanita</p>

    <h1 class="script gold">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
    <p class="cv-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
    <p class="cv-chip" id="chip"></p>
    <p class="cv-quote">“Dua jiwa, satu perjalanan”</p>

    <p class="small-cap mb-0">Kepada Yth. Bapak/Ibu/Saudara/i</p>
    <p class="guest" id="guestName">{{ $namaTamu }}</p>
    <button id="openBtn" class="btn-gold shine" disabled>Buka Undangan</button>
  </div>
</section>

<main id="invitation">

  <section class="hero text-center">
    <video class="bgvid" autoplay muted loop playsinline preload="auto"><source src="{{ asset('desain/emerald-royale/asli/video/bg.mp4') }}" type="video/mp4"></video>
    <div class="veil"></div>
    <span class="sticker s-a" style="--r:-12deg">🕊️</span>
    <span class="sticker s-b" style="--r:10deg">💍</span>
    <span class="sticker s-c" style="--r:-6deg">🌹</span>

    <span class="floating-deco d-1">✨</span>
    <span class="floating-deco d-2">🕊️</span>
    <span class="floating-deco d-3">🌸</span>
    <div class="hero-in">
      <p class="kicker">Kami mengundang Anda ke pernikahan</p>
      <div class="duo big">
        <div class="arch ph a-l">@if($u->foto_pria)<img src="{{ route('undangan.media', [$u, 'foto_pria']) }}" alt="{{ $u->nama_pria }}" style="object-position:50% 20%">@else<span class="nesa-arch-inisial">{{ $inisialPria }}</span>@endif</div>
        <svg class="badge" viewBox="0 0 200 200"><text><textPath href="#circ">WE ARE GETTING MARRIED ✦ FOREVER &amp; ALWAYS ✦</textPath></text><text x="100" y="116" text-anchor="middle" class="bm">{{ $inisialPria }}&amp;{{ $inisialWanita }}</text></svg>
        <div class="arch ph a-r">@if($u->foto_wanita)<img src="{{ route('undangan.media', [$u, 'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" style="object-position:50% 20%">@else<span class="nesa-arch-inisial">{{ $inisialWanita }}</span>@endif</div>
      </div>
      <h2 class="script gold names">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h2>
      <div class="orn"><i></i></div>
      <p class="date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
      <div id="countdown" class="d-flex justify-content-center gap-2 gap-md-3 mt-4">
        <div><b id="cd-d">0</b><small>Hari</small></div>
        <div><b id="cd-h">0</b><small>Jam</small></div>
        <div><b id="cd-m">0</b><small>Menit</small></div>
        <div><b id="cd-s">0</b><small>Detik</small></div>
      </div>
      <p class="scroll-hint">Gulir ke bawah ↓</p>
    </div>
  </section>

  <div class="marquee"><div class="track">
    <span>SAVE THE DATE ✦ {{ strtoupper($u->tanggal_acara->translatedFormat('j F Y')) }} ✦ {{ strtoupper($u->nama_pria) }} &amp; {{ strtoupper($u->nama_wanita) }} ✦ FOREVER &amp; ALWAYS ✦ </span>
    <span>SAVE THE DATE ✦ {{ strtoupper($u->tanggal_acara->translatedFormat('j F Y')) }} ✦ {{ strtoupper($u->nama_pria) }} &amp; {{ strtoupper($u->nama_wanita) }} ✦ FOREVER &amp; ALWAYS ✦ </span>
  </div></div>

  <section class="opening text-center reveal">
    <div class="container" style="max-width:680px">
      <p class="kicker">Salam Bahagia &amp; Sejahtera</p>
      <p class="script gold" style="font-size:2.6rem">Dengan Restu &amp; Doa</p>
      <p class="lead-serif">Dengan memohon rahmat dan restu Tuhan Yang Maha Esa, kami bermaksud menyelenggarakan pernikahan putra-putri kami.</p>
    </div>
  </section>

  <section class="quote text-center reveal">
    <span class="sticker s-l" style="--r:-10deg">💌</span>
    <span class="sticker s-r" style="--r:12deg">✨</span>
    <div class="container" style="max-width:700px">
      <svg class="flourish" viewBox="0 0 300 30"><path d="M5 15 H110 M190 15 H295" stroke="#d4af5f" fill="none"/><path d="M150 3 L162 15 L150 27 L138 15Z" fill="#d4af5f"/><circle cx="122" cy="15" r="3" fill="#d4af5f"/><circle cx="178" cy="15" r="3" fill="#d4af5f"/></svg>
      <p class="script gold" style="font-size:2.8rem">Dua jiwa, satu perjalanan</p>
      <p class="lead-serif">{{ $u->kutipan ?: 'Dengan segala syukur, kami mengundang Anda untuk menjadi saksi dan memberi restu pada hari bahagia kami.' }}</p>
      <span class="tape">Forever &amp; Always</span>
    </div>
  </section>

  <section class="couple reveal">
    <svg width="0" height="0" style="position:absolute"><symbol id="branch" viewBox="0 0 60 220">
      <path d="M28 214C25 150 31 70 28 6" fill="none" stroke="#d4af5f" stroke-width="1.3"/>
      <g fill="#d4af5f" fill-opacity=".9">
        <path transform="translate(27 200)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(29 182) scale(-1 1)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(27 160) scale(.95)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(29 140) scale(-.95 .95)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(28 116) scale(.85)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(28 96) scale(-.85 .85)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(28 70) scale(.72)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(28 50) scale(-.72 .72)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
        <path transform="translate(28 28) scale(.6)" d="M0 0C-14-6-22-20-22-32C-8-30 0-16 0 0Z"/>
      </g>
      <path d="M28 0l4 6-4 6-4-6z" fill="#f5e2a3"/>
    </symbol></svg>

    <div class="cupid" id="cupid" role="img" aria-label="Dewa cinta terbang membawa panah cinta">
      <div class="cp-flip"><div class="cp-spin">
        <svg viewBox="0 0 140 130" aria-hidden="true">
          <g transform="translate(-5 -6)"><g class="cp-w cp-back">
            <path d="M62 58C40 56 14 44 8 18C30 14 52 28 62 46Z" fill="#f4ecd8" stroke="#c9a24d" stroke-width="2.2" stroke-linejoin="round"/>
            <path d="M48 44C38 38 26 30 18 24M54 50C42 46 30 40 20 34" stroke="#c9a24d" stroke-width="1.4" fill="none" stroke-linecap="round"/>
          </g></g>
          <g class="cp-leg">
            <ellipse cx="60" cy="100" rx="6" ry="9" fill="#ffd9b8" stroke="#6b4528" stroke-width="2" transform="rotate(10 60 100)"/>
            <ellipse cx="74" cy="99" rx="6" ry="9" fill="#ffd9b8" stroke="#6b4528" stroke-width="2" transform="rotate(-18 74 99)"/>
          </g>
          <ellipse cx="66" cy="80" rx="15" ry="17" fill="#ffd9b8" stroke="#6b4528" stroke-width="2.2"/>
          <path d="M56 66L78 90" stroke="#d4af5f" stroke-width="4" stroke-linecap="round"/>
          <path d="M51 86C54 100 78 100 81 86C74 91 58 91 51 86Z" fill="#e9c1b5" stroke="#6b4528" stroke-width="2" stroke-linejoin="round"/>
          <path d="M82 62H122" stroke="#8a6238" stroke-width="2.8" stroke-linecap="round"/>
          <path d="M86 62L77 55L81 62L77 69Z" fill="#fff" stroke="#6b4528" stroke-width="1.4" stroke-linejoin="round"/>
          <path transform="translate(129 62) rotate(-90)" d="M0 8C-10 0-9-9-3-9C-1-9 0-7 0-6C0-7 1-9 3-9C9-9 10 0 0 8Z" fill="#e0475b" stroke="#6b4528" stroke-width="1.6" stroke-linejoin="round"/>
          <g class="cp-w">
            <path d="M62 58C40 56 14 44 8 18C30 14 52 28 62 46Z" fill="#fff" stroke="#c9a24d" stroke-width="2.2" stroke-linejoin="round"/>
            <path d="M48 44C38 38 26 30 18 24M54 50C42 46 30 40 20 34" stroke="#c9a24d" stroke-width="1.4" fill="none" stroke-linecap="round"/>
          </g>
          <path d="M96 24C118 38 118 86 96 100" fill="none" stroke="#c9a24d" stroke-width="4.5" stroke-linecap="round"/>
          <path d="M96 24V100" stroke="#f4ecd8" stroke-width="1.5"/>
          <path d="M72 72C84 76 100 70 108 63" fill="none" stroke="#6b4528" stroke-width="9" stroke-linecap="round"/>
          <path d="M72 72C84 76 100 70 108 63" fill="none" stroke="#ffd9b8" stroke-width="5.4" stroke-linecap="round"/>
          <circle cx="111" cy="62" r="5.5" fill="#ffd9b8" stroke="#6b4528" stroke-width="2"/>
          <circle cx="68" cy="47" r="21" fill="#ffd9b8" stroke="#6b4528" stroke-width="2.4"/>
          <path d="M49 41C48 26 66 20 80 26C86 29 88 34 87 38C80 31 66 31 58 40Z" fill="#f5c451" stroke="#6b4528" stroke-width="2.2" stroke-linejoin="round"/>
          <path d="M68 26C62 17 72 12 76 18C79 22 73 25 71 23" fill="none" stroke="#6b4528" stroke-width="2.2" stroke-linecap="round"/>
          <circle cx="61" cy="50" r="2.8" fill="#3b2415"/><circle cx="76" cy="50" r="2.8" fill="#3b2415"/>
          <circle cx="62" cy="49" r="1" fill="#fff"/><circle cx="77" cy="49" r="1" fill="#fff"/>
          <circle cx="56" cy="57" r="4.2" fill="#ff8fa3" opacity=".55"/><circle cx="82" cy="57" r="4.2" fill="#ff8fa3" opacity=".55"/>
          <path d="M63 58C67 64 74 64 77 58" fill="none" stroke="#6b4528" stroke-width="2.2" stroke-linecap="round"/>
        </svg>
      </div></div>
    </div>

    <div class="container">
      <h2 class="title">Mempelai</h2>
      <div class="orn"><i></i></div>
      <div class="row g-5 justify-content-center mt-1 text-center">
        <div class="col-md-5">
          <div class="wrap-arch">
            <svg class="branch bl" viewBox="0 0 60 220"><use href="#branch" width="60" height="220"/></svg>
            <svg class="branch br" viewBox="0 0 60 220"><use href="#branch" width="60" height="220"/></svg>
            <i class="tw" style="top:6%;left:14%"></i>
            <i class="tw" style="top:32%;right:6%;animation-delay:-1s"></i>
            <i class="tw" style="bottom:24%;left:8%;animation-delay:-1.8s"></i>
            <div class="arch big ph">@if($u->foto_pria)<img src="{{ route('undangan.media', [$u, 'foto_pria']) }}" alt="{{ $u->nama_pria }}" style="object-position:50% 15%">@else<span class="nesa-arch-inisial besar">{{ $inisialPria }}</span>@endif</div>
            <span class="tape role">Mempelai Pria</span>
          </div>
          <h3 class="script gold">{{ $u->nama_pria }}</h3>
          @if($u->ortu_pria)<p class="parents">{{ $u->ortu_pria }}</p>@endif
        </div>

        <div class="col-md-2 pair-mid" aria-hidden="true">
          <span class="pm-line"></span>
          <svg class="pm-rings" viewBox="0 0 80 50" width="74"><circle cx="30" cy="28" r="16" fill="none" stroke="#d4af5f" stroke-width="2"/><circle cx="50" cy="28" r="16" fill="none" stroke="#f5e2a3" stroke-width="2"/><path d="M30 5l4 5-4 5-4-5z" fill="#f5e2a3"/></svg>
          <span class="script gold pm-amp">&amp;</span>
          <span class="pm-line"></span>
        </div>

        <div class="col-md-5">
          <div class="wrap-arch">
            <svg class="branch bl" viewBox="0 0 60 220"><use href="#branch" width="60" height="220"/></svg>
            <svg class="branch br" viewBox="0 0 60 220"><use href="#branch" width="60" height="220"/></svg>
            <i class="tw" style="top:8%;right:14%;animation-delay:-.6s"></i>
            <i class="tw" style="top:36%;left:6%;animation-delay:-1.4s"></i>
            <i class="tw" style="bottom:26%;right:8%;animation-delay:-2.1s"></i>
            <div class="arch big ph">@if($u->foto_wanita)<img src="{{ route('undangan.media', [$u, 'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" style="object-position:50% 15%">@else<span class="nesa-arch-inisial besar">{{ $inisialWanita }}</span>@endif</div>
            <span class="tape role">Mempelai Wanita</span>
          </div>
          <h3 class="script gold">{{ $u->nama_wanita }}</h3>
          @if($u->ortu_wanita)<p class="parents">{{ $u->ortu_wanita }}</p>@endif
        </div>

      </div>
    </div>
  </section>

  <section class="facts reveal">
    <div class="container">
      <h2 class="title">Mengenal Kami</h2>
      <div class="orn"><i></i></div>
      <div class="row g-4 justify-content-center">
        <div class="col-md-5"><div class="frame">
          <h3 class="script gold">{{ $u->nama_pria }}</h3>
          <ul class="fact-list">
            <li><span>Hobi</span><b>Berpetualang</b></li>
            <li><span>Makanan favorit</span><b>Masakan rumahan</b></li>
            <li><span>Lagu favorit</span><b>Lagu romantis</b></li>
            <li><span>Sifat</span><b>Peduli</b></li>
          </ul>
        </div></div>
        <div class="col-md-5"><div class="frame">
          <h3 class="script gold">{{ $u->nama_wanita }}</h3>
          <ul class="fact-list">
            <li><span>Hobi</span><b>Berpetualang</b></li>
            <li><span>Makanan favorit</span><b>Masakan rumahan</b></li>
            <li><span>Lagu favorit</span><b>Lagu romantis</b></li>
            <li><span>Sifat</span><b>Penyayang</b></li>
          </ul>
        </div></div>
      </div>
    </div>
  </section>

  <section class="story reveal">
    <div class="container" style="max-width:760px">
      <h2 class="title">Kisah Kami</h2>
      <div class="orn"><i></i></div>
      <div class="timeline">
        <div class="tl"><span>Awal</span><div><h4>Awal Pertemuan</h4><p>Semua bermula beberapa tahun lalu. Takdir mempertemukan kami di sebuah acara. Awalnya hanya saling mengenal sebagai teman biasa, namun kenyamanan dalam setiap obrolan perlahan menumbuhkan benih-benih rasa yang berbeda. Hubungan kami pun berlanjut menjadi sepasang kekasih.</p></div></div>
        <div class="tl"><span>Bersama</span><div><h4>Perjalanan Bersama</h4><p>Waktu telah berlalu, membawa kami melewati berbagai cerita, tawa, dan tantangan. Jarak, waktu, dan dinamika kehidupan justru mendewasakan cara kami saling memahami. Kami belajar bahwa cinta bukan hanya tentang kebahagiaan saat bersama, melainkan tentang komitmen untuk saling mendukung, bertumbuh, dan setia dalam setiap keadaan.</p></div></div>
        <div class="tl"><span>Lamaran</span><div><h4>Satu Tujuan</h4><p>Hingga akhirnya, kami menyadari bahwa masa depan yang ingin kami tuju adalah masa depan yang kami bangun bersama. Di hadapan keluarga tercinta, kami memantapkan hati untuk melangkah ke jenjang yang lebih sakral.</p>
        <img class="tl-photo" src="{{ $u->galeri->isNotEmpty() ? route('undangan.foto', [$u, $u->galeri->first()]) : asset('desain/emerald-royale/asli/img/imgbg-live.jpg') }}" alt="Momen kami" loading="lazy">
        </div></div>
        <div class="tl"><span>Menikah</span><div><h4>Menuju Babak Baru</h4><p>Kini, dengan restu orang tua dan keyakinan penuh di hati, kami siap memulai babak baru sebagai suami istri. Hari pernikahan ini adalah awal dari janji seumur hidup kami untuk saling menjaga hingga akhir usia.</p></div></div>
      </div>
    </div>
  </section>

  <section class="family reveal">
    <div class="container">
      <h2 class="title">Sambutan Keluarga</h2>
      <div class="orn"><i></i></div>
      <div class="row g-4 justify-content-center">
        <div class="col-md-5"><div class="frame">
          <p class="lead-serif">Dengan penuh syukur, kami menyambut hari bahagia putra kami, {{ $u->nama_pria }}. Semoga ia dan {{ $u->nama_wanita }} senantiasa saling menjaga dan membangun keluarga yang penuh kasih.</p>
          <p class="sign">{{ $u->ortu_pria ?: 'Keluarga mempelai pria' }}</p>
        </div></div>
        <div class="col-md-5"><div class="frame">
          <p class="lead-serif">Dengan bangga dan penuh syukur, kami menyambut hari bahagia putri kami, {{ $u->nama_wanita }}. Terima kasih atas doa dan kehadiran Bapak/Ibu/Saudara/i.</p>
          <p class="sign">{{ $u->ortu_wanita ?: 'Keluarga mempelai wanita' }}</p>
        </div></div>
      </div>
    </div>
  </section>

  <section class="events reveal">
    <span class="sticker s-l" style="--r:8deg">🥂</span>
    <div class="container">
      <h2 class="title">Waktu &amp; Tempat</h2>
      <div class="orn"><i></i></div>
      <div class="row g-4 mt-1 justify-content-center">
        <div class="col-md-5"><div class="frame tilt">
          <svg viewBox="0 0 24 24" width="38" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="9" cy="12" r="5"/><circle cx="15" cy="12" r="5"/></svg>
          <h3>{{ $u->judul_acara }}</h3>
          <p class="big-d">{{ $u->tanggal_acara->translatedFormat('j F Y') }}</p><p>Pukul {{ $jamAcara }}</p>
          <p class="place"><strong>{{ $u->nama_tempat }}</strong><br>{{ $u->alamat_tempat }}</p>
        </div></div>
        @foreach($u->acara as $a)
        <div class="col-md-5"><div class="frame tilt">
          <svg viewBox="0 0 24 24" width="38" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M8 3h8l-1 7a3 3 0 0 1-6 0zM12 13v7M8 21h8"/></svg>
          <h3>{{ $a->nama_acara }}</h3>
          <p class="big-d">{{ $a->tanggal->translatedFormat('j F Y') }}</p><p>Pukul {{ substr($a->jam_mulai, 0, 5) }}{{ $a->jam_selesai ? ' – ' . substr($a->jam_selesai, 0, 5) : ' – selesai' }} WIB</p>
          <p class="place"><strong>{{ $a->lokasi }}</strong><br>{{ $a->alamat }}</p>
        </div></div>
        @endforeach
      </div>

      <div class="dress text-center">
        <h3>Dress Code</h3>
        <p class="parents">Tampil elegan dengan nuansa warna berikut</p>
        <div class="d-flex justify-content-center gap-3">
          <i style="background:#12403a"></i><i style="background:#d4af5f"></i><i style="background:#f4ecd8"></i><i style="background:#e9c1b5"></i>
        </div>
      </div>

      <div class="text-center mt-5 d-flex gap-3 justify-content-center flex-wrap">
        <a class="btn-gold shine" target="_blank" rel="noopener" href="{{ $petaUrl }}">Lihat Lokasi</a>
        <a class="btn-line" id="calBtn" href="#">Simpan ke Kalender</a>
      </div>
    </div>
  </section>

  <section class="rundown alt reveal">
    <div class="container" style="max-width:760px">
      <h2 class="title">Rundown Acara</h2>
      <div class="orn"><i></i></div>
      <div class="timeline">
        <div class="tl"><span>{{ $mulai->copy()->subMinutes(30)->format('H.i') }}</span><div><h4>Penyambutan Tamu</h4><p>Registrasi dan penerimaan tamu undangan.</p></div></div>
        <div class="tl"><span>{{ $mulai->format('H.i') }}</span><div><h4>{{ $u->judul_acara }}</h4><p>Prosesi {{ strtolower($u->judul_acara) }}.</p></div></div>
        @foreach($u->acara as $a)
        <div class="tl"><span>{{ str_replace(':', '.', substr($a->jam_mulai, 0, 5)) }}</span><div><h4>{{ $a->nama_acara }}</h4><p>{{ $a->lokasi }}</p></div></div>
        @endforeach
        <div class="tl"><span>{{ $selesai->format('H.i') }}</span><div><h4>Penutup</h4><p>Acara selesai. Terima kasih atas kehadiran Anda.</p></div></div>
      </div>
    </div>
  </section>

  <section class="maps reveal">
    <div class="container" style="max-width:860px">
      <h2 class="title">Peta Lokasi</h2>
      <div class="orn"><i></i></div>
      <div class="map-wrap">
        <iframe title="Peta lokasi acara" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
          src="https://www.google.com/maps?q={{ urlencode($u->nama_tempat . ', ' . $u->alamat_tempat) }}&amp;output=embed"></iframe>
      </div>
      <p class="parents text-center mt-3">{{ $u->nama_tempat }}, {{ $u->alamat_tempat }}</p>
      <div class="text-center mt-3">
        <a class="btn-gold shine" target="_blank" rel="noopener" href="{{ $petaUrl }}">Buka di Google Maps</a>
      </div>
    </div>
  </section>

  <section class="guestinfo alt reveal">
    <div class="container" style="max-width:700px">
      <h2 class="title">Info untuk Tamu</h2>
      <div class="orn"><i></i></div>
      <details class="faq" open><summary>Parkir</summary><p>Area parkir tersedia di lokasi acara. Mohon mengikuti arahan petugas parkir.</p></details>
      <details class="faq"><summary>Dress Code</summary><p>Mohon mengenakan busana dengan nuansa emerald, emas, krem, atau blush agar serasi dengan tema acara.</p></details>
      <details class="faq"><summary>Membawa Anak</summary><p>Anak-anak dipersilakan hadir bersama orang tua. Mohon dampingi selama acara berlangsung.</p></details>
      <details class="faq"><summary>Cara Menuju Lokasi</summary><p>Gunakan tombol "Buka di Google Maps" pada bagian peta di atas untuk petunjuk arah dari lokasi Anda.</p></details>
    </div>
  </section>

  <section class="live text-center reveal">
    <div class="container" style="max-width:560px">
      <div class="frame">
        <span class="live-ic">📡</span>
        <h3>Siaran Langsung</h3>
        <p class="parents">Bagi Anda yang tidak dapat hadir, saksikan prosesi acara kami secara langsung.</p>
        <a class="btn-gold shine" target="_blank" rel="noopener" href="https://www.youtube.com/">Tonton Siaran</a>
      </div>
    </div>
  </section>

  <section class="gallery reveal">
    <div class="container">
      <h2 class="title">Galeri</h2>
      <div class="orn"><i></i></div>
      
      @php
        $fotoGaleri = $u->galeri->isNotEmpty()
            ? $u->galeri->map(fn ($f) => route('undangan.foto', [$u, $f]))->values()
            : collect(['imgbg-live.jpg', 'imgbg-rundown.jpg', 'imgbg-peta.jpg', 'imgbg-info.jpg', 'imgbg-live.jpg'])
                ->map(fn ($f) => asset('desain/emerald-royale/asli/img/' . $f));
      @endphp
      <div class="gallery-grid mt-4">
        <div class="shot g-left-big"><img src="{{ $fotoGaleri[0] }}" alt="Foto kami" style="object-position: 50% 20%;"></div>
        <div class="g-right-side">
          <div class="shot"><img src="{{ $fotoGaleri[1 % $fotoGaleri->count()] }}" alt="Momen kami"></div>
          <div class="g-right-mid">
            <div class="shot"><img src="{{ $fotoGaleri[2 % $fotoGaleri->count()] }}" alt="Momen kami"></div>
            <div class="shot"><img src="{{ $fotoGaleri[3 % $fotoGaleri->count()] }}" alt="Momen kami"></div>
          </div>
          <div class="shot"><img src="{{ $fotoGaleri[4 % $fotoGaleri->count()] }}" alt="Momen kami"></div>
        </div>
      </div>
    </div>
  </section>

  <section class="memories reveal">
    <div class="container">
      <h2 class="title">Kenangan</h2>
      <div class="orn"><i></i></div>
      <p class="text-center parents">Geser foto untuk menata ulang. Ketuk untuk membalik.</p>
      <div class="pol-stage" id="polStage">
        <div class="pol" data-r="-9"><div class="pol-in">
          <div class="pf"><img src="{{ $fotoGaleri[0 % $fotoGaleri->count()] }}" alt="Foto formal berdua" draggable="false" loading="lazy"><span>Berdua, selalu</span></div>
          <div class="pb"><p>Satu bingkai, seribu cerita.</p></div></div></div>
        <div class="pol" data-r="6"><div class="pol-in">
          <div class="pf"><img src="{{ $fotoGaleri[1 % $fotoGaleri->count()] }}" alt="Momen lamaran" draggable="false" loading="lazy"><span>Hari kami berkomitmen</span></div>
          <div class="pb"><p>Dari satu langkah kecil menuju janji seumur hidup.</p></div></div></div>
        <div class="pol" data-r="-4"><div class="pol-in">
          <div class="pf"><img src="{{ $fotoGaleri[2 % $fotoGaleri->count()] }}" alt="Potret dekat berdua" draggable="false" loading="lazy"><span>Tatapan yang sama</span></div>
          <div class="pb"><p>Tanpa kata pun, kami saling mengerti.</p></div></div></div>
        <div class="pol" data-r="8"><div class="pol-in">
          <div class="pf"><img src="{{ $fotoGaleri[3 % $fotoGaleri->count()] }}" alt="Berdua di taman" draggable="false" loading="lazy"><span>Santai di taman</span></div>
          <div class="pb"><p>Hal sederhana terasa istimewa bila bersamamu.</p></div></div></div>
        <div class="pol" data-r="-7"><div class="pol-in">
          <div class="pf"><img src="{{ $fotoGaleri[4 % $fotoGaleri->count()] }}" alt="Gaun dan jas putih" draggable="false" loading="lazy"><span>Menuju hari bahagia</span></div>
          <div class="pb"><p>Sebentar lagi, kami resmi menjadi satu.</p></div></div></div>
      </div>
    </div>
  </section>

  <section class="song alt reveal">
    <div class="container text-center" style="max-width:640px">
      <h2 class="title">Lagu Kami</h2>
      <div class="orn"><i></i></div>
      <div class="vinyl" id="vinyl"><span class="v-label">{{ $inisialPria }}&amp;{{ $inisialWanita }}</span></div>
      <h3 id="songTitle">Lagu Kami — {{ $u->pasangan() }}</h3>
      <p class="parents" id="songNote">Putar lagu yang menemani perjalanan kami.</p>
      <button class="btn-gold shine" id="songBtn" type="button">Putar Lagu</button>
      <audio id="songAudio" src="{{ $u->musik ? route('undangan.media', [$u, 'musik']) : asset('desain/emerald-royale/asli/audio/musik.mp3') }}" preload="none"></audio>

      <div class="together" id="together">
        <p class="kicker">Menuju hari bahagia</p>
        <p class="big-num" id="daysNum">0</p>
        <p class="parents" id="daysSub">hari lagi</p>
      </div>
    </div>
  </section>

  <section class="quiz reveal">
    <div class="container" style="max-width:620px">
      <h2 class="title">Kuis Kami</h2>
      <div class="orn"><i></i></div>
      <p class="lead-serif text-center">Seberapa kenal kamu dengan {{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}?</p>
      <div class="frame mt-4">
        <div id="quizBody">
          <div class="q-top"><span id="qNum"></span><span id="qScore"></span></div>
          <div class="q-bar"><i id="qBar"></i></div>
          <h3 id="qText"></h3>
          <div class="q-opts" id="qOpts"></div>
          <p class="q-note" id="qNote"></p>
          <button class="btn-gold shine" id="qNext" type="button" hidden>Lanjut</button>
        </div>
        <div id="qEnd" hidden>
          <p class="kicker">Skor akhirmu</p>
          <p class="q-final" id="qFinal"></p>
          <p class="lead-serif" id="qMsg"></p>
          <button class="btn-line mt-3" id="qAgain" type="button">Main Lagi</button>
        </div>
      </div>
    </div>
  </section>

  <section class="hashtag text-center reveal">
    <div class="container" style="max-width:640px">
      <h2 class="title">Bagikan Momen</h2>
      <div class="orn"><i></i></div>
      <p class="lead-serif">Abadikan kebahagiaan bersama kami. Gunakan hashtag ini saat mengunggah foto dan videomu.</p>
      <p class="tag script gold" id="tagText">#{{ preg_replace('/[^A-Za-z0-9]/', '', $u->nama_pria . $u->nama_wanita) }}{{ $u->tanggal_acara->format('Y') }}</p>
      <button class="btn-line" id="tagBtn" type="button">Salin Hashtag</button>
    </div>
  </section>

  <section class="photoframe alt reveal">
    <div class="container text-center" style="max-width:520px">
      <h2 class="title">Bingkai Foto</h2>
      <div class="orn"><i></i></div>
      <p class="lead-serif">Pasang fotomu di bingkai undangan kami, lalu bagikan dengan hashtag.</p>
      <canvas id="fpCanvas" width="1080" height="1350" aria-label="Pratinjau bingkai foto"></canvas>
      <div class="d-flex gap-3 justify-content-center flex-wrap mt-4">
        <button class="btn-line" id="fpPick" type="button">Pilih Foto</button>
        <input id="fpInput" type="file" accept="image/*" hidden>
        <button class="btn-gold shine" id="fpDl" type="button" disabled>Unduh</button>
      </div>
      <p class="parents mt-3" style="font-size:.85rem">Foto diproses di perangkatmu dan tidak diunggah ke mana pun.</p>
    </div>
  </section>

  <section class="gift-sec reveal">
    <div class="container" style="max-width:520px">
      <h2 class="title">Tanda Kasih</h2>
      <div class="orn"><i></i></div>
      <p class="lead-serif">Kehadiran dan doa Anda adalah hadiah terindah. Bila ingin berbagi tanda kasih, dengan senang hati kami terima.</p>
      @forelse($u->rekening as $r)
      <div class="frame card-bank mb-3">
        <p class="mb-1">{{ $r->nama_bank }}</p>
        <p class="acc" id="acc{{ $loop->iteration }}">{{ $r->nomor_rekening }}</p>
        <p>a.n. {{ $r->atas_nama }}</p>
        <button type="button" class="btn-line" data-copy-acc="acc{{ $loop->iteration }}">Salin Nomor Rekening</button>
      </div>
      @empty
      <div class="frame card-bank"><p class="mb-0">Doa restu Anda adalah hadiah terindah bagi kami.</p></div>
      @endforelse
      @if($bisaIsi)
                    <form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman class="nesa-amplop">
                        @csrf @include('partials.hp')
                        <label>Konfirmasi tanda kasih
                            <select name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select>
                        </label>
                        <label>Nominal (Rp)<input type="number" name="nominal" min="1000" step="1000" required></label>
                        <label>Pesan (opsional)<input name="pesan" maxlength="255"></label>
                        <button type="submit">Kirim konfirmasi</button>
                        <p data-pesan role="alert"></p>
                    </form>
                    @endif
    </div>
  </section>

  <section class="rsvp reveal">
    <div class="container" style="max-width:620px">
      <h2 class="title">Konfirmasi &amp; Ucapan</h2>
      <div class="orn"><i></i></div>
      <div class="wish-sky" id="wishSky" aria-label="Ucapan dari tamu"></div>
      <form id="rsvpForm" class="mt-4" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
        @csrf @include('partials.hp')
        <div class="mb-3"><label for="nama" class="form-label">Nama</label>
          <input type="text" class="form-control" id="nama" value="{{ $namaTamu }}" readonly></div>
        <div class="mb-3"><label for="hadir" class="form-label">Kehadiran</label>
          <select class="form-select" id="hadir" name="status_kehadiran" required>
            <option value="hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'hadir')>Hadir</option>
            <option value="tidak_hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'tidak_hadir')>Tidak hadir</option>
            <option value="ragu" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'ragu')>Masih ragu</option>
          </select></div>
        <div class="mb-3"><label for="jumlah" class="form-label">Jumlah orang</label>
          <select class="form-select" id="jumlah" name="jumlah_orang" required>
            @for($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) == $i)>{{ $i }} orang</option>@endfor
          </select></div>
        <div class="mb-4"><label for="pesan" class="form-label">Ucapan &amp; doa</label>
          <textarea class="form-control" id="pesan" name="isi_ucapan" rows="3" maxlength="350">{{ old('isi_ucapan') }}</textarea></div>
        <button class="btn-gold shine w-100" type="submit" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim Ucapan' : 'Contoh — tidak dikirim' }}</button>
        <p data-pesan role="alert" class="mt-3"></p>
      </form>
      <div id="wishes" class="mt-5"></div>
    </div>
  </section>  

  <footer class="text-center">
    <div class="monogram">{{ $inisialPria }}<span>&amp;</span>{{ $inisialWanita }}</div>
    <button class="btn-line mb-4" id="partyBtn" type="button">Rayakan ✦</button>
    <p class="lead-serif mb-2">Merupakan kebahagiaan dan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu. Terima kasih.</p>
    <p class="lead-serif mb-2">Kami yang berbahagia,
{{ $u->ortu_pria ?: 'Keluarga mempelai pria' }}
dan {{ $u->ortu_wanita ?: 'Keluarga mempelai wanita' }}</p>
    <p class="script gold" style="font-size:2.8rem">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</p>
  </footer>
</main>

<button id="musicBtn" aria-label="Putar atau jeda musik" hidden>♪</button>
<audio id="bgm" loop src="{{ $u->musik ? route('undangan.media', [$u, 'musik']) : asset('desain/emerald-royale/asli/audio/musik.mp3') }}"></audio>

<div class="modal fade" id="lightbox" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content bg-transparent border-0">
    <img id="lightImg" class="img-fluid" alt="">
  </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@php $nesaTema = [
    'pria' => $u->nama_pria, 'wanita' => $u->nama_wanita,
    'target' => $mulai->toIso8601String(), 'selesai' => $selesai->toIso8601String(),
    'venue' => $u->nama_tempat . ', ' . $u->alamat_tempat,
    'tanggalLabel' => strtoupper($u->tanggal_acara->translatedFormat('j F Y')),
    'tanggalSingkat' => $u->tanggal_acara->format('d.m.y'),
    'stamp' => strtoupper($u->nama_tempat) . ' ✦ ' . strtoupper($u->tanggal_acara->translatedFormat('j M Y')) . ' ✦ ',
    'wishes' => $u->ucapan->map(fn ($c) => ['nama' => $c->nama_pengirim, 'pesan' => $c->isi_ucapan, 'hadir' => $c->tanggal_kirim->diffForHumans()])->values(),
    'quiz' => [
        ['q' => 'Di mana pernikahan ' . $u->nama_pria . ' & ' . $u->nama_wanita . ' digelar?', 'o' => ['Bandung', $u->nama_tempat, 'Denpasar', 'Yogyakarta'], 'a' => 1, 'n' => 'Acara digelar di ' . $u->nama_tempat . '.'],
        ['q' => 'Tanggal berapa hari bahagia mereka?', 'o' => [$u->tanggal_acara->copy()->subDays(10)->translatedFormat('j F'), $u->tanggal_acara->translatedFormat('j F'), $u->tanggal_acara->copy()->addDays(11)->translatedFormat('j F'), $u->tanggal_acara->copy()->subDays(8)->translatedFormat('j F')], 'a' => 1, 'n' => 'Hari bahagianya ' . $u->tanggal_acara->translatedFormat('j F Y') . '.'],
        ['q' => 'Pukul berapa acara dimulai?', 'o' => [$mulai->copy()->subHours(2)->format('H.i') . ' WIB', $mulai->copy()->subHour()->format('H.i') . ' WIB', $mulai->format('H.i') . ' WIB', $mulai->copy()->addHours(2)->format('H.i') . ' WIB'], 'a' => 2, 'n' => 'Acara dimulai pukul ' . $mulai->format('H.i') . ' WIB.'],
        ['q' => 'Siapa yang lebih sering mengalah?', 'o' => [$u->nama_pria, $u->nama_wanita, 'Gantian', 'Rahasia dapur'], 'a' => 2, 'n' => 'Kata mereka, gantian itu kuncinya.'],
        ['q' => 'Apa nuansa warna tema undangan ini?', 'o' => ['Emerald & emas', 'Merah muda', 'Biru langit', 'Ungu senja'], 'a' => 0, 'n' => 'Emerald dan emas, elegan.'],
    ],
];
@endphp
<script>window.NESA_TEMA = {!! json_encode($nesaTema) !!};</script>
<script src="{{ asset('desain/emerald-royale/asli/script.js') }}?v=20261213"></script>
</body>
</html>