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
    $aset = fn ($f) => asset('desain/golden-ivory/asli/' . $f);
    $inisialP = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_pria, 0, 1));
    $inisialW = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_wanita, 0, 1));
    $jamAcara = substr($u->jam_mulai, 0, 5) . ($u->jam_selesai ? ' – ' . substr($u->jam_selesai, 0, 5) : ' – selesai') . ' WIB';
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $u->pasangan() }}</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link
    href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=Great+Vibes&family=Poppins:wght@300;400;500&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="{{ $aset('undangan_pernikahan.css') }}?v=20261213-asli">
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="nesa-k" content="{{ $kunciSesi }}">
<link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
<script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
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

<body data-bs-spy="scroll" data-bs-target="#nav">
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


  <div id="cover">
    <div class="cover-box">
      <p class="small-caps">The Wedding of</p>
      <h1 class="script">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
      <p class="mb-4">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
      <p class="mb-1 small">Kepada Yth. Bapak/Ibu/Saudara/i</p>
      <p class="fw-medium mb-4">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</p>
      <button id="btnBuka" class="btn btn-gold px-5">Buka Undangan</button>
    </div>
  </div>

  <audio id="musik" loop preload="none">@if($u->musik)<source src="{{ route('undangan.media',[$u,'musik']) }}" type="audio/mpeg">@endif</audio>
  <button id="btnMusik" class="btn-musik" title="Putar / Jeda musik" aria-label="Putar atau jeda musik">♫</button>

  <nav id="nav" class="navbar navbar-expand-lg fixed-top">
    <div class="container">
      <a class="navbar-brand script" href="#home">{{ $inisialP }} &amp; {{ $inisialW }}</a>
      <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu"><span
          class="navbar-toggler-icon"></span></button>
      <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" href="#home">Beranda</a></li>
          <li class="nav-item"><a class="nav-link" href="#mempelai">Mempelai</a></li>
          <li class="nav-item"><a class="nav-link" href="#acara">Acara</a></li>
          <li class="nav-item"><a class="nav-link" href="#cerita">Cerita</a></li>
          <li class="nav-item"><a class="nav-link" href="#galeri">Galeri</a></li>
          <li class="nav-item"><a class="nav-link" href="#rsvp">RSVP</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <header id="home" class="hero d-flex align-items-center justify-content-center text-center">
    <div class="container reveal">
      <p class="small-caps">Undangan Pernikahan</p>
      <div class="monogram">{{ $inisialP }}<span>&amp;</span>{{ $inisialW }}</div>
      <h1 class="script display-2">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
      <p class="lead">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
      <div class="divider"><span>❦</span></div>
      <p class="fst-italic mx-auto" style="max-width:520px">{{ $u->kutipan ?: "Assalamu'alaikum Wr. Wb. Dengan memohon rahmat dan ridha Allah SWT, kami bermaksud menyempurnakan separuh agama kami." }}</p>
      <a href="#mempelai" class="btn btn-outline-gold mt-3">Lihat Selengkapnya</a>
    </div>
  </header>

  <section class="bg-gold-soft py-5 text-center">
    <div class="container reveal">
      <p class="small-caps">Menghitung Hari Bahagia</p>
      <div class="row justify-content-center g-3 my-3">
        <div class="col-3 col-md-2">
          <div class="cd-box"><b id="d">00</b><small>Hari</small></div>
        </div>
        <div class="col-3 col-md-2">
          <div class="cd-box"><b id="h">00</b><small>Jam</small></div>
        </div>
        <div class="col-3 col-md-2">
          <div class="cd-box"><b id="m">00</b><small>Menit</small></div>
        </div>
        <div class="col-3 col-md-2">
          <div class="cd-box"><b id="s">00</b><small>Detik</small></div>
        </div>
      </div>
      <a class="btn btn-gold" target="_blank" rel="noopener" href="{{ $kalender }}">Simpan Tanggal</a>
    </div>
  </section>

  <section id="mempelai" class="py-6 text-center">
    <div class="container">
      <p class="small-caps reveal">Mempelai</p>
      <h2 class="script reveal">Dua Hati Satu Tujuan</h2>
      <div class="row g-4 mt-3 justify-content-center align-items-center">
        <div class="col-md-5 reveal">
          <div class="couple-card">
            @if($u->foto_pria)<img class="avatar" src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}">@else<div class="avatar">{{ $inisialP }}</div>@endif
            <h3>{{ $u->nama_pria }}</h3>
            @if($u->ortu_pria)<p class="text-muted mb-0">{{ $u->ortu_pria }}</p>@endif
          </div>
        </div>
        <div class="col-md-1 script display-4 text-gold reveal">&amp;</div>
        <div class="col-md-5 reveal">
          <div class="couple-card">
            @if($u->foto_wanita)<img class="avatar" src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}">@else<div class="avatar">{{ $inisialW }}</div>@endif
            <h3>{{ $u->nama_wanita }}</h3>
            @if($u->ortu_wanita)<p class="text-muted mb-0">{{ $u->ortu_wanita }}</p>@endif
          </div>
        </div>
      </div>
    </div>
  </section>

  <section id="acara" class="py-6 bg-gold-soft text-center">
    <div class="container">
      <p class="small-caps reveal">Waktu &amp; Tempat</p>
      <h2 class="script reveal">Rangkaian Acara</h2>
      <div class="row g-4 mt-3 justify-content-center">
        <div class="col-md-5 reveal">
          <div class="event-card h-100">
            <h3>{{ $u->judul_acara }}</h3>
            <div class="divider"><span>❦</span></div>
            <p>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
            <p>Pukul {{ $jamAcara }}</p>
            <p class="mb-0">{{ $u->nama_tempat }}<br>{{ $u->alamat_tempat }}</p>
          </div>
        </div>
        @foreach($u->acara as $a)
        <div class="col-md-5 reveal">
          <div class="event-card h-100">
            <h3>{{ $a->nama_acara }}</h3>
            <div class="divider"><span>❦</span></div>
            <p>{{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
            <p>Pukul {{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' — '.substr($a->jam_selesai,0,5) : ' — selesai' }} WIB</p>
            <p class="mb-0">{{ $a->lokasi }}<br>{{ $a->alamat }}</p>
            @if($a->link_maps)<a class="btn btn-gold btn-sm mt-3" target="_blank" rel="noopener" href="{{ $a->link_maps }}">Lihat Lokasi</a>@endif
          </div>
        </div>
        @endforeach
      </div>
      @if($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http','https'], true))<a class="btn btn-gold mt-4" target="_blank" rel="noopener" href="{{ $u->link_maps }}">Lihat Lokasi</a>@endif
    </div>
  </section>

  <section id="cerita" class="py-6">
    <div class="container text-center">
      <p class="small-caps reveal">Perjalanan Cinta</p>
      <h2 class="script reveal mb-5">Kisah Kami</h2>
      <div class="timeline">
        <div class="t-item reveal"><span class="t-year">2024</span>
          <h4>Pertemuan Pertama</h4>
          <p>Dua orang asing dipertemukan oleh takdir yang indah.</p>
        </div>
        <div class="t-item reveal"><span class="t-year">2026</span>
          <h4>Menjalin Kasih</h4>
          <p>Rasa itu tumbuh, dan kami memutuskan melangkah lebih jauh.</p>
        </div>
        <div class="t-item reveal"><span class="t-year">2029</span>
          <h4>Lamaran</h4>
          <p>Dengan restu keluarga, sebuah cincin menjadi saksi keseriusan kami.</p>
        </div>
        <div class="t-item reveal"><span class="t-year">{{ $u->tanggal_acara->format('Y') }}</span>
          <h4>Menuju Halal</h4>
          <p>Dengan penuh syukur, kami siap mengikat janji suci.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="galeri" class="py-6 bg-gold-soft text-center">
    <div class="container">
      <p class="small-caps reveal">Galeri Momen</p>
      <h2 class="script reveal mb-4">Kenangan Kami</h2>
      <div class="row g-3">
        @forelse($u->galeri as $f)
        <div class="col-6 col-md-4 reveal">
          <div class="gal-item {{ $loop->index % 2 === 0 ? 'tall' : '' }}"><img src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy"></div>
        </div>
        @empty
        @foreach([1,2,3,4,5,6] as $n)
        <div class="col-6 col-md-4 reveal">
          <div class="gal-item {{ $n % 2 === 1 ? 'tall' : '' }}" data-foto="Foto {{ $n }}">Foto {{ $n }}</div>
        </div>
        @endforeach
        @endforelse
      </div>
    </div>
  </section>

  <section id="rsvp" class="py-6 text-center">
    <div class="container" style="max-width:640px">
      <p class="small-caps reveal">Konfirmasi &amp; Ucapan</p>
      <h2 class="script reveal mb-4">Kirim Doa Restu</h2>
      <form id="formRsvp" class="text-start reveal needs-validation" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
        @csrf @include('partials.hp')
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input id="nama" class="form-control" value="{{ $tamu?->nama_tamu }}" readonly>
          
        </div>
        <div class="row">
          <div class="col-md-8 mb-3">
            <label class="form-label">Konfirmasi Kehadiran</label>
            <select id="hadir" name="status_kehadiran" class="form-select" required>
              @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach
            </select>
            <div class="invalid-feedback">Pilih salah satu.</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Jumlah Tamu</label>
            <input id="jml" name="jumlah_orang" type="number" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" class="form-control" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Ucapan &amp; Doa</label>
          <textarea id="ucap" name="isi_ucapan" rows="3" maxlength="350" class="form-control">{{ old('isi_ucapan') }}</textarea>
          
        </div>
        <button class="btn btn-gold w-100" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim' : 'Contoh — tidak dikirim' }}</button>
        <p data-pesan role="alert"></p>
      </form>
      <div id="daftarUcapan" class="mt-4 text-start">
        @forelse($u->ucapan as $c)
        <div class="wish"><b>{{ $c->nama_pengirim }}</b> <small class="text-muted">· {{ $c->tanggal_kirim->diffForHumans() }}</small><p class="mb-0 mt-1">{{ $c->isi_ucapan }}</p></div>
        @empty
        <p id="kosong" class="text-center text-muted">Belum ada ucapan. Jadilah yang pertama!</p>
        @endforelse
      </div>
    </div>
  </section>

  @if($u->rekening->isNotEmpty())
  <section class="py-6 bg-gold-soft text-center">
    <div class="container">
      <p class="small-caps reveal">Tanda Kasih</p>
      <h2 class="script reveal">Amplop Digital</h2>
      <p class="mx-auto mb-4 reveal" style="max-width:560px">Kehadiranmu adalah hadiah terindah. Namun jika berkenan
        memberi tanda kasih, kami sediakan dengan penuh syukur:</p>
      <div class="row g-4 justify-content-center">
        @foreach($u->rekening as $r)
        <div class="col-md-5 reveal">
          <div class="event-card">
            <h4>{{ $r->nama_bank }}</h4>
            <p class="fs-5 fw-medium mb-1" id="rek{{ $loop->index }}">{{ $r->nomor_rekening }}</p>
            <p>a.n. {{ $r->atas_nama }}</p>
            <button type="button" class="btn btn-gold btn-sm btn-salin" data-target="rek{{ $loop->index }}">Salin</button>
          </div>
        </div>
        @endforeach
      </div>
      <div class="mx-auto mt-4 text-start" style="max-width:640px">@if($bisaIsi)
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

  <footer class="text-center py-5">
    <div class="container">
      <p class="mx-auto" style="max-width:600px">Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila
        Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu kepada kedua mempelai.</p>
      <p class="mb-0">Kami yang berbahagia,</p>
      <h2 class="script display-5 my-2">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h2>
      <small><a href="{{ route('beranda') }}" target="_blank" rel="noopener" style="color:inherit">Dibuat dengan NESATECH</a></small>
    </div>
  </footer>

  <div class="modal fade" id="modalFoto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0">
        <div class="modal-body p-0">
          <div id="fotoBesar" class="gal-big"></div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ $aset('undangan_pernikahan.js') }}?v=20261213-asli"></script>
</body>

</html>