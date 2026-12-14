@php
    $u = $undangan;
    $mini = request()->boolean('mini');
    $bisaIsi = $mode === 'publik' && $tamu && $tamu->exists;
    $mulai = \Illuminate\Support\Carbon::parse($u->tanggal_acara->format('Y-m-d') . ' ' . substr($u->jam_mulai, 0, 5), 'Asia/Jakarta');
    $selesai = $u->jam_selesai ? \Illuminate\Support\Carbon::parse($u->tanggal_acara->format('Y-m-d') . ' ' . substr($u->jam_selesai, 0, 5), 'Asia/Jakarta') : $mulai->copy()->addHours(3);
    $kalender = 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $u->judul_acara . ' ' . $u->pasangan(),
        'dates' => $mulai->format('Ymd\THis') . '/' . $selesai->format('Ymd\THis'), 'ctz' => 'Asia/Jakarta',
        'location' => trim($u->nama_tempat . ', ' . $u->alamat_tempat, ', '),
    ]);
    $inisialPria = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($u->nama_pria), 0, 1));
    $inisialWanita = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($u->nama_wanita), 0, 1));
    $fotoSampul = $u->foto_sampul ? route('undangan.media', [$u, 'foto_sampul']) : asset('desain/enchanted-garden/asli/assets/images/details.webp');
    $botanical = asset('desain/enchanted-garden/asli/assets/images/botanical.webp');
    $details = asset('desain/enchanted-garden/asli/assets/images/details.webp');
    $acaraJs = collect([[
        'title' => $u->judul_acara, 'label' => 'THE SACRED PROMISE',
        'start' => $mulai->toIso8601String(), 'end' => $selesai->toIso8601String(),
        'venue' => $u->nama_tempat, 'address' => $u->alamat_tempat, 'mapsUrl' => $u->link_maps,
    ]])->concat($u->acara->map(function ($a) {
        $m = \Illuminate\Support\Carbon::parse($a->tanggal->format('Y-m-d') . ' ' . substr($a->jam_mulai, 0, 5), 'Asia/Jakarta');
        $s = $a->jam_selesai ? \Illuminate\Support\Carbon::parse($a->tanggal->format('Y-m-d') . ' ' . substr($a->jam_selesai, 0, 5), 'Asia/Jakarta') : $m->copy()->addHours(3);
        return ['title' => $a->nama_acara, 'label' => 'THE RECEPTION', 'start' => $m->toIso8601String(),
            'end' => $s->toIso8601String(), 'venue' => $a->lokasi, 'address' => $a->alamat, 'mapsUrl' => $a->link_maps];
    }))->values();
    $galeriJs = $u->galeri->isNotEmpty()
        ? $u->galeri->map(fn ($f) => ['src' => route('undangan.foto', [$u, $f]),
            'alt' => $f->keterangan ?: 'Foto ' . $u->pasangan(), 'caption' => $f->keterangan ?: 'Where our forever blooms'])->values()
        : collect([
            ['src' => $details, 'alt' => 'Ilustrasi buket putih dan cincin pernikahan', 'caption' => 'Where our forever blooms', 'position' => 'center'],
            ['src' => $botanical, 'alt' => 'Rangkaian bunga taman', 'caption' => 'Every path, with you', 'position' => 'center'],
            ['src' => $details, 'alt' => 'Ilustrasi buket putih dan cincin pernikahan', 'caption' => 'A promise in the little things', 'position' => 'center 30%'],
            ['src' => $botanical, 'alt' => 'Rangkaian bunga taman', 'caption' => 'A gentle kind of love', 'position' => 'center 20%'],
            ['src' => $details, 'alt' => 'Ilustrasi buket putih dan cincin pernikahan', 'caption' => 'A place called home', 'position' => 'center 70%'],
        ]);
    $ceritaFoto = $u->galeri->isNotEmpty()
        ? $u->galeri->take(4)->map(fn ($f) => route('undangan.foto', [$u, $f]))->values()
        : collect([$botanical, $details, $botanical, $details]);
    $kelasBank = function ($nama) {
        $n = strtolower($nama);
        return str_contains($n, 'dana') ? 'dana' : (str_contains($n, 'jago') ? 'jago' : 'bri');
    };
    $konfigJs = [
        'timeZone' => 'Asia/Jakarta', 'timeZoneLabel' => 'WIB',
        'ceremony' => $acaraJs[0], 'events' => $acaraJs,
        'calendarUrl' => $kalender,
        'music' => ['src' => $u->musik ? route('undangan.media', [$u, 'musik']) : asset('desain/enchanted-garden/asli/assets/music/wedding-song.mp3'),
            'available' => !$mini, 'volume' => 0.5],
        'payments' => $u->rekening->map(fn ($r) => [
            'id' => 'rek-' . $r->id_rekening, 'name' => $r->nama_bank, 'type' => 'Transfer bank',
            'number' => $r->nomor_rekening, 'holder' => $r->atas_nama,
            'label' => 'Nomor rekening ' . $r->nama_bank, 'kelas' => $kelasBank($r->nama_bank),
            'visa' => str_contains(strtolower($r->nama_bank), 'jago'),
        ])->values(),
        'gallery' => $galeriJs,
        'story' => [
            ['label' => 'THE FIRST HELLO', 'title' => 'Ketika dua jalan bertemu.', 'text' => 'Ada pertemuan yang hadir sederhana, lalu tinggal sebagai cerita yang paling berharga.', 'photo' => $ceritaFoto[0] ?? $botanical],
            ['label' => 'GROWING TOGETHER', 'title' => 'Pelan-pelan, menjadi rumah.', 'text' => 'Dalam tawa dan percakapan kecil, kami belajar saling mendengar dan tumbuh bersama melewati setiap fase.', 'photo' => $ceritaFoto[1] ?? $details],
            ['label' => 'ONE BEAUTIFUL PROMISE', 'title' => 'Sebuah niat yang dijaga.', 'text' => 'Dengan restu kedua orang tua, kami mantap melangkah bersama, menyatukan niat dalam ikatan suci.', 'photo' => $ceritaFoto[2] ?? $botanical],
            ['label' => 'FOREVER STARTS HERE', 'title' => 'Dan kisah ini berlanjut.', 'text' => 'Semoga babak baru ini senantiasa dipenuhi keberkahan, sakinah, mawaddah, dan warahmah. Aamiin.', 'photo' => $ceritaFoto[3] ?? $details],
        ],
        'closing' => 'Kehadiranmu adalah bahagia yang melengkapi hari kami. Terima kasih untuk setiap doa dan cinta yang dititipkan.',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#183D35">
  <meta name="description" content="{{ $u->pasangan() }} — sebuah kisah yang tumbuh dalam cinta. Undangan pernikahan Enchanted Garden.">
  <meta name="referrer" content="no-referrer">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="nesa-k" content="{{ $kunciSesi }}">
  <title>{{ $u->pasangan() }} — Where Love Blooms</title>
  <link rel="icon" href="{{ asset('desain/enchanted-garden/asli/assets/icons/monogram.svg') }}" type="image/svg+xml">
  <link rel="stylesheet" href="{{ asset('desain/enchanted-garden/asli/bootstrap-5.3.8-dist/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('desain/enchanted-garden/asli/css/style.css') }}?v=20261213-asli1">
  <style>
    /* Tambahan NESATECH: bilah contoh/pratinjau, toast, placeholder inisial, konfirmasi amplop */
    .bilah-contoh{position:fixed;inset:0 0 auto;z-index:2100;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(16,45,39,.94);color:#fff;font-size:.84rem;font-family:"Inter",Arial,sans-serif;backdrop-filter:blur(8px)}
    .bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
    .bilah-contoh .bc-nama{opacity:.75}
    .bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#183d35;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
    .bilah-contoh del{color:#b1392f;font-weight:500}
    .bilah-draft{background:#8a5a16}
    @media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
    body.mode-contoh:not(.mini) .cover-inner,body.mode-pratinjau .cover-inner{padding-top:64px}
    .toast-nesa{position:fixed;left:50%;top:56px;z-index:2200;transform:translateX(-50%);background:#183d35;color:#f5f0e5;padding:12px 18px;border:1px solid #cbb48c;border-radius:12px;font-size:.92rem;box-shadow:0 12px 30px rgba(0,0,0,.25);max-width:92vw;text-align:center}
    .toast-nesa.toast-galat{background:#9d2c22}
    .foto-placeholder{width:100%;aspect-ratio:4/5;max-height:460px;display:grid;place-items:center;position:relative;overflow:hidden;background:linear-gradient(160deg,#f5f0e5,#e1d9c9)}
    .foto-placeholder img{position:absolute;inset:auto -30% -18% -30%;width:160%;max-width:none;opacity:.55;pointer-events:none}
    .foto-placeholder span{position:relative;font:120px/1 "Cormorant",Georgia,serif;color:#183d35}
    .konfirmasi-amplop{max-width:470px;margin:22px auto 0;text-align:left}
    .konfirmasi-amplop summary{cursor:pointer;text-align:center;font-size:13px;letter-spacing:.08em;color:var(--forest);padding:10px}
    .konfirmasi-amplop .invitation-form{margin-top:14px}
    .hp{position:absolute!important;left:-10000px;width:1px;height:1px;overflow:hidden}
    body.mode-contoh:not(.mini) .site-header,body.mode-pratinjau .site-header{top:45px}
    .event-card h3{font-size:clamp(29px,8.6vw,38px);overflow-wrap:break-word}
  </style>
  <script defer src="{{ asset('desain/enchanted-garden/asli/bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js') }}"></script>
  <script defer src="{{ asset('js/nesa.js') }}?v=20261207-9"></script>
  <script>window.NESATECH_TEMA_CONFIG = @json($konfigJs);</script>
  <script defer src="{{ asset('desain/enchanted-garden/asli/js/main.js') }}?v=20261213-asli1"></script>
</head>
<body class="locked mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">
  <noscript>
<div class="noscript-note">Aktifkan JavaScript untuk membuka undangan dan menikmati interaksinya.</div>
</noscript>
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

  <section id="cover" class="cover" aria-labelledby="coverTitle">
    <img class="cover-background" src="{{ $fotoSampul }}" alt="" aria-hidden="true">
    <div class="cover-door door-left">
</div>
<div class="cover-door door-right">
</div>
    <img class="cover-floral floral-left" src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt="" aria-hidden="true">
    <img class="cover-floral floral-right" src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt="" aria-hidden="true">
    <div class="cover-inner">
      <div class="cover-top">
<span class="fine-label">THE WEDDING CELEBRATION</span>
<span class="cover-edition">{{ $inisialPria }} &amp; {{ $inisialWanita }} · A GARDEN OF LOVE</span>
</div>
      <div class="cover-main">
        <div class="cover-portrait">
<div class="portrait-border">
</div>
<img src="{{ $fotoSampul }}" alt="Foto {{ $u->pasangan() }}" width="1024" height="1536" fetchpriority="high">
<span class="orbit-label">TOGETHER IS A BEAUTIFUL PLACE TO BE</span>
</div>
        <div class="cover-copy">
<span class="ornament" aria-hidden="true">✧</span>
<p class="eyebrow">WHERE LOVE BLOOMS</p>
<h1 id="coverTitle">
<span>{{ $u->nama_pria }}</span>
<em>&amp;</em>
<span>{{ $u->nama_wanita }}</span>
</h1>
<p class="cover-line">Sebuah kisah. Satu janji. Selamanya.</p>
<div class="cover-date" data-date="long">Tanggal akan diumumkan</div>
<div class="guest-block">
<p>Kepada Yth. Bapak/Ibu/Saudara/i</p>
<strong id="coverGuest">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong>
</div>
<button id="openInvitation" class="button button-gold cover-cta-button" type="button">
<span class="icon" data-icon="envelope" aria-hidden="true">
</span>Buka Undangan<span aria-hidden="true">↗</span>
</button>
</div>
      </div>
      <div class="cover-bottom">
<span>A NEW CHAPTER, WRITTEN TOGETHER.</span>
<span class="fine-label">{{ \Illuminate\Support\Str::upper($u->pasangan()) }}</span>
</div>
    </div>
  </section>
  <div id="petals" class="petal-layer" aria-hidden="true">
</div>
  <div id="invitationContent" inert aria-hidden="true">
    <a class="skip-link" href="#opening">Langsung ke isi undangan</a>
    <div id="readingProgress" class="reading-progress" aria-hidden="true">
</div>
    <header class="site-header d-flex align-items-center justify-content-between">
<a href="#opening" class="wordmark" aria-label="Kembali ke awal">{{ $inisialPria }}<span>&amp;</span>{{ $inisialWanita }}</a>
<nav class="desktop-nav" aria-label="Navigasi utama">
<a href="#couple">Mempelai</a>
<a href="#events">Hari Bahagia</a>
<a href="#gallery">Galeri</a>
<a href="#story">Cerita</a>
@if($u->rekening->isNotEmpty())<a href="#gift">Hadiah</a>@endif
</nav>
</header>
    <main>
      <section id="opening" class="hero-section section-anchor">
        <div class="garden-texture" aria-hidden="true">
</div>
<span class="giant-monogram" aria-hidden="true">{{ $inisialPria }}&amp;{{ $inisialWanita }}</span>
        <img class="hero-floral" src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt="" aria-hidden="true" data-drift="0.07">
        <div class="container">
<div class="row align-items-center hero-row">
<div class="col-lg-6 hero-copy">
<p class="eyebrow reveal">THE WEDDING OF {{ \Illuminate\Support\Str::upper($u->pasangan()) }}</p>
<h2 class="hero-title reveal">Di taman takdir,<br>kita <em>bertemu.</em>
</h2>
<p class="hero-intro reveal">Bersama doa yang mengiringi dan cinta yang terus bertumbuh, kami mengundangmu merayakan awal perjalanan kami.</p>
<div class="hero-details reveal">
<span class="hero-names">{{ $u->nama_pria }} <em>&amp;</em> {{ $u->nama_wanita }}</span>
<span class="detail-divider">
</span>
<time data-date="long">
</time>
</div>
</div>
<div class="col-lg-6 hero-visual">
<div class="arch-frame reveal">
<img src="{{ $fotoSampul }}" alt="Foto {{ $u->pasangan() }}" width="1024" height="1536" data-parallax="0.08">
<div class="photo-caption">Where our<br>
<em>forever blooms.</em>
</div>
<span class="photo-stamp">WITH LOVE<span>{{ $inisialPria }} <em>&amp;</em> {{ $inisialWanita }}</span>ALWAYS</span>
</div>
<span class="vertical-note">A CELEBRATION OF TWO SOULS</span>
</div>
</div>
</div>
        <div class="marquee" aria-hidden="true">
          <div class="marquee-track">
            <div class="marquee-group">
              <span>{{ \Illuminate\Support\Str::upper($u->pasangan()) }}</span> <i>✧</i>
              <span>A LOVE IN FULL BLOOM</span> <i>✧</i>
              <span>TOGETHER, ALWAYS</span> <i>✧</i>
              <span>WHERE FOREVER BEGINS</span> <i>✧</i>
            </div>
            <div class="marquee-group" aria-hidden="true">
              <span>{{ \Illuminate\Support\Str::upper($u->pasangan()) }}</span> <i>✧</i>
              <span>A LOVE IN FULL BLOOM</span> <i>✧</i>
              <span>TOGETHER, ALWAYS</span> <i>✧</i>
              <span>WHERE FOREVER BEGINS</span> <i>✧</i>
            </div>
          </div>
        </div>
      </section>
      <section class="blessing-section section-space">
<div class="container text-center">
<p class="eyebrow reveal">BISMILLAHIRRAHMANIRRAHIM</p>
<h2 class="blessing-title reveal">Dua hati, satu doa.<br>
<em>Cinta yang tumbuh selamanya.</em>
</h2>
<p class="blessing-copy reveal">Assalamu’alaikum warahmatullahi wabarakatuh.<br>@if($u->kutipan){{ $u->kutipan }}@else Dengan penuh rasa syukur dan memohon rahmat Allah SWT, kami bermaksud menyelenggarakan pernikahan kami.@endif</p>
<div class="flourish reveal" aria-hidden="true">
<span>
</span>❦<span>
</span>
</div>
</div>
</section>
      <section id="couple" class="couple-section section-anchor">
<div class="container">
<div class="section-title text-center reveal">
<span class="section-number">01 / THE HAPPY COUPLE</span>
<h2>Yang berbahagia.</h2>
</div>
<div class="row couple-grid">
<article class="col-md-6 couple-card reveal">
<div class="couple-photo">
@if($u->foto_wanita)<img src="{{ route('undangan.media', [$u, 'foto_wanita']) }}" alt="Foto {{ $u->nama_wanita }}" loading="lazy" width="1086" height="1448">@else<div class="foto-placeholder" aria-hidden="true"><img src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt=""><span>{{ $inisialWanita }}</span></div>@endif
<span class="portrait-label">THE BRIDE</span>
<span class="handwritten">a gentle kind of love</span>
</div>
<div class="couple-info">
<p class="eyebrow">MEMPELAI WANITA</p>
<h3>{{ $u->nama_wanita }}</h3>
<p>
@if($u->ortu_wanita)<span>{{ $u->ortu_wanita }}</span>@endif
</p>
</div>
</article>
<article class="col-md-6 couple-card groom-card reveal">
<div class="couple-photo">
@if($u->foto_pria)<img src="{{ route('undangan.media', [$u, 'foto_pria']) }}" alt="Foto {{ $u->nama_pria }}" loading="lazy" width="1086" height="1448">@else<div class="foto-placeholder" aria-hidden="true"><img src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt=""><span>{{ $inisialPria }}</span></div>@endif
<span class="portrait-label">THE GROOM</span>
<span class="handwritten">my favorite place is you</span>
</div>
<div class="couple-info">
<p class="eyebrow">MEMPELAI PRIA</p>
<h3>{{ $u->nama_pria }}</h3>
<p>
@if($u->ortu_pria)<span>{{ $u->ortu_pria }}</span>@endif
</p>
</div>
</article>
<span class="couple-ampersand" aria-hidden="true">&amp;</span>
</div>
</div>
<img class="couple-floral" src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt="" aria-hidden="true" loading="lazy" data-drift="0.04">
</section>
      <section id="countdown" class="countdown-section section-space">
<img class="countdown-background" src="{{ $fotoSampul }}" alt="" loading="lazy" aria-hidden="true" data-parallax="0.05">
<div class="container text-center">
<span class="ornament reveal" aria-hidden="true">✧</span>
<p class="eyebrow reveal">EVERY SECOND BRINGS US CLOSER</p>
<h2 class="reveal">Menanti hari <em>bahagia.</em>
</h2>
<div class="countdown reveal" role="timer" aria-label="Waktu menuju akad nikah">
<div>
<span id="days">—</span>
<small>HARI</small>
</div>
<b>:</b>
<div>
<span id="hours">—</span>
<small>JAM</small>
</div>
<b>:</b>
<div>
<span id="minutes">—</span>
<small>MENIT</small>
</div>
<b>:</b>
<div>
<span id="seconds">—</span>
<small>DETIK</small>
</div>
</div>
<p id="countdownMessage" class="reveal">
</p>
<button id="saveCalendar" class="button button-light-outline reveal" type="button" hidden>
<span class="icon" data-icon="calendar" aria-hidden="true">
</span>Simpan tanggal</button>
</div>
</section>
      <section id="events" class="event-section section-space section-anchor">
<div class="container">
<div class="section-title text-center reveal">
<span class="section-number">02 / SAVE THE MOMENT</span>
<h2>Satu hari.<br>
<em>Sejuta kenangan.</em>
</h2>
<p>Merupakan kebahagiaan bagi kami apabila kamu berkenan hadir<br>dan memberikan doa restu.</p>
</div>
<div class="row g-4" id="eventCards">
</div>
</div>
<div class="event-flourish" aria-hidden="true">❦</div>
</section>
      <section id="details" class="details-section section-space">
        <img class="details-floral details-floral-left" src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt="" aria-hidden="true" loading="lazy" data-drift="0.04">
        <img class="details-floral details-floral-right" src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt="" aria-hidden="true" loading="lazy" data-drift="-0.04">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8 col-md-11 reveal text-center">
              <div class="quran-card">
                <span class="ornament" aria-hidden="true">✧</span>
                <p class="eyebrow">AR-RUM : 21</p>
                <p class="quran-arabic" dir="rtl" lang="ar">
                  وَمِنْ آيَاتِهِ أَنْ خَلَقَ لَكُم مِّنْ أَنفُسِكُمْ أَزْوَاجًا لِّتَسْكُنُوا إِلَيْهَا<br class="quran-break">
                  وَجَعَلَ بَيْنَكُم مَّوَدَّةً وَرَحْمَةً ۚ إِنَّ فِي ذَٰلِكَ لَآيَاتٍ لِّقَوْمٍ يَتَفَكَّرُونَ
                </p>
                <p class="quran-translation">
                  "Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri, supaya kamu merasa tenteram kepadanya, dan dijadikan-Nya di antaramu rasa kasih dan sayang. Sesungguhnya pada yang demikian itu benar-benar terdapat tanda-tanda bagi kaum yang berpikir."
                </p>
                <span class="quran-surah">QS. Ar-Rum: 21</span>
              </div>
            </div>
          </div>
        </div>
      </section>
      <section id="gallery" class="gallery-section section-space section-anchor">
<div class="container">
<div class="gallery-title reveal">
<div>
<span class="section-number">03 / FRAGMENTS OF US</span>
<h2>Momen kecil,<br>
<em>cinta yang besar.</em>
</h2>
</div>
<p>Setiap bingkai menyimpan cerita.<br>Sentuh foto, lalu geser untuk menjelajah.</p>
</div>
<div id="galleryGrid" class="gallery-grid">
</div>
<div class="gallery-footer">
<span>OUR LITTLE GARDEN OF MEMORIES</span>
<span aria-hidden="true">{{ $inisialPria }} &amp; {{ $inisialWanita }} ✧</span>
</div>
</div>
</section>
      <section id="story" class="story-section section-space section-anchor">
<img class="story-floral" src="{{ asset('desain/enchanted-garden/asli/assets/images/botanical.webp') }}" alt="" aria-hidden="true" loading="lazy" data-drift="0.03">
<div class="container">
<div class="story-heading reveal">
<div>
<span class="section-number">04 / OUR LITTLE STORY</span>
<h2>Begini cinta<br>
<em>menemukan jalannya.</em>
</h2>
</div>
<div class="rail-buttons">
<button id="storyPrev" type="button" aria-label="Cerita sebelumnya">←</button>
<button id="storyNext" type="button" aria-label="Cerita berikutnya">→</button>
</div>
</div>
<div id="storyRail" class="story-rail" aria-label="Kartu cerita yang dapat digeser">
</div>
<div class="story-footer">
<span>GESER UNTUK MELANJUTKAN CERITA</span>
<span id="storyPosition">01 / 04</span>
</div>
</div>
</section>
      @if($u->rekening->isNotEmpty())
      <section id="gift" class="gift-section section-space section-anchor">
<div class="container">
<div class="row g-5 align-items-center">
<div class="col-lg-5 reveal">
<span class="section-number">05 / A LITTLE TOKEN OF LOVE</span>
<h2>Doamu,<br>hadiah <em>terindah.</em>
</h2>
<p>Kehadiran dan doa restumu telah melengkapi kebahagiaan kami. Untuk berbagi tanda kasih, pilih salah satu tujuan berikut.</p>
<span class="gift-small">Dengan penuh cinta,<br>
<em>{{ $u->pasangan() }}</em>
</span>
</div>
<div class="col-lg-7 reveal">
<div class="payment-tabs" role="tablist" aria-label="Pilihan tujuan hadiah">
@foreach($u->rekening as $r)
<button type="button" role="tab" id="tab-rek-{{ $r->id_rekening }}" aria-controls="paymentPanel" aria-selected="{{ $loop->first ? 'true' : 'false' }}" @if(!$loop->first) tabindex="-1" @endif data-payment="rek-{{ $r->id_rekening }}">{{ $r->nama_bank }}@if(str_contains(strtolower($r->nama_bank), 'jago')) <span>VISA</span>@endif</button>
@endforeach
</div>
<div id="paymentPanel" class="payment-panel" role="tabpanel" aria-labelledby="tab-rek-{{ $u->rekening->first()->id_rekening }}" tabindex="0">
<div id="paymentCard" class="payment-card {{ $kelasBank($u->rekening->first()->nama_bank) }}">
<div class="payment-brand">
<strong id="paymentBrand">{{ $u->rekening->first()->nama_bank }}</strong>
<span id="paymentType">TRANSFER BANK</span>
</div>
<span class="card-chip" aria-hidden="true">
</span>
<span id="paymentNumber" class="payment-number">{{ $u->rekening->first()->nomor_rekening }}</span>
<div class="payment-bottom">
<span id="paymentHolder">{{ $u->rekening->first()->atas_nama }}</span>
<span id="visaLogo" class="visa-logo" hidden>VISA</span>
</div>
</div>
<div class="payment-actions">
<p id="paymentHint">Pastikan nama penerima sesuai sebelum melakukan transfer.</p>
<button id="copyPayment" class="button button-dark" type="button">
<span class="icon" data-icon="copy" aria-hidden="true">
</span><span id="copyPaymentText">Salin nomor</span></button>
</div>
</div>
@if($bisaIsi)
<details class="konfirmasi-amplop">
<summary>Sudah kirim? Konfirmasi di sini</summary>
<form class="invitation-form" method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
@csrf @include('partials.hp')
<div class="field"><label for="amplopRekening">Ke rekening</label>
<select id="amplopRekening" name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
<div class="field"><label for="amplopNominal">Nominal (Rp)</label>
<input id="amplopNominal" name="nominal" type="number" min="1000" step="1000" required inputmode="numeric"></div>
<div class="field"><label for="amplopPesan">Pesan (opsional)</label>
<input id="amplopPesan" name="pesan" maxlength="255"></div>
<button class="button button-dark w-100" type="submit">Kirim konfirmasi <span aria-hidden="true">↗</span></button>
<p class="form-status" data-pesan role="status" aria-live="polite"></p>
</form>
</details>
@endif
</div>
</div>
</div>
</section>
@endif
      @if($tamu)
      <section id="rsvp" class="rsvp-section section-space section-anchor">
<div class="container">
<div class="row g-5">
<div class="col-lg-5 reveal">
<span class="section-number">06 / WE SAVED YOU A SEAT</span>
<h2>Kami menantikan<br>
<em>kehadiranmu.</em>
</h2>
<p>Hari bahagia ini akan terasa lebih hangat denganmu di dalamnya. Kabari kami melalui formulir berikut.</p>
<div class="rsvp-flower" aria-hidden="true">❦</div>
</div>
<div class="col-lg-6 offset-lg-1 reveal">
<form id="rsvpForm" class="invitation-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
@csrf @include('partials.hp')
<div class="field">
<label for="rsvpName">Nama lengkap</label>
<input id="rsvpName" autocomplete="name" required maxlength="80" placeholder="Tuliskan namamu" value="{{ $tamu->nama_tamu }}" readonly>
</div>
<div class="field">
<label for="rsvpAttendance">Konfirmasi kehadiran</label>
<select id="rsvpAttendance" name="status_kehadiran" required>
<option value="">Pilih konfirmasi</option>
<option value="hadir" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran) === 'hadir')>Dengan senang hati, saya hadir</option>
<option value="tidak_hadir" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran) === 'tidak_hadir')>Maaf, saya belum bisa hadir</option>
<option value="ragu" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran) === 'ragu')>Masih ragu-ragu</option>
</select>
</div>
<div id="guestCountField" class="field">
<label for="rsvpCount">Jumlah tamu termasuk kamu</label>
<input id="rsvpCount" name="jumlah_orang" type="number" min="1" max="5" step="1" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required inputmode="numeric">
<small>Maksimal 5 orang.</small>
</div>
<div class="field">
<label for="rsvpUcapan">Ucapan &amp; doa (opsional)</label>
<textarea id="rsvpUcapan" name="isi_ucapan" maxlength="350" rows="3" placeholder="Tulis ucapan…">{{ old('isi_ucapan') }}</textarea>
</div>
<button class="button button-gold w-100" type="submit" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Simpan konfirmasi' : 'Contoh — tidak dikirim' }} <span aria-hidden="true">↗</span>
</button>
<p id="rsvpStatus" class="form-status" role="status" aria-live="polite" data-pesan>
</p>
</form>
</div>
</div>
</div>
</section>
@endif
      <section id="wishes" class="wishes-section section-space section-anchor">
<div class="container">
<div class="section-title text-center reveal">
<span class="section-number">07 / BLESSINGS TO KEEP</span>
<h2>Setangkai doa,<br>
<em>sejuta cinta.</em>
</h2>
<p>Titipkan kalimat hangat untuk perjalanan kami.</p>
</div>
<div class="row g-5">
@if($tamu)
<div class="col-lg-5 reveal">
<form id="wishForm" class="invitation-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
@csrf @include('partials.hp')
<input type="hidden" name="status_kehadiran" value="{{ $tamu->rsvp?->status_kehadiran ?? 'ragu' }}">
<input type="hidden" name="jumlah_orang" value="{{ max(1, $tamu->rsvp?->jumlah_orang ?? 1) }}">
<div class="field">
<label for="wishName">Nama pengirim</label>
<input id="wishName" autocomplete="name" maxlength="80" required placeholder="Namamu" value="{{ $tamu->nama_tamu }}" readonly>
</div>
<div class="field">
<label for="wishText">Ucapan & doa</label>
<textarea id="wishText" name="isi_ucapan" minlength="5" maxlength="350" required rows="4" placeholder="Semoga kisah ini selalu dipenuhi cinta…">
</textarea>
<div class="message-tools">
<span id="wishCounter">0 / 350</span>
</div>
</div>
<button class="button button-dark w-100" type="submit" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Simpan ucapan' : 'Contoh — tidak dikirim' }} <span aria-hidden="true">↗</span>
</button>
<p id="wishStatus" class="form-status" role="status" aria-live="polite" data-pesan>
</p>
</form>
</div>
@endif
<div class="col-lg-6 {{ $tamu ? 'offset-lg-1' : 'offset-lg-3' }} reveal">
<div class="guestbook-heading">
<span>WITH LOVE, FROM YOU</span>
<span id="wishCount">{{ $u->ucapan->count() }} ucapan</span>
</div>
<div id="wishList" class="wish-list" aria-live="polite">
@forelse($u->ucapan as $c)
<article class="wish-card"><h3>{{ $c->nama_pengirim }}</h3><time datetime="{{ $c->tanggal_kirim->toIso8601String() }}">{{ $c->tanggal_kirim->translatedFormat('j F Y, H.i') }}</time><p>{{ $c->isi_ucapan }}</p></article>
@empty
<div class="empty-wishes"><span>♡</span><p>Jadilah yang pertama menitipkan doa. Ucapanmu akan muncul di sini.</p></div>
@endforelse
</div>
</div>
</div>
</div>
</section>
      <section id="closing" class="closing-section">
<img class="closing-photo" src="{{ $fotoSampul }}" alt="" loading="lazy" data-parallax="0.05">
<div class="closing-copy container text-center reveal">
<p class="eyebrow">UNTIL WE MEET ON OUR BEAUTIFUL DAY</p>
<h2>Terima <em>kasih.</em>
</h2>
<p data-bind="closing">
</p>
<span class="closing-names">{{ $u->nama_pria }} <em>&amp;</em> {{ $u->nama_wanita }}</span>
<div class="closing-monogram">{{ $inisialPria }}<span>&amp;</span>{{ $inisialWanita }}</div>
<span class="fine-label">A LOVE THAT KEEPS ON BLOOMING</span>
</div>
</section>
    </main>
    <footer class="site-footer">
<span>{{ \Illuminate\Support\Str::upper($u->pasangan()) }}</span>
<span>ENCHANTED GARDEN COLLECTION</span>
<a href="#opening">Kembali ke atas ↑</a>
</footer>
    <nav class="bottom-nav" aria-label="Navigasi undangan di HP">
<a href="#opening" class="is-active">
<span class="icon" data-icon="home">
</span>
<span>Awal</span>
</a>
<a href="#couple">
<span class="icon" data-icon="heart">
</span>
<span>Mempelai</span>
</a>
<a href="#events">
<span class="icon" data-icon="calendar">
</span>
<span>Acara</span>
</a>
<a href="#gallery">
<span class="icon" data-icon="image">
</span>
<span>Galeri</span>
</a>
@if($u->rekening->isNotEmpty())<a href="#gift">
<span class="icon" data-icon="gift">
</span>
<span>Hadiah</span>
</a>@endif
@if($tamu)<a href="#rsvp">
<span class="icon" data-icon="envelope">
</span>
<span>RSVP</span>
</a>@endif
</nav>
  </div>
  <audio id="weddingMusic" preload="none" loop>
</audio>
  <button id="musicControl" class="music-control" type="button" aria-label="Putar musik latar" aria-pressed="false" hidden>
    <span class="vinyl">
      <span class="vinyl-label">{{ $inisialPria }}&amp;{{ $inisialWanita }}</span>
    </span>
    <span id="musicIndicator" class="music-indicator" aria-hidden="true">▶</span>
  </button>
  <div id="musicNotice" class="music-notice" hidden role="status">
<button id="dismissMusicNotice" class="notice-close" type="button" aria-label="Tutup informasi musik">×</button>
<strong>Musik undangan</strong>
<p id="musicMessage">
</p>

</div>
  <div id="toastMessage" class="app-toast" role="status" aria-live="polite" hidden>
</div>
  <div id="galleryModal" class="modal fade gallery-modal" tabindex="-1" aria-labelledby="galleryCaption" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered modal-xl">
<div class="modal-content">
<button type="button" class="gallery-close" data-bs-dismiss="modal" aria-label="Tutup foto">×</button>
<img id="lightboxImage" src="{{ asset('desain/enchanted-garden/asli/assets/icons/monogram.svg') }}" alt="">
<div class="lightbox-bar">
<button id="previousPhoto" type="button" aria-label="Foto sebelumnya">←</button>
<p id="galleryCaption">
</p>
<button id="nextPhoto" type="button" aria-label="Foto berikutnya">→</button>
</div>
</div>
</div>
</div>
</body>
</html>
