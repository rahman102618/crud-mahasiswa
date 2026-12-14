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
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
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
</style><style>.home .couple img{aspect-ratio:1;object-fit:cover} .mode-contoh:not(.mini) .mynavbar,.mode-pratinjau .mynavbar{top:50px} .mode-contoh:not(.mini) .hero,.mode-pratinjau .hero{padding-top:64px!important}</style>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
    <!-- Goole Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Sacramento&family=Work+Sans:wght@100;300;400;600;700&display=swap" rel="stylesheet" />
    <!-- Countdown -->
    <link rel="stylesheet" href="{{ asset('desain/winter-floral/asli/style/simplyCountdown.theme.default.css') }}">
    <!-- Styling -->
    <link rel="stylesheet" href="{{ asset('desain/winter-floral/asli/style/style.css') }}">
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

    <section id="hero" class="hero w-100 h-100 p-3 margin-auto text-center d-flex justify-content-center align-items-center text-white">
      <main>
        <h4>Kepada Yth. Bpk/Ibu/Saudara/i,</h4>
        <p>{{ $namaTamu }}</p>
        <h1>{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
        <p>Akan melangsungkan resepsi pernikahan dalam :</p>
        <div id="count" class="simply-countdown"></div>
        <a href="#home" class="btn btn-lg mt-4" onclick="return enableScroll()">Lihat Undangan</a>
      </main>
    </section>

    <nav class="navbar navbar-expand-md bg-transparent sticky-top mynavbar">
      <div class="container">
        <a class="navbar-brand" href="#">{{ $inisialP }} &amp; {{ $inisialW }}</a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
      </div>
      <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
        <div class="offcanvas-header">
          <h5 class="offcanvas-title" id="offcanvasNavbarLabel">{{ $u->pasangan() }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
          <div class="navbar-nav ms-auto">
            <a class="nav-link" href="#home">Home</a>
            <a class="nav-link" href="#info">Info</a>
            <a class="nav-link" href="#story">Story</a>
            <a class="nav-link" href="#gallery">Gallery</a>
            <a class="nav-link" href="#rspv">RSPV</a>
            <a class="nav-link" href="#gifts">Gifts</a>
          </div>
        </div>
      </div>
    </nav>

    <section id="home" class="home">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 text-center">
            <h2>Acara Pernikahan</h2>
            <h3>Diselenggarakan pada {{ $tgl }}</h3>
            <p>Oleh karena itu, dengan segala hormat, kami bermaksud untuk mengundang Bapak/Ibu/Saudara/i, untuk hadir pada acara pernikahan kami</p>
          </div>
        </div>
      </div>
      <div class="row couple">
        <div class="col-lg-6">
          <div class="row">
            <div class="col-8 text-end">
              <h3>{{ $u->nama_pria }}</h3>
              <p>"Fix sih, keputusan terbaik di hidup aku tuh hard launch kamu di pelaminan, biar se-dunia tahu kalo aku dapet jackpot."</p>
              <p>
                {{ $u->ortu_pria }}
              </p>
            </div>
            <div class="col-4">
              @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" class="img-responsive rounded-circle" />@else<img src="{{ asset('desain/winter-floral/asli/img/floral.jpg') }}" alt="" class="img-responsive rounded-circle" />@endif
            </div>
          </div>
        </div>
        <span class="heart"><i class="bi bi-heart-fill"></i></span>
        <div class="col-lg-6">
          <div class="row">
            <div class="col-4">
              @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" class="img-responsive rounded-circle" />@else<img src="{{ asset('desain/winter-floral/asli/img/winter-flowers.jpg') }}" alt="" class="img-responsive rounded-circle" />@endif
            </div>
            <div class="col-8 text-start">
              <h3>{{ $u->nama_wanita }}</h3>
              <p>"Siap-siap aja ya, jackpot-nya ini kalo malem suka mendadak kumat pengen makan seblak jam 12 malam."</p>
              <p>
                {{ $u->ortu_wanita }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="info" class="info">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-10 text-center">
            <h2>Informasi Acara</h2>
            <p class="alamat"><strong>{{ $u->nama_tempat }}</strong><br>Alamat: {{ $u->alamat_tempat }}</p>
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn btn-light btn-sm my-4">Klik untuk membuka peta</a>
            <a href="{{ $kalender }}" target="_blank" rel="noopener" class="btn btn-light btn-sm my-4">Simpan tanggal</a>
            <p class="description">Diharapkan untuk tidak salah alamat dan tanggal. Manakala tiba di tujuan namun tidak ada tanda-tanda sedang di langsungkan pernikahan, boleh jadi anda salah jadwal atau salah tempat.</p>
          </div>
        </div>
      </div>
      <div class="row justify-content-center mt-4">
        <div class="col-md-5 col-10"><div class="card text-center text-bg-light mb-5">
            <div class="card-header">{{ $u->judul_acara }}</div>
            <div class="card-body"><div class="row justify-content-center">
                <div class="col-md-6"><i class="bi bi-clock d-block"></i><span>{{ $rentangJam }}</span></div>
                <div class="col-md-6"><i class="bi bi-calendar-event d-block"></i><span>{{ $tgl }}</span></div>
            </div></div>
            <div class="card-footer">{{ $u->nama_tempat }} · {{ $u->alamat_tempat }}</div>
        </div></div>
        @foreach($u->acara as $a)
        <div class="col-md-5 col-10"><div class="card text-center text-bg-light mb-5">
            <div class="card-header">{{ $a->nama_acara }}</div>
            <div class="card-body"><div class="row justify-content-center">
                <div class="col-md-6"><i class="bi bi-clock d-block"></i><span>{{ str_replace(':', '.', substr($a->jam_mulai,0,5)) }}{{ $a->jam_selesai ? ' - ' . str_replace(':', '.', substr($a->jam_selesai,0,5)) : ' - Selesai' }} WIB</span></div>
                <div class="col-md-6"><i class="bi bi-calendar-event d-block"></i><span>{{ $a->tanggal->translatedFormat('l, j F Y') }}</span></div>
            </div></div>
            <div class="card-footer">{{ $a->lokasi }} · {{ $a->alamat }}</div>
        </div></div>
        @endforeach
      </div>
    </section>

    <section id="story" class="story">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-10 text-center">
            <span>Bagaimana perjalanan cinta kami?</span>
            <h2>Our Story</h2>
            <p>{{ $u->kutipan ?: 'Bertemu adalah suatu kebetulan, akan tetapi perasaan cinta dan sayang tidaklah kebetulan. Dengan begitu perasaan cinta dan sayang kami bertumbuh dengan perlahan-lahan.' }}</p>
          </div>
        </div>
        <div class="row">
          <div class="col">
            <ul class="timeline">
              <li>
                <div class="timeline-image" style="background-image: url({{ asset('desain/winter-floral/asli/img/floral.jpg') }})"></div>
                <div class="timeline-panel">
                  <div class="timeline-heading">
                    <h3>Pertama Bertemu</h3>
                    <span>1 September 2014</span>
                  </div>
                  <div class="timeline-body">
                    <p>Kita bertemu dan saling kenal saat kita di jenjang SMA</p>
                  </div>
                </div>
              </li>
              <li class="timeline-inverted">
                <div class="timeline-image" style="background-image: url({{ asset('desain/winter-floral/asli/img/winter-flowers.jpg') }})"></div>
                <div class="timeline-panel">
                  <div class="timeline-heading">
                    <h3>Mulai Pacaran</h3>
                    <span>1 Oktober 2022</span>
                  </div>
                  <div class="timeline-body">
                    <p>Kita memulai menjalani hubungan saat bertemu di kantor. Kita sering sekali berinteraksi sehingga tumbuhlah benih-benih perasaan nyaman diantara kita berdua.</p>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <section id="gallery" class="gallery">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-10 text-center">
            <span>Memory Kisah Kami</span>
            <h2>Gallery Foto</h2>
            <p>Foto-foto ini merupakan kenangan kita berdua semasa kita pacaran.</p>
          </div>
        </div>
      </div>
      <div class="row row-cols-lg-4 row-cols-md-3 row-cols-sm-2 row-col-1 justify-content-center">
        @forelse($u->galeri as $f)
        <div class="col mt-3"><a href="{{ route('undangan.foto', [$u, $f]) }}" data-toggle="lightbox" data-gallery="my-gallery"><img src="{{ route('undangan.foto', [$u, $f]) }}" alt="" class="img-fluid w-100 rounded" loading="lazy" /></a></div>
        @empty
        @foreach(['img/floral.jpg','img/winter-flowers.jpg','img/floral.jpg','img/winter-flowers.jpg','img/winter-flowers.jpg','img/floral.jpg','img/winter-flowers.jpg','img/floral.jpg'] as $g)
        <div class="col mt-3"><a href="{{ asset('desain/winter-floral/asli/' . $g) }}" data-toggle="lightbox" data-gallery="my-gallery"><img src="{{ asset('desain/winter-floral/asli/' . $g) }}" alt="" class="img-fluid w-100 rounded" loading="lazy" /></a></div>
        @endforeach
        @endforelse
      </div>
    </section>

    @if($tamu)
    <section id="rspv" class="rspv">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-10 text-center">
            <h2>Konfirmasi Kehadiran</h2>
            <p>Isi Form dibawah ini untuk melakukan konfirmasi kehadiran!</p>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-center col-12">
        <form id="my-form" class="row row-cols-md-auto g-3 align-items-center justify-content-center" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
@csrf @include('partials.hp')
          <div class="col-12 col-sm-6 col-md-5 col-lg-3"><div class="mb-3">
              <label for="nama" class="form-label">Nama</label>
              <input type="text" class="form-control" id="nama" value="{{ $namaTamu }}" readonly />
          </div></div>
          <div class="col-12 col-sm-6 col-md-5 col-lg-3"><div class="mb-3">
              <label for="jumlah" class="form-label">Total</label>
              <input type="number" class="form-control" name="jumlah_orang" id="jumlah" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required />
          </div></div>
          <div class="col-12 col-sm-6 col-md-5 col-lg-3"><div class="mb-3">
              <label for="status" class="form-label">Konfirmasi</label>
              <select name="status_kehadiran" id="status" class="form-control form-select" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select>
          </div></div>
          <div class="col-12 col-sm-6 col-md-5 col-lg-3"><div class="mb-3">
              <label for="ucapan" class="form-label">Ucapan &amp; doa</label>
              <input type="text" class="form-control" name="isi_ucapan" id="ucapan" maxlength="350" placeholder="Tulis ucapan…" value="{{ old('isi_ucapan') }}" />
          </div></div>
          <div class="col-12 col-sm-6 col-md-5 col-lg-3" style="margin-bottom: 4px">
            <button class="btn btn-primary mt-4" @disabled(!$bisaIsi)>Kirim</button>
          </div>
          <p data-pesan role="alert" class="col-12 text-center"></p>
          @if($tamu->rsvp)<p class="col-12 text-center">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
        </form>
      </div>
    </section>

    @endif

    @if($u->rekening->isNotEmpty())
    <section id="gifts" class="gifts">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-10 text-center">
            <span>Ungkapan Tanda Kasih</span>
            <h2>Kirim Hadiah</h2>
            <p>TERIMA KASIH ATAS HADIAH YANG DIBERIKAN!!! GOD BLESS YOU!</p>
          </div>
        </div>
        <div class="row justify-content-center text-center">
          <div class="col-md-6">
            <ul class="list-group">
              @foreach($u->rekening as $r)
              <li class="list-group-item mt-2">
                <div class="font-weight-bold">{{ $r->nama_bank }}</div>
                {{ $r->nomor_rekening }} a/n {{ $r->atas_nama }}<br>
                <button type="button" class="btn btn-light btn-sm mt-2" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin</button>
              </li>
              @endforeach
            </ul>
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
<button class="btn btn-primary w-100">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
@endif
          </div>
        </div>
      </div>
    </section>
    @endif

    <section id="ucapan" class="rspv">
      <div class="container"><div class="row justify-content-center">
        <div class="col-md-8 col-10 text-center"><h2>Ucapan &amp; Doa</h2></div>
        <div class="col-md-6"><ul class="list-group">
          @forelse($u->ucapan as $c)
          <li class="list-group-item mt-2"><strong>{{ $c->nama_pengirim }}</strong>
            <small>· {{ $c->tanggal_kirim->diffForHumans() }}</small><br>{{ $c->isi_ucapan }}</li>
          @empty
          <li class="list-group-item mt-2 text-center">Jadilah yang pertama memberi ucapan.</li>
          @endforelse
        </ul></div>
      </div></div>
    </section>

    <footer class="mt-4">
      <div class="container text-white">
        <div class="row">
          <div class="col text-center">
            <small class="d-block">{{ $u->pasangan() }} · {{ $tgl }}</small>
          </div>
        </div>
      </div>
    </footer>

    @if($u->musik && !$mini)
    <audio id="musikTema" loop preload="none" src="{{ route('undangan.media',[$u,'musik']) }}"></audio>
    <button type="button" class="btn btn-light" style="position:fixed;right:16px;bottom:16px;z-index:1050;border-radius:50%;width:48px;height:48px" aria-label="Putar musik" onclick="var a=document.getElementById('musikTema');a.paused?a.play():a.pause()"><i class="bi bi-music-note-beamed"></i></button>
    @endif
    <!-- Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <!-- Lightbox -->
    <script src="{{ asset('desain/winter-floral/asli/script/bs5-lightbox-1.8.3.bundle.js') }}"></script>
    <!-- Countdown -->
    <script src="{{ asset('desain/winter-floral/asli/script/simplyCountdown.min.js') }}"></script>
    <!-- Styling -->
    <script type="text/javascript">
      simplyCountdown(".simply-countdown", {
        year: {{ $mulai->year }}, month: {{ $mulai->month }}, day: {{ $mulai->day }}, hours: {{ $mulai->hour }}, minutes: {{ $mulai->minute }},
        seconds: 0,
        words: {
          //Untuk Menampilkan Display dari Countdown
          days: { singular: "Hari", plural: "Hari" },
          hours: { singular: "Jam", plural: "Jam" },
          minutes: { singular: "Menit", plural: "Menit" },
          seconds: { singular: "Detik", plural: "Detik" },
        },
        onEnd: function () {
          return;
        },
        refresh: 1000,
      });

      const offCanvas = document.querySelector(".offcanvas");
      const stickyTop = document.querySelector(".sticky-top");

      offCanvas.addEventListener("show.bs.offcanvas", function (e) {
        stickyTop.style.overflow = "visible";
      });

      offCanvas.addEventListener("hidden.bs.offcanvas", function (e) {
        stickyTop.style.overflow = "hidden";
      });

      const elementRoot = document.querySelector(":root");

      function disableScroll() {
        let scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        let scrollLeft = window.pageXOffset || document.documentElement.scrollLeft;

        window.onscroll = function () {
          window.scrollTo(scrollTop, scrollLeft);
        };

        elementRoot.style.scrollBehavior = "auto";
      }

      function enableScroll() {
        window.onscroll = function () {};
        elementRoot.style.scrollBehavior = "smooth";
        localStorage.setItem("opened", "true");
      }

      @unless($mini)
      if (!localStorage.getItem("opened")) { disableScroll(); }
      @endunless
</script>
  </body>
</html>
