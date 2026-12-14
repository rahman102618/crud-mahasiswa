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
    $aset = fn ($f) => asset('desain/ivory-gold/asli/' . $f);
    $inisialP = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_pria, 0, 1));
    $inisialW = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_wanita, 0, 1));
    $jamAcara = substr($u->jam_mulai, 0, 5) . ($u->jam_selesai ? ' – ' . substr($u->jam_selesai, 0, 5) : ' – selesai') . ' WIB';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $u->pasangan() }}</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ $aset('style.css') }}?v=20261213-asli">
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="nesa-k" content="{{ $kunciSesi }}">
<link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
<script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
<script>window.NESA_TANGGAL = @json($mulai->toIso8601String());</script>
<style>
.bilah-contoh{position:fixed;inset:0 0 auto;z-index:100000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(20,32,24,.92);color:#fff;font-size:.84rem;backdrop-filter:blur(8px);font-family:system-ui,sans-serif;text-align:left}
.bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
.bilah-contoh .bc-nama{opacity:.75}
.bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#24432f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
.bilah-contoh del{color:#b1392f;font-weight:500}
.bilah-draft{background:#8a5a16}
@media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
.nesa-toast{position:fixed;left:50%;top:56px;z-index:100001;transform:translateX(-50%);background:#24432f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;font-family:system-ui,sans-serif;text-align:center}
.nesa-toast-galat{background:#9d2c22}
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
    <div class="nesa-toast {{ $errors->any() ? 'nesa-toast-galat' : '' }}" role="status">{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif

  <section id="opening" class="opening d-flex align-items-center justify-content-center text-center"@if($u->foto_sampul) style="background-image:linear-gradient(#261f18a6,#261f18bd),url('{{ route('undangan.media',[$u,'foto_sampul']) }}');background-size:cover;background-position:center"@endif>
    <div class="opening-card">
      <p class="eyebrow">THE WEDDING OF</p>
      <h1>{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</h1>
      <p>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
      <p class="mt-4 mb-1">Kepada Yth.</p>
      <h3 id="namaTamu">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</h3>
      <button class="btn btn-gold mt-3" onclick="bukaUndangan()">Buka Undangan</button>
    </div>
  </section>

  <main id="kontenUtama" class="d-none">
    <nav class="navbar navbar-expand-lg navbar-light sticky-top navbar-custom">
      <div class="container">
        <a class="navbar-brand" href="#beranda">{{ $inisialP }} &amp; {{ $inisialW }}</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNavigasi" aria-controls="menuNavigasi" aria-expanded="false" aria-label="Buka menu">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuNavigasi">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="#beranda">Beranda</a></li>
            <li class="nav-item"><a class="nav-link" href="#mempelai">Mempelai</a></li>
            <li class="nav-item"><a class="nav-link" href="#cerita">Cerita</a></li>
            <li class="nav-item"><a class="nav-link" href="#acara">Acara</a></li>
            <li class="nav-item"><a class="nav-link" href="#galeri">Galeri</a></li>
            <li class="nav-item"><a class="nav-link" href="#rsvp">RSVP</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <section id="beranda" class="hero d-flex align-items-center justify-content-center text-center"@if($u->foto_sampul) style="background-image:linear-gradient(#261f18a6,#261f18bd),url('{{ route('undangan.media',[$u,'foto_sampul']) }}');background-size:cover;background-position:center"@endif>
      <div class="hero-overlay"></div>
      <div class="hero-content container">
        <p class="eyebrow">WE ARE GETTING MARRIED</p>
        <h1>{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</h1>
        <p class="hero-text mx-auto">Dua hati, satu tujuan, dan perjalanan cinta yang akan dimulai selamanya.</p>
        <p class="ornament">✦ ❧ ✦</p>
        <p class="tanggal">{{ $u->tanggal_acara->translatedFormat('d . m . Y') }}</p>
        <a href="#mempelai" class="btn btn-outline-light mt-3">Lihat Undangan</a>
      </div>
    </section>

    <section class="section-padding quote text-center">
      <div class="container">
        <p class="eyebrow">A BEAUTIFUL BEGINNING</p>
        <h2>{{ $u->kutipan ?: '“Cinta adalah perjalanan untuk saling memahami, menerima, dan tumbuh bersama.”' }}</h2>
        <p class="muted">Dengan penuh rasa syukur, kami mengundang Anda untuk menjadi bagian dari hari bahagia kami.</p>
      </div>
    </section>

    <section id="mempelai" class="section-padding couple-section">
      <div class="container">
        <div class="text-center">
          <p class="eyebrow">THE BRIDE &amp; GROOM</p>
          <h2 class="section-title">Kedua Mempelai</h2>
        </div>
        <div class="row justify-content-center align-items-center">
            <div class="col-5 text-center">
                @if($u->foto_pria)<img class="couple-photo img-fluid" src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}">@else<div class="couple-photo img-fluid couple-initial">{{ $inisialP }}</div>@endif
                <h3>{{ $u->nama_pria }}</h3>
                @if($u->ortu_pria)<p>{{ $u->ortu_pria }}</p>@endif
            </div>
          <div class="col-2 text-center ampersand">&amp;</div>
          <div class="col-5 text-center">
              @if($u->foto_wanita)<img class="couple-photo img-fluid" src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}">@else<div class="couple-photo img-fluid couple-initial">{{ $inisialW }}</div>@endif
              <h3>{{ $u->nama_wanita }}</h3>
              @if($u->ortu_wanita)<p>{{ $u->ortu_wanita }}</p>@endif
          </div>
        </div>
        </div>
      </div>
    </section>

    <section class="section-padding countdown-section text-center">
      <div class="container">
        <p class="eyebrow">SAVE THE DATE</p><h2 class="section-title text-white">Menuju Hari Bahagia</h2>
        <div class="countdown-container d-flex flex-wrap justify-content-center gap-3 mt-4">
          <div class="countdown-box"><span id="hari">00</span><small>Hari</small></div>
          <div class="countdown-box"><span id="jam">00</span><small>Jam</small></div>
          <div class="countdown-box"><span id="menit">00</span><small>Menit</small></div>
          <div class="countdown-box"><span id="detik">00</span><small>Detik</small></div>
        </div>
        <p id="pesanCountdown" class="mt-3"></p>
      </div>
    </section>

    <section id="cerita" class="section-padding">
      <div class="container">
        <div class="text-center"><p class="eyebrow">OUR JOURNEY</p><h2 class="section-title">Cerita Cinta Kami</h2></div>
        <div class="story-list mx-auto mt-4">
          <article class="story-card"><span>2022</span><h3>Awal Pertemuan</h3><p>Kami bertemu dalam sebuah kesempatan sederhana. Percakapan singkat menjadi awal cerita yang indah.</p></article>
          <article class="story-card"><span>2024</span><h3>Memilih Bersama</h3><p>Kami belajar saling memahami, mendukung, dan tumbuh bersama dalam berbagai keadaan.</p></article>
          <article class="story-card"><span>{{ $u->tanggal_acara->format('Y') }}</span><h3>Menuju Selamanya</h3><p>Dengan doa dan restu keluarga, kami memutuskan memulai perjalanan baru sebagai pasangan suami istri.</p></article>
        </div>
      </div>
    </section>

    <section id="acara" class="section-padding event-section">
      <div class="container">
        <div class="text-center"><p class="eyebrow">JOIN OUR SPECIAL DAY</p><h2 class="section-title">Detail Acara</h2></div>
        <div class="row g-4 justify-content-center mt-3">
          <div class="col-12 col-md-5"><article class="event-card text-center h-100"><div class="ornament">✦</div><h3>{{ $u->judul_acara }}</h3><p>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p><p>Pukul {{ $jamAcara }}</p><hr><p>{{ $u->nama_tempat }}<br>{{ $u->alamat_tempat }}</p>@if($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http','https'], true))<a class="btn btn-outline-gold" target="_blank" rel="noopener" href="{{ $u->link_maps }}">Lihat Lokasi</a>@endif <a class="btn btn-outline-gold" target="_blank" rel="noopener" href="{{ $kalender }}">Simpan Tanggal</a></article></div>
          @foreach($u->acara as $a)
          <div class="col-12 col-md-5"><article class="event-card text-center h-100"><div class="ornament">❀</div><h3>{{ $a->nama_acara }}</h3><p>{{ $a->tanggal->translatedFormat('l, j F Y') }}</p><p>Pukul {{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? '–'.substr($a->jam_selesai,0,5) : ' – selesai' }} WIB</p><hr><p>{{ $a->lokasi }}<br>{{ $a->alamat }}</p>@if($a->link_maps)<a class="btn btn-outline-gold" target="_blank" rel="noopener" href="{{ $a->link_maps }}">Lihat Lokasi</a>@endif</article></div>
          @endforeach
        </div>
      </div>
    </section>

    <section id="galeri" class="section-padding">
      <div class="container">
        <div class="text-center">
          <p class="eyebrow">OUR HAPPY MOMENTS</p>
          <h2 class="section-title">Galeri Pernikahan</h2>
        </div>
      <div class="row g-3 mt-4">
        @forelse($u->galeri as $f)
        <div class="col-6 col-md-4">
          <img class="gallery-photo img-fluid" src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy">
        </div>
        @empty
        @foreach(['✦','❧','✦'] as $orn)
        <div class="col-6 col-md-4"><div class="gallery-placeholder" aria-hidden="true">{{ $orn }}</div></div>
        @endforeach
        @endforelse
      </div>
      </div>
    </section>

    <section id="rsvp" class="section-padding rsvp-section">
      <div class="container">
        <div class="text-center"><p class="eyebrow">KINDLY RESPOND</p><h2 class="section-title">Konfirmasi Kehadiran</h2><p class="muted">Kehadiran dan doa Anda merupakan kebahagiaan bagi kami.</p></div>
        <div class="form-wrapper mx-auto mt-4">
          <form id="formRSVP" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
            @csrf @include('partials.hp')
            <label for="nama" class="form-label">Nama Lengkap</label>
            <input id="nama" class="form-control mb-3" type="text" maxlength="80" value="{{ $tamu?->nama_tamu }}" readonly placeholder="Masukkan nama Anda">
            <label for="kehadiran" class="form-label">Konfirmasi Kehadiran</label>
            <select id="kehadiran" name="status_kehadiran" class="form-select mb-3" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select>
            <label for="jumlah" class="form-label">Jumlah Orang</label>
            <input id="jumlah" name="jumlah_orang" class="form-control mb-3" type="number" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required>
            <label for="ucapan" class="form-label">Ucapan dan Doa</label>
            <textarea id="ucapan" name="isi_ucapan" class="form-control mb-3" rows="4" maxlength="350" placeholder="Tuliskan ucapan dan doa...">{{ old('isi_ucapan') }}</textarea>
            <button class="btn btn-gold w-100" type="submit" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim Ucapan' : 'Contoh — tidak dikirim' }}</button>
            <p data-pesan role="alert"></p>
          </form>
          <p id="hasilForm" class="mt-3" aria-live="polite"></p>
        </div>
      </div>
    </section>

    <section class="section-padding">
      <div class="container">
        <div class="text-center"><p class="eyebrow">LOVE &amp; PRAYERS</p><h2 class="section-title">Ucapan dan Doa</h2></div>
        <div id="daftarUcapan" class="wishes-list mx-auto mt-4">
          @forelse($u->ucapan as $c)
          <article class="wish-card"><h3>{{ $c->nama_pengirim }}</h3><p class="text-secondary small">{{ $c->tanggal_kirim->diffForHumans() }}</p><p>{{ $c->isi_ucapan }}</p></article>
          @empty
          <p class="text-center">Belum ada ucapan. Jadilah yang pertama!</p>
          @endforelse
        </div>
      </div>
    </section>

@if($u->rekening->isNotEmpty())
    <section class="section-padding event-section">
      <div class="container">
        <div class="text-center"><p class="eyebrow">LOVE GIFT</p><h2 class="section-title">Amplop Digital</h2><p class="muted">Doa restu Anda merupakan karunia terindah bagi kami. Namun jika ingin memberikan tanda kasih, dapat melalui:</p></div>
        <div class="row g-4 justify-content-center mt-3">
          @foreach($u->rekening as $r)
          <div class="col-12 col-md-5"><article class="event-card text-center h-100"><div class="ornament">✦</div><h3>{{ $r->nama_bank }}</h3><p class="rek-nomor">{{ $r->nomor_rekening }}</p><p>a.n. {{ $r->atas_nama }}</p><button type="button" class="btn btn-outline-gold" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin No. Rekening</button></article></div>
          @endforeach
        </div>
        <div class="form-wrapper mx-auto mt-4">@if($bisaIsi)
<details style="margin-top:24px;text-align:left">
<summary style="cursor:pointer;text-align:center">Sudah kirim? Konfirmasi di sini</summary>
<form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman style="margin-top:16px">
@csrf @include('partials.hp')
<label class="form-label">Ke rekening</label>
<select name="id_rekening" class="form-control mb-3" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select>
<label class="form-label">Nominal (Rp)</label>
<input type="number" name="nominal" min="1000" step="1000" class="form-control mb-3" required>
<label class="form-label">Pesan (opsional)</label>
<input name="pesan" maxlength="255" class="form-control mb-3">
<button class="btn btn-gold w-100" type="submit">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
</details>
@endif</div>
      </div>
    </section>
    @endif

    <footer class="footer text-center py-5">
      <div class="container"><h2>{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</h2><p>Terima kasih atas doa dan restu yang diberikan kepada kami.</p><hr><small><a href="{{ route('beranda') }}" target="_blank" rel="noopener" style="color:inherit">Dibuat dengan NESATECH</a></small></div>
    </footer>
  </main>

  <button id="tombolMusik" class="music-button d-none" onclick="putarMusik()" aria-label="Putar atau hentikan musik">♫</button>
  <audio id="musikLatar" loop preload="auto">
      <source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('music/musik.mp3') }}" type="audio/mpeg">
  </audio>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ $aset('script.js') }}?v=20261213-asli"></script>
</body>
</html>