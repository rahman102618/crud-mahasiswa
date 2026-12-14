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
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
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
</style><style>.mode-contoh:not(.mini) #landing .isi,.mode-pratinjau #landing .isi{margin-top:4rem} .inisial-foto{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:4rem;color:#a8875a;z-index:2}</style>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
      href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=Lato:wght@300;400&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('desain/wayang-emas/asli/undangan.css') }}">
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

    <!-- LANDING -->
    <div id="landing">
      <div class="foto">
        <img src="{{ $u->foto_sampul ? route('undangan.media',[$u,'foto_sampul']) : asset('desain/wayang-emas/asli/Assets/background.jpg') }}" alt="" />
      </div>
      <div class="overlay"></div>
      <div class="isi">
        <p class="text-uppercase mb-2" style="letter-spacing: 0.3em">
          The Wedding Of
        </p>
        <h1 class="display-3 mb-3">
          {{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}
        </h1>
        <p class="mb-1">Kepada Yth. Bapak/Ibu/Saudara/i</p>
        <h3 id="namaTamu" class="mb-4">{{ $namaTamu }}</h3>
        <button class="btn btn-gold" onclick="bukaUndangan()">
          Buka Undangan
        </button>
      </div>
    </div>

    <!-- NAVBAR -->
    <nav
      class="navbar navbar-expand-md fixed-top navbar-undangan"
      data-bs-theme="dark"
    >
      <div class="container">
        <a class="navbar-brand serif" href="#beranda">{{ $inisialP }} &amp; {{ $inisialW }}</a>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#menu"
          aria-controls="menu"
          aria-expanded="false"
          aria-label="Buka menu"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <a class="nav-link" href="#beranda">Beranda</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#mempelai">Mempelai</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#acara">Acara</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#galeri">Galeri</a></li>
            <li class="nav-item"><a class="nav-link" href="#rsvp">RSVP</a>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- HERO -->
    <section id="beranda" class="text-center hero" style="padding-top: 5rem">
      <div class="container" style="max-width: 860px">
        <p class="text-uppercase gold" style="letter-spacing: 0.3em">
          Pernikahan Kami
        </p>
        <div class="hero-bingkai mb-4">
          <img src="{{ asset('desain/wayang-emas/asli/Assets/wayang.png') }}" class="gunungan" alt="" />
          <div class="foto ratio-cover rounded-4">
            <img src="{{ $u->foto_sampul ? route('undangan.media',[$u,'foto_sampul']) : asset('desain/wayang-emas/asli/Assets/background.jpg') }}" alt="" />
          </div>
          <img src="{{ asset('desain/wayang-emas/asli/Assets/wayang.png') }}" class="gunungan" alt="" />
        </div>
        <h1 class="display-4">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
        <p class="fs-5">{{ $tgl }}</p>
        <div
          id="countdown"
          class="d-flex justify-content-center gap-3 mt-3 serif fs-4"
        ></div>
      </div>
    </section>

    <!-- AYAT / SAMBUTAN -->
    <section class="bg-white text-center">
      <div class="container" style="max-width: 620px">
        <p class="fst-italic">{{ $u->kutipan ?: 'Witing tresna jalaran saka kulina. Witing mulya jalaran wani rekasa. Cinta tumbuh karena kebersamaan, kebahagiaan dibangun atas komitmen dan kesetiaan.' }}</p>
        <p class="mb-0">
          Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami bermaksud
          mengundang Bapak/Ibu/Saudara/i untuk hadir di hari bahagia kami.
        </p>
      </div>
    </section>

    <!-- MEMPELAI -->
    <section id="mempelai" class="text-center">
      <div class="container">
        <h2 class="display-6 mb-5">Mempelai</h2>
        <div class="row g-5 justify-content-center">
          <div class="col-md-5">
            <div class="foto bulat mb-3">
              @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" />@else<span class="inisial-foto">{{ $inisialP }}</span>@endif
            </div>
            <h3>{{ $u->nama_pria }}</h3>
            @if($u->ortu_pria)<p class="mb-0">{{ $u->ortu_pria }}</p>@endif
          </div>
          <div class="col-md-5">
            <div class="foto bulat mb-3">
              @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" />@else<span class="inisial-foto">{{ $inisialW }}</span>@endif
            </div>
            <h3>{{ $u->nama_wanita }}</h3>
            @if($u->ortu_wanita)<p class="mb-0">{{ $u->ortu_wanita }}</p>@endif
          </div>
        </div>
      </div>
    </section>

    <!-- ACARA -->
    <section id="acara" class="bg-white text-center">
      <div class="container">
        <h2 class="display-6 mb-5">Acara</h2>
        <div class="row g-4 justify-content-center">
          <div class="col-md-5"><div class="kartu h-100">
              <h3 class="gold">{{ $u->judul_acara }}</h3>
              <p class="mb-1">{{ $tgl }}</p>
              <p class="mb-1">Pukul {{ $rentangJam }}</p>
              <p class="mb-0"><strong>{{ $u->nama_tempat }}</strong><br>{{ $u->alamat_tempat }}</p>
          </div></div>
          @foreach($u->acara as $a)
          <div class="col-md-5"><div class="kartu h-100">
              <h3 class="gold">{{ $a->nama_acara }}</h3>
              <p class="mb-1">{{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
              <p class="mb-1">Pukul {{ str_replace(':', '.', substr($a->jam_mulai,0,5)) }}{{ $a->jam_selesai ? ' – ' . str_replace(':', '.', substr($a->jam_selesai,0,5)) : ' – selesai' }} WIB</p>
              <p class="mb-0"><strong>{{ $a->lokasi }}</strong><br>{{ $a->alamat }}</p>
              @if($a->link_maps)<a class="btn btn-gold mt-3" href="{{ $a->link_maps }}" target="_blank" rel="noopener">Lihat Lokasi</a>@endif
          </div></div>
          @endforeach
        </div>
        <a class="btn btn-gold mt-4"
          href="{{ $mapsUrl }}"
          target="_blank"
          rel="noopener"
          >Lihat Lokasi</a>
        <a class="btn btn-gold mt-4" href="{{ $kalender }}" target="_blank" rel="noopener">Simpan Tanggal</a>
      </div>
    </section>

    <!-- GALERI -->
    <section id="galeri" class="text-center galeri">
      <div class="container">
        <h2 class="display-6 mb-4">Galeri</h2>
        <div class="row g-2">
          @forelse($u->galeri as $f)
          <div class="col-6 col-md-4"><div class="foto ratio-cover"><img src="{{ route('undangan.foto', [$u, $f]) }}" alt="" loading="lazy" /></div></div>
          @empty
          @foreach(['Assets/background.jpg','Assets/wayang.png','Assets/background.jpg','Assets/wayang.png','Assets/background.jpg','Assets/wayang.png'] as $g)
          <div class="col-6 col-md-4"><div class="foto ratio-cover"><img src="{{ asset('desain/wayang-emas/asli/' . $g) }}" alt="" loading="lazy" @if(str_contains($g,'wayang')) style="object-fit:contain;padding:14%" @endif /></div></div>
          @endforeach
          @endforelse
        </div>
      </div>
    </section>

    @if($tamu)
    <section id="rsvp" class="bg-white text-center">
      <div class="container" style="max-width: 620px">
        <h2 class="display-6 mb-4">Konfirmasi Kehadiran</h2>
        <form class="kartu text-start" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
@csrf @include('partials.hp')
          <div class="mb-3"><label class="form-label" for="namaTamuForm">Nama</label>
            <input class="form-control" id="namaTamuForm" value="{{ $namaTamu }}" readonly></div>
          <div class="mb-3"><label class="form-label" for="jumlahOrang">Jumlah orang</label>
            <input class="form-control" type="number" id="jumlahOrang" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required></div>
          <div class="mb-3"><label class="form-label" for="statusKehadiran">Kehadiran</label>
            <select class="form-select" id="statusKehadiran" name="status_kehadiran" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select></div>
          <div class="mb-3"><label class="form-label" for="isiUcapan">Ucapan &amp; doa (opsional)</label>
            <textarea class="form-control" id="isiUcapan" name="isi_ucapan" rows="3" maxlength="350" placeholder="Tulis ucapan…">{{ old('isi_ucapan') }}</textarea></div>
          <div class="text-center"><button class="btn btn-gold" @disabled(!$bisaIsi)>Kirim Konfirmasi</button></div>
          <p data-pesan role="alert" class="text-center mt-2"></p>
          @if($tamu->rsvp)<p class="text-muted text-center mb-0">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
        </form>
      </div>
    </section>
    @endif

    @if($u->rekening->isNotEmpty())
    <section id="hadiah" class="text-center">
      <div class="container" style="max-width: 720px">
        <h2 class="display-6 mb-4">Amplop Digital</h2>
        <p>Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
        <div class="row g-4 justify-content-center">
          @foreach($u->rekening as $r)
          <div class="col-md-6"><div class="kartu h-100">
            <h3 class="gold">{{ $r->nama_bank }}</h3>
            <p class="fs-5 mb-1">{{ $r->nomor_rekening }}</p>
            <p class="mb-3">a.n. {{ $r->atas_nama }}</p>
            <button type="button" class="btn btn-gold" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin</button>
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
<button class="btn btn-gold w-100">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
@endif
      </div>
    </section>
    @endif

    <section id="ucapan" class="bg-white text-center">
      <div class="container" style="max-width: 620px">
        <h2 class="display-6 mb-4">Ucapan &amp; Doa</h2>
        @forelse($u->ucapan as $c)
        <div class="kartu mb-3 text-start"><strong>{{ $c->nama_pengirim }}</strong>
          <small class="text-muted">· {{ $c->tanggal_kirim->diffForHumans() }}</small>
          <p class="mb-0">{{ $c->isi_ucapan }}</p></div>
        @empty
        <p>Jadilah yang pertama memberi ucapan.</p>
        @endforelse
      </div>
    </section>

    <!-- MUSIK -->
    <audio id="musik" src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : asset('desain/wayang-emas/asli/Assets/sinarengan.mp3') }}" loop preload="{{ $mini ? 'none' : 'auto' }}"></audio>

    <footer class="text-center py-4">
      <p class="serif fs-4 mb-0">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</p>
      <small class="text-muted">Terima kasih atas doa dan kehadiran Anda</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('desain/wayang-emas/asli/undangan.js') }}"></script>
  </body>
</html>
