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
@php
    $galeriUrls = $u->galeri->map(fn ($f) => route('undangan.foto', [$u, $f]))->values()->all();
    if (empty($galeriUrls)) {
        $galeriUrls = collect(['img/crown.svg','img/forest.svg','img/ring.svg','img/mana.svg','img/divider.svg','img/wind.svg'])
            ->map(fn ($g) => asset('desain/emerald-forest/asli/' . $g))->all();
    }
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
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
</style><style>.mode-contoh:not(.mini) .mynav,.mode-pratinjau .mynav{top:50px} .mode-contoh:not(.mini) #cover,.mode-pratinjau #cover{padding-top:56px}</style><script>window.NESA_GALERI = @json($galeriUrls);</script>


<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Marcellus&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Nunito+Sans:wght@300;400;600&display=swap" rel="stylesheet">
<meta name="theme-color" content="#06241a">

<link rel="stylesheet" href="{{ asset('desain/emerald-forest/asli/style.css') }}">
</head>
<body class="locked mode-{{ $mode }} {{ $mini ? 'mini' : '' }}" data-bs-spy="scroll" data-bs-target="#mainNav" data-bs-offset="80">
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


<section id="cover" class="d-flex align-items-center justify-content-center text-center p-3">
  <div class="petals" aria-hidden="true"></div>
  <div class="circle" aria-hidden="true"><i></i><i></i><i></i></div>
  <div class="position-relative cover-in">
    <div class="crown-wrap"><img class="crown" src="{{ asset('desain/emerald-forest/asli/img/crown.svg') }}" alt=""></div>
    <p class="mb-0">Kepada <span id="guest" class="fw-semibold">{{ $namaTamu }}</span></p>
    <h1 class="display-1 my-2">{{ $u->nama_pria }} <small>&amp;</small> {{ $u->nama_wanita }}</h1>
    <p class="lead-it mx-auto">Perjalanan panjang kami sampai di satu titik: kalian.</p>
    <p class="small text-secondary mb-0">Akan melangsungkan pernikahan dalam</p>
    <div id="countdown" class="d-flex justify-content-center gap-2 my-3" aria-label="Hitung mundur"></div>
    <button id="openBtn" class="btn btn-ink btn-lg rounded-pill px-4"><i class="bi bi-envelope-heart me-2"></i>Buka undangan</button>
  </div>
</section>

<nav class="navbar navbar-expand-md sticky-top mynav">
  <div class="container">
    <a class="navbar-brand" href="#top"><img class="nav-crown" src="{{ asset('desain/emerald-forest/asli/img/crown.svg') }}" alt="">{{ $inisialP }} &amp; {{ $inisialW }}</a>
    <button class="navbar-toggler border-0" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="menu">
      <div class="offcanvas-header"><h5 class="offcanvas-title">Menu</h5><button class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button></div>
      <div class="offcanvas-body">
        <div id="mainNav" class="navbar-nav ms-auto">
          <a class="nav-link" href="#couple">Mempelai</a><a class="nav-link" href="#event">Acara</a>
          <a class="nav-link" href="#story">Perjalanan</a><a class="nav-link" href="#gallery">Galeri</a>
          <a class="nav-link" href="#rsvp">RSVP</a><a class="nav-link" href="#gift">Hadiah</a>
        </div>
      </div>
    </div>
  </div>
</nav>

<main id="top">
<section class="sec quote">
   <div class="container"><div class="row justify-content-center"><div class="col-md-8">
     <figure class="qbox text-center">
       <img class="qcrown" src="{{ asset('desain/emerald-forest/asli/img/crown.svg') }}" alt="">
       <blockquote class="qtext">{{ $u->kutipan ?: '“Bersamamu, aku tak pernah berhenti melangkah lebih jauh.”' }}</blockquote>
       <figcaption class="qsrc">{{ $u->kutipan ? $u->pasangan() : 'あなたと一緒なら、私は立ち止まることなく、どこまでも進んでいける。' }}</figcaption>
     </figure>
   </div></div></div>
 </section>

<section id="couple" class="sec alt">
  <div class="container">
    <div class="row justify-content-center text-center"><div class="col-md-8">
      <h2>Kisah Kami Baru Dimulai</h2>
      <p class="sub">Kami ingin kamu ada di halaman pertamanya.</p>
    </div></div>
    <div class="row g-4 align-items-center justify-content-center text-center">
      <div class="col-md-5">
        <figure class="portrait portrait-arch mx-auto">
          <span class="initial">{{ $inisialP }}</span>
          @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" loading="lazy">@endif
        </figure>
        <h3 class="mt-4">{{ $u->nama_pria }}</h3>
        @if($u->ortu_pria)<p class="mb-1">{{ $u->ortu_pria }}</p>@endif
      </div>
      <div class="col-md-1 amp">&amp;</div>
      <div class="col-md-5">
        <figure class="portrait portrait-leaf mx-auto">
          <span class="initial">{{ $inisialW }}</span>
          @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" loading="lazy">@endif
        </figure>
        <h3 class="mt-4">{{ $u->nama_wanita }}</h3>
        @if($u->ortu_wanita)<p class="mb-1">{{ $u->ortu_wanita }}</p>@endif
      </div>
    </div>
  </div>
</section>

<section id="event" class="sec">
  <div class="container">
    <div class="text-center"><h2>Halaman Hari Bahagia</h2><p class="sub">Catat kapan dan di mana, karena kami ingin kamu ada di halaman ini.</p></div>
    <div class="row g-4 justify-content-center">
      <div class="col-md-5"><div class="card h-100 text-center">
        <div class="card-header">{{ $u->judul_acara }}</div>
        <div class="card-body">
          <p><i class="bi bi-calendar3 gold"></i> {{ $tgl }}</p>
          <p><i class="bi bi-clock gold"></i> {{ $rentangJam }}</p>
        </div>
      </div></div>
      @foreach($u->acara as $a)
      <div class="col-md-5"><div class="card h-100 text-center">
        <div class="card-header">{{ $a->nama_acara }}</div>
        <div class="card-body">
          <p><i class="bi bi-calendar3 gold"></i> {{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
          <p><i class="bi bi-clock gold"></i> {{ str_replace(':', '.', substr($a->jam_mulai,0,5)) }}{{ $a->jam_selesai ? ' - ' . str_replace(':', '.', substr($a->jam_selesai,0,5)) : ' - selesai' }} WIB</p>
          <p><i class="bi bi-geo-alt-fill gold"></i> {{ $a->lokasi }}, {{ $a->alamat }}</p>
        </div>
      </div></div>
      @endforeach
    </div>
    <div class="row justify-content-center mt-4"><div class="col-md-10 text-center">
      <p><i class="bi bi-geo-alt-fill gold"></i> <strong>{{ $u->nama_tempat }}</strong>, {{ $u->alamat_tempat }}</p>
      <div class="ratio ratio-21x9 rounded-4 overflow-hidden mb-3">
        <!-- ganti src dengan embed Google Maps lokasimu -->
        <iframe src="{{ $mapsEmbed }}" loading="lazy" allowfullscreen title="Peta lokasi"></iframe>
      </div>
      <a class="btn btn-outline-ink rounded-pill m-1" target="_blank" rel="noopener" href="{{ $mapsUrl }}"><i class="bi bi-map"></i> Buka peta</a>
      <a class="btn btn-outline-ink rounded-pill m-1" id="calBtn" href="{{ $kalender }}" target="_blank" rel="noopener"><i class="bi bi-calendar-plus"></i> Simpan ke kalender</a>
    </div></div>
  </div>
</section>

<section id="story" class="sec alt">
  <div class="container">
    <div class="text-center"><h2>Lembar Perjalanan Kami</h2><p class="sub">Setiap grimoire dimulai dari satu halaman kosong. Inilah halaman-halaman kami.</p></div>
    <ul class="timeline">
      <li><div class="dot"></div><div class="panel"><time>2019</time><h3>Takdir Mempertemukan</h3><p>Dua orang asing bertemu tanpa rencana, seperti dua jalur sihir yang kebetulan bersilangan.</p></div></li>
      <li class="inv"><div class="dot"></div><div class="panel"><time>2022</time><h3>Melangkah Bersama</h3><p>Sejak itu, jalan terjauh pun terasa dekat karena ada yang menemani.</p></div></li>
      <li><div class="dot"></div><div class="panel"><time>2025</time><h3>Sebuah Janji</h3><p>Satu janji kecil yang kami ikat dengan sepenuh hati.</p></div></li>
      <li class="inv"><div class="dot"></div><div class="panel"><time>2026</time><h3>Halaman Baru</h3><p>Kini dua jalan bertemu di satu grimoire, dan kami ingin kamu menyaksikannya.</p></div></li>
    </ul>
  </div>
</section>

<section id="gallery" class="sec">
  <div class="container">
    <div class="text-center"><h2>Lembar Kenangan</h2><p class="sub">Setiap halaman grimoire menyimpan satu cerita. Ini potongan-potongan milik kami.</p></div>
    <div class="row row-cols-2 row-cols-md-3 g-3" id="galleryGrid">
      @foreach($galeriUrls as $i => $g)
      <div class="col"><button class="ph" data-bs-toggle="modal" data-bs-target="#galModal" data-i="{{ $i }}" aria-label="Foto {{ $i + 1 }}"></button></div>
      @endforeach
    </div>
  </div>
</section>
<div class="modal fade" id="galModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content bg-transparent border-0">
  <div id="galCarousel" class="carousel slide"><div class="carousel-inner" id="galInner"></div>
    <button class="carousel-control-prev" data-bs-target="#galCarousel" data-bs-slide="prev" aria-label="Sebelumnya"><span class="carousel-control-prev-icon"></span></button>
    <button class="carousel-control-next" data-bs-target="#galCarousel" data-bs-slide="next" aria-label="Berikutnya"><span class="carousel-control-next-icon"></span></button>
  </div>
</div></div></div>

@if($tamu)
<section id="rsvp" class="sec alt">
  <div class="container"><div class="row justify-content-center"><div class="col-md-7 col-lg-6">
    <div class="text-center"><h2>Konfirmasi kehadiran</h2><p class="sub">Isi form ini untuk konfirmasi kehadiran.</p></div>
    <form id="rsvpForm" class="row g-3 needs-validation" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
@csrf @include('partials.hp')
      <div class="col-12"><label class="form-label" for="nama">Nama</label><input class="form-control" id="nama" value="{{ $namaTamu }}" readonly></div>
      <div class="col-6"><label class="form-label" for="jumlah">Jumlah tamu</label><input class="form-control" type="number" id="jumlah" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required></div>
      <div class="col-6"><label class="form-label" for="status">Kehadiran</label><select class="form-select" id="status" name="status_kehadiran" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select></div>
      <div class="col-12"><label class="form-label" for="ucapan">Ucapan &amp; doa</label><textarea class="form-control" id="ucapan" name="isi_ucapan" rows="3" maxlength="350">{{ old('isi_ucapan') }}</textarea></div>
      <div class="col-12 d-grid"><button class="btn btn-ink rounded-pill" @disabled(!$bisaIsi)>Kirim konfirmasi</button></div>
      <p data-pesan role="alert" class="col-12"></p>
      @if($tamu->rsvp)<p class="col-12">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
    </form>
    <div id="rsvpMsg" class="alert alert-success mt-3 d-none" role="status"></div>
    <h3 class="mt-5 fs-4">Ucapan untuk kami</h3>
    <ul id="wishes" class="list-group list-group-flush bg-transparent">
      @forelse($u->ucapan as $c)
      <li class="list-group-item"><b>{{ $c->nama_pengirim }}</b> <small>· {{ $c->tanggal_kirim->diffForHumans() }}</small><br>{{ $c->isi_ucapan }}</li>
      @empty
      <li class="list-group-item">Jadilah yang pertama memberi ucapan.</li>
      @endforelse
    </ul>
  </div></div></div>
</section>

@endif

@if($u->rekening->isNotEmpty())
<section id="gift" class="sec">
  <div class="container">
    <div class="text-center"><h2>Tanda kasih</h2><p class="sub">Kehadiranmu sudah menjadi hadiah terindah. Bila ingin berbagi lebih:</p></div>
    <div class="row g-4 justify-content-center">
      @foreach($u->rekening as $r)
      <div class="col-md-5"><ul class="list-group text-center"><li class="list-group-item">
        <div class="fw-bold">{{ $r->nama_bank }}</div><span>{{ $r->nomor_rekening }}</span><br><small>a.n. {{ $r->atas_nama }}</small><br>
        <button type="button" class="btn btn-sm btn-outline-ink rounded-pill mt-2 copy" data-copy-text="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}"><i class="bi bi-clipboard"></i> Salin</button></li></ul></div>
      @endforeach
    </div>
    <div class="row justify-content-center"><div class="col-md-7 col-lg-6">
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
<button class="btn btn-ink rounded-pill w-100">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
@endif
    </div></div>
  </div>
</section>
@endif
</main>

<footer class="text-center">
  <div class="container">
    <img class="foot-crown mb-2" src="{{ asset('desain/emerald-forest/asli/img/crown.svg') }}" alt="">
    <p class="mb-1">Terima kasih sudah menjadi bagian dari halaman-halaman kami. Sampai jumpa di lembar berikutnya.</p>
    <p class="sig">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</p>
  </div>
</footer>

<button id="music" aria-label="Putar atau jeda musik" hidden><i class="bi bi-music-note-beamed"></i></button>
<audio id="song" loop preload="{{ $mini ? 'none' : 'auto' }}"><source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : asset('desain/emerald-forest/asli/audio/musik.mp3') }}" type="audio/mpeg"></audio>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
<script src="{{ asset('desain/emerald-forest/asli/script.js') }}"></script>
</body>
</html>
