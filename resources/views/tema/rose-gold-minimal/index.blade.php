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
    $aset = fn ($f) => asset('desain/rose-gold-minimal/asli/' . $f);
    $jam = fn ($j) => str_replace(':', '.', substr((string) $j, 0, 5));
    $mapsOk = $u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $u->pasangan() }}</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="{{ $aset('style.css') }}" rel="stylesheet">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
    <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
    <style>
    .bilah-contoh{position:fixed;inset:0 0 auto;z-index:3000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(140,74,79,.92);color:#fff;font-size:.84rem;font-family:system-ui,sans-serif;backdrop-filter:blur(8px)}
    .bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
    .bilah-contoh .bc-nama{opacity:.75}
    .bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#8c4a4f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
    .bilah-contoh del{color:#b1392f;font-weight:500}
    .bilah-contoh .ikon{width:1.1em;height:1.1em;flex:none}
    .bilah-draft{background:#8a5a16}
    @@media (max-width:480px){.bilah-contoh .bc-nama{display:none}}
    .toast-nesa{position:fixed;left:50%;top:56px;transform:translateX(-50%);z-index:3100;background:#8c4a4f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;font-family:system-ui,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
    .toast-nesa.toast-galat{background:#9d2c22}
    .hp{position:absolute !important;left:-10000px;width:1px;height:1px;overflow:hidden}
    
    .foto-sampul-nesa{width:180px;height:180px;object-fit:cover;border-radius:50%;border:5px solid #fff;box-shadow:0 10px 28px rgba(140,74,79,.35);margin:0 auto 1.2rem;display:block}
    .foto-mempelai-nesa{width:130px;height:130px;object-fit:cover;border-radius:50%;border:4px solid #e8b4b8;margin:0 auto 1rem;display:block}
    .nesa-galeri{display:grid;grid-template-columns:repeat(2,1fr);gap:.8rem;max-width:640px;margin:0 auto}
    .nesa-galeri figure{margin:0;overflow:hidden;border-radius:12px}
    .nesa-galeri img{width:100%;height:100%;aspect-ratio:1;object-fit:cover;display:block}
    .kartu-rekening{max-width:420px;margin:0 auto 1rem;padding:1.6rem 1.2rem;background:#fff;border:1px solid #e8b4b8;border-radius:16px;box-shadow:0 8px 24px rgba(140,74,79,.12)}
    .kartu-rekening small{display:block;letter-spacing:.15em;text-transform:uppercase;color:#b76e79}
    .kartu-rekening strong{display:block;font-size:1.5rem;color:#8c4a4f;margin:.3rem 0}
    .btn-rosegold{background:#b76e79;border-color:#b76e79;color:#fff}
    .btn-rosegold:hover{background:#8c4a4f;border-color:#8c4a4f;color:#fff}
    .konfirmasi-amplop{max-width:560px;margin:1.5rem auto 0;text-align:left}
    .konfirmasi-amplop summary{cursor:pointer;text-align:center;color:#8c4a4f;font-weight:600;margin-bottom:1rem}
    .musik-nesa{position:fixed;right:16px;bottom:16px;z-index:2500;width:46px;height:46px;border-radius:50%;border:1px solid #b76e79;background:#b76e79;color:#fff;font-size:1.1rem;cursor:pointer;box-shadow:0 8px 20px rgba(140,74,79,.35)}

    </style>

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
    <div class="toast-nesa {{ $errors->any() ? 'toast-galat' : '' }}" role="status" data-toast>{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif

@if($u->musik && !$mini)
  <audio id="musikNesa" loop preload="none" src="{{ route('undangan.media',[$u,'musik']) }}"></audio>
  <button type="button" class="musik-nesa" id="musikNesaBtn" aria-label="Putar atau jeda musik" hidden>&#9835;</button>
@endif


  <!-- Halaman Pembuka -->
  <section id="cover" class="d-flex flex-column justify-content-center align-items-center text-center">
    <p class="mb-1">The Wedding Of</p>
    <h1 class="display-5 fw-bold">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h1>
    <p class="mb-2">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
    <p class="mb-1">Kepada Yth.</p>
    <p class="mb-4 fw-bold">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</p>
    <button class="btn btn-light" onclick="bukaUndangan()">Buka Undangan</button>
  </section>

  <!-- Isi Undangan -->
  <main id="isi" class="d-none">

    <section class="hero text-center text-white d-flex flex-column justify-content-center">
      <p class="mb-1">Kami Mengundang</p>
      @if($u->foto_sampul)<img class="foto-sampul-nesa" src="{{ route('undangan.media',[$u,'foto_sampul']) }}" alt="{{ $u->pasangan() }}">@endif
      <h1 class="display-4 fw-bold">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h1>
      <p class="mb-0">
        {{ $u->kutipan ?: 'Dengan memohon rahmat Tuhan, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara pernikahan kami.' }}
      </p>
    </section>

    <section class="container py-5 text-center">
      <h2 class="mb-4">Mempelai</h2>
      <div class="row justify-content-center">
        <div class="col-md-5 mb-4">
          @if($u->foto_wanita)<img class="foto-mempelai-nesa" src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}">@endif
          <h3>{{ $u->nama_wanita }}</h3>
          @if($u->ortu_wanita)<p>{{ $u->ortu_wanita }}</p>@endif
        </div>
        <div class="col-md-2 d-flex align-items-center justify-content-center">
          <h2>&amp;</h2>
        </div>
        <div class="col-md-5 mb-4">
          @if($u->foto_pria)<img class="foto-mempelai-nesa" src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}">@endif
          <h3>{{ $u->nama_pria }}</h3>
          @if($u->ortu_pria)<p>{{ $u->ortu_pria }}</p>@endif
        </div>
      </div>
    </section>

    <section class="bg-light py-5">
      <div class="container text-center">
        <h2 class="mb-4">Waktu &amp; Tempat</h2>
        <p class="fs-5 mb-1">{{ $u->judul_acara }} · {{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
        <p class="mb-1">Pukul {{ $jam($u->jam_mulai) }} - {{ $u->jam_selesai ? $jam($u->jam_selesai) : 'selesai' }} WIB</p>
        <p class="mb-3">
          {{ $u->nama_tempat }}<br>
          {{ $u->alamat_tempat }}
        </p>
        @if($mapsOk)<a href="{{ $u->link_maps }}" target="_blank" rel="noopener" class="btn btn-primary">Lihat Lokasi</a>@endif
        <a href="{{ $kalender }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">Simpan Tanggal</a>
        @foreach($u->acara as $a)
        <p class="fs-5 mb-1 mt-4">{{ $a->nama_acara }} · {{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
        <p class="mb-1">Pukul {{ $jam($a->jam_mulai) }}{{ $a->jam_selesai ? ' - ' . $jam($a->jam_selesai) : '' }} WIB</p>
        <p class="mb-3">{{ $a->lokasi }}<br>{{ $a->alamat }}</p>
        @if($a->link_maps)<a href="{{ $a->link_maps }}" target="_blank" rel="noopener" class="btn btn-primary">Lihat Lokasi</a>@endif
        @endforeach
      </div>
    </section>

    <section class="container py-5 text-center">
      <h2 class="mb-4">Hitung Mundur</h2>
      <div id="countdown" class="fs-4 fw-bold"></div>
    </section>

    
    @if($u->galeri->isNotEmpty())
    <section class="container py-5 text-center">
      <h2 class="mb-4">Galeri</h2>
      <div class="nesa-galeri">
        @foreach($u->galeri as $f)
        <figure><img src="{{ route('undangan.foto', [$u, $f]) }}" loading="lazy" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}"></figure>
        @endforeach
      </div>
    </section>
    @endif

    <section class="bg-light py-5">
      <div class="container" style="max-width: 700px;">
        <h2 class="text-center mb-4">Ucapan &amp; Doa</h2>

        <form id="formUcapan" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
          @csrf @include('partials.hp')
          <input type="text" id="nama" class="form-control mb-2" placeholder="Nama" value="{{ $tamu?->nama_tamu ?? '' }}" readonly>
          <select name="status_kehadiran" class="form-select mb-2" required aria-label="Konfirmasi kehadiran">
            @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)
            <option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
          <input type="number" name="jumlah_orang" class="form-control mb-2" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required aria-label="Jumlah orang">
          <textarea id="pesan" name="isi_ucapan" class="form-control mb-2" rows="3" maxlength="350" placeholder="Tulis ucapan...">{{ old('isi_ucapan') }}</textarea>
          <button class="btn btn-primary w-100" @disabled(!$bisaIsi)>Kirim Ucapan</button>
          <p class="form-pesan" data-pesan role="alert"></p>
        </form>

        <ul id="daftarUcapan" class="list-group mt-4">
          @forelse($u->ucapan as $c)
          <li class="list-group-item text-start"><strong>{{ $c->nama_pengirim }}</strong> <small class="text-muted">{{ $c->tanggal_kirim->diffForHumans() }}</small><br>{{ $c->isi_ucapan }}</li>
          @empty
          <li class="list-group-item text-start">Belum ada ucapan. Jadilah yang pertama.</li>
          @endforelse
        </ul>
      </div>
    </section>

    
    @if($u->rekening->isNotEmpty())
    <section class="container py-5 text-center">
      <h2 class="mb-4">Amplop Digital</h2>
      <p>Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
      @foreach($u->rekening as $r)
      <article class="kartu-rekening">
        <small>{{ $r->nama_bank }}</small>
        <strong>{{ $r->nomor_rekening }}</strong>
        <span>a.n. {{ $r->atas_nama }}</span><br>
        <button type="button" class="btn btn-rosegold btn-sm mt-2" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin</button>
      </article>
      @endforeach
      @if($bisaIsi)
      <details class="konfirmasi-amplop">
        <summary>Sudah kirim? Konfirmasi di sini</summary>
        <form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
          @csrf @include('partials.hp')
          <select name="id_rekening" class="form-select mb-2" required aria-label="Ke rekening">@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select>
          <input type="number" name="nominal" class="form-control mb-2" min="1000" step="1000" placeholder="Nominal (Rp)" required>
          <input name="pesan" class="form-control mb-2" maxlength="255" placeholder="Pesan (opsional)">
          <button class="btn btn-rosegold w-100">Kirim Konfirmasi</button>
          <p class="form-pesan" data-pesan role="alert"></p>
        </form>
      </details>
      @endif
    </section>
    @endif

    <footer class="text-center py-4 bg-dark text-white">
      <p class="mb-0">Terima kasih atas kehadiran dan doanya.</p>
      <small>{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }} &copy; {{ $u->tanggal_acara->format('Y') }}</small>
    </footer>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="{{ $aset('script.js') }}"></script>
  <script>
  (function(){var audio=document.getElementById('musikNesa'),btn=document.getElementById('musikNesaBtn');
  if(!audio||!btn)return;var cover=document.getElementById('cover');
  var obs=new MutationObserver(function(){if(cover.classList.contains('d-none')){btn.hidden=false;audio.play().catch(function(){});obs.disconnect()}});
  obs.observe(cover,{attributes:true,attributeFilter:['class']});
  btn.addEventListener('click',function(){if(audio.paused)audio.play().catch(function(){});else audio.pause()});})();
  </script>
</body>
</html>