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
    $aset = fn ($f) => asset('desain/blush-cream/asli/' . $f);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $u->pasangan() }} — Undangan Pernikahan</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="{{ $aset('css/style.css') }}?v=20261213b">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
<style>
.bilah-contoh{position:fixed;inset:0 0 auto;z-index:9999;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(20,32,24,.92);color:#fff;font-size:.84rem;backdrop-filter:blur(8px);font-family:system-ui,sans-serif}
.bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
.bilah-contoh .bc-nama{opacity:.75}
.bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#24432f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
.bilah-contoh del{color:#b1392f;font-weight:500}
.bilah-draft{background:#8a5a16}
@media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
.toast-nesa{position:fixed;left:50%;top:64px;z-index:10000;transform:translateX(-50%);background:#24432f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;font-family:system-ui,sans-serif;text-align:center}
.toast-nesa.toast-galat{background:#9d2c22}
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
    <div class="toast-nesa {{ $errors->any() ? 'toast-galat' : '' }}" role="status">{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif


  <!-- HERO / SAMPUL -->
  <header class="hero" id="home" @if($u->foto_sampul) style="background-image:linear-gradient(180deg,rgba(18,30,22,.35),rgba(18,30,22,.75)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}')" @endif>
    <div class="hero-content">
      <p class="eyebrow mb-3">The Wedding Of</p>
      <h1><span id="heroBride">{{ $u->nama_wanita }}</span><br><span style="font-size:.55em">&amp;</span><br><span id="heroGroom">{{ $u->nama_pria }}</span></h1>
      <p class="subtitle mb-2">Kami mengundang Anda untuk menjadi bagian dari hari istimewa kami</p>
      <p class="mb-2" id="heroDate">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
      <p class="subtitle mb-4">Kepada Yth. <strong>{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong></p>
      <a class="btn btn-gold" href="#undangan">Buka Undangan</a>
    </div>
  </header>

  <main>
    <!-- PEMBUKA -->
    <section class="section text-center" id="undangan">
      <div class="container">
        <p class="eyebrow text-secondary">Selamat pagi siang dan malam</p>
        <h2 class="section-title mt-3">Dengan Memohon Rahmat dan Ridho Tuhan yang Maha Esa</h2>
        <div class="divider">✦ ✦ ✦</div>
        <p class="mx-auto" style="max-width:720px; line-height:1.9">
          Dengan penuh rasa syukur, kami bermaksud mengundang Bapak/Ibu/Saudara
          untuk menghadiri acara pernikahan kami.
        </p>
        @if($u->kutipan)<p class="quote mx-auto mt-4" style="max-width:720px">{{ $u->kutipan }}</p>@endif
      </div>
    </section>

    <!-- MEMPELAI -->
    <section class="section pt-0">
      <div class="container">
        <div class="row g-4 align-items-center justify-content-center">
          <div class="col-md-5">
            @if($u->foto_sampul)<img id="couplePhoto" class="couple-photo" src="{{ route('undangan.media',[$u,'foto_sampul']) }}" alt="{{ $u->pasangan() }}">
            @elseif($u->foto_wanita)<img id="couplePhoto" class="couple-photo" src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}">
            @else<div id="couplePhoto" class="couple-photo couple-photo-netral" role="img" aria-label="Ornamen {{ $u->pasangan() }}"><div><div class="inisial">{{ \Illuminate\Support\Str::substr($u->nama_wanita,0,1) }} &amp; {{ \Illuminate\Support\Str::substr($u->nama_pria,0,1) }}</div><small>{{ $u->pasangan() }}</small></div></div>@endif
          </div>
          <div class="col-md-6 text-center text-md-start ps-md-5">
            <p class="eyebrow text-secondary">Kedua Mempelai</p>
            <h2 class="couple-name" id="brideName">{{ $u->nama_wanita }}</h2>
            @if($u->ortu_wanita)<p id="brideParents">{{ $u->ortu_wanita }}</p>@endif
            <h2 class="couple-name" id="groomName">{{ $u->nama_pria }}</h2>
            @if($u->ortu_pria)<p id="groomParents">{{ $u->ortu_pria }}</p>@endif
          </div>
        </div>
      </div>
    </section>


    <!-- ACARA -->
    <section class="section text-center" id="acara">
      <div class="container">
        <p class="eyebrow text-secondary">Catat Tanggalnya</p>
        <h2 class="section-title">Rangkaian Acara</h2>
        <div class="divider">✦ ✦ ✦</div>
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-4 mb-2" role="timer" aria-label="Hitung mundur">
          <div class="countdown-box"><div class="countdown-number" id="cdHari">00</div><small>Hari</small></div>
          <div class="countdown-box"><div class="countdown-number" id="cdJam">00</div><small>Jam</small></div>
          <div class="countdown-box"><div class="countdown-number" id="cdMenit">00</div><small>Menit</small></div>
          <div class="countdown-box"><div class="countdown-number" id="cdDetik">00</div><small>Detik</small></div>
        </div>
        <div class="row g-4 justify-content-center mt-2">
          <div class="col-md-5">
            <div class="paper-card event-card">
              <h3 class="mb-3">{{ $u->judul_acara }}</h3>
              <p class="mb-1">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
              <p>{{ substr($u->jam_mulai,0,5) }} – {{ $u->jam_selesai ? substr($u->jam_selesai,0,5) . ' WIB' : 'selesai' }}</p>
              <p class="mb-1 fw-semibold">{{ $u->nama_tempat }}</p>
              <p>{{ $u->alamat_tempat }}</p>
              <div class="d-flex flex-wrap justify-content-center gap-2">
                @if($u->link_maps)<a class="btn btn-gold" href="{{ $u->link_maps }}" target="_blank" rel="noopener noreferrer">Buka peta</a>@endif
                <a class="btn btn-gold" href="{{ $kalender }}" target="_blank" rel="noopener noreferrer">Simpan tanggal</a>
              </div>
            </div>
          </div>
          @foreach($u->acara as $a)
          <div class="col-md-5">
            <div class="paper-card event-card">
              <h3 class="mb-3">{{ $a->nama_acara }}</h3>
              <p class="mb-1">{{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
              <p>{{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' – ' . substr($a->jam_selesai,0,5) . ' WIB' : ' – selesai' }}</p>
              <p class="mb-1 fw-semibold">{{ $a->lokasi }}</p>
              <p>{{ $a->alamat }}</p>
              @if($a->link_maps)<a class="btn btn-gold" href="{{ $a->link_maps }}" target="_blank" rel="noopener noreferrer">Buka peta</a>@endif
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </section>



    @if($u->galeri->isNotEmpty())
    <section class="section text-center pt-0" id="galeri">
      <div class="container">
        <p class="eyebrow text-secondary">Galeri</p>
        <h2 class="section-title">Momen Bahagia</h2>
        <div class="divider">✦ ✦ ✦</div>
        <div class="row g-3 justify-content-center">
          @foreach($u->galeri as $f)
          <div class="col-6 col-md-4"><img class="gallery-img" src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy"></div>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    <!-- RSVP -->
    @if($tamu)
    <section class="section text-center" id="rsvp">
      <div class="container">
        <p class="eyebrow text-secondary">Doa &amp; Kehadiran</p>
        <h2 class="section-title">Konfirmasi Kehadiran</h2>
        <p class="mx-auto mt-3" style="max-width:600px">Kehadiran dan doa restu Anda merupakan kebahagiaan bagi kami.</p>
        <form id="rsvpForm" class="mx-auto text-start mt-4" style="max-width:520px" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
          @csrf @include('partials.hp')
          <div class="mb-3"><label for="guestName" class="form-label">Nama Anda</label><input class="form-control" id="guestName" value="{{ $tamu->nama_tamu }}" readonly></div>
          <div class="mb-3"><label for="attendance" class="form-label">Konfirmasi</label>
            <select class="form-select" id="attendance" name="status_kehadiran" required>
              @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach
            </select>
          </div>
          <div class="mb-3"><label for="guestCount" class="form-label">Jumlah orang</label><input class="form-control" id="guestCount" name="jumlah_orang" type="number" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required></div>
          <div class="mb-3"><label for="wishText" class="form-label">Ucapan &amp; doa <span class="text-secondary">(opsional)</span></label><textarea class="form-control" id="wishText" name="isi_ucapan" rows="3" maxlength="350" placeholder="Tulis ucapan…">{{ old('isi_ucapan') }}</textarea></div>
          <button type="submit" class="btn btn-gold w-100" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim konfirmasi' : 'Contoh — tidak dikirim' }}</button>
          @if($tamu->rsvp)<p class="small-note mt-2">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
        </form>
      </div>
    </section>

    @endif

    <section class="section text-center pt-0" id="ucapan">
      <div class="container">
        <p class="eyebrow text-secondary">Ucapan &amp; Doa</p>
        <h2 class="section-title">Titip Kata</h2>
        <div class="divider">✦ ✦ ✦</div>
        <div class="mx-auto text-start" style="max-width:640px">
          @forelse($u->ucapan as $c)
          <div class="paper-card mb-3"><strong>{{ $c->nama_pengirim }}</strong> <small class="text-secondary">{{ $c->tanggal_kirim->diffForHumans() }}</small><p class="mb-0 mt-1">{{ $c->isi_ucapan }}</p></div>
          @empty
          <p class="text-center">Jadilah yang pertama memberi ucapan.</p>
          @endforelse
        </div>
      </div>
    </section>

    @if($u->rekening->isNotEmpty())
    <section class="section text-center pt-0" id="hadiah">
      <div class="container">
        <p class="eyebrow text-secondary">Amplop Digital</p>
        <h2 class="section-title">Tanda Kasih</h2>
        <div class="divider">✦ ✦ ✦</div>
        <p class="mx-auto" style="max-width:600px">Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
        <div class="row g-4 justify-content-center mt-2">
          @foreach($u->rekening as $r)
          <div class="col-md-5"><div class="paper-card event-card">
            <h3 class="mb-2">{{ $r->nama_bank }}</h3>
            <p class="fs-5 fw-semibold mb-1" id="norek-{{ $loop->index }}">{{ $r->nomor_rekening }}</p>
            <p>a.n. {{ $r->atas_nama }}</p>
            <button type="button" class="btn btn-gold" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('norek-{{ $loop->index }}').textContent.trim())">Salin nomor</button>
          </div></div>
          @endforeach
        </div>
        @if($bisaIsi)
        <details class="mx-auto mt-4 text-start" style="max-width:520px"><summary class="text-center">Sudah kirim? Konfirmasi di sini</summary>
          <form class="mt-3" method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
            @csrf @include('partials.hp')
            <div class="mb-3"><label class="form-label" for="ampRek">Ke rekening</label>
            <select class="form-select" id="ampRek" name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label" for="ampNominal">Nominal (Rp)</label>
            <input class="form-control" id="ampNominal" name="nominal" type="number" min="1000" step="1000" required></div>
            <div class="mb-3"><label class="form-label" for="ampPesan">Pesan <span class="text-secondary">(opsional)</span></label>
            <input class="form-control" id="ampPesan" name="pesan" maxlength="255"></div>
            <button class="btn btn-gold w-100">Kirim konfirmasi</button>
          </form>
        </details>
        @endif
      </div>
    </section>
    @endif

    <section class="section text-center pt-0">
      <div class="container">
        <p class="quote mx-auto" style="max-width:760px" id="closingQuote">{{ $u->kutipan ?: 'Dan di antara tanda-tanda kebesaran-Nya ialah Dia menciptakan pasangan untukmu agar kamu merasa tenteram.' }}</p>
        <div class="divider">✦</div>
        <h2 class="section-title">Terima Kasih</h2>
        <p>Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Anda berkenan hadir.</p>
        <p class="serif fs-3 mt-4" id="closingNames">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</p>
      </div>
    </section>
  </main>

  <footer class="text-center">
    <p class="mb-1"><a href="{{ route('beranda') }}" target="_blank" rel="noopener" style="color:inherit">Dibuat dengan NESATECH</a></p>
    <p class="serif fs-3 mb-0" id="footerNames">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</p>
  </footer>


  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  @if($u->musik && !$mini)
  <audio id="bgMusic" loop preload="none" src="{{ route('undangan.media',[$u,'musik']) }}"></audio>
  <button type="button" class="btn-musik" id="musicBtn" aria-label="Putar musik">♪</button>
  @endif
  <script>
    (function(){
      var target = new Date('{{ $mulai->toIso8601String() }}').getTime();
      function pad(n){return String(n).padStart(2,'0');}
      function tick(){
        var d = Math.max(0, target - Date.now());
        document.getElementById('cdHari').textContent = pad(Math.floor(d/86400000));
        document.getElementById('cdJam').textContent = pad(Math.floor(d/3600000)%24);
        document.getElementById('cdMenit').textContent = pad(Math.floor(d/60000)%60);
        document.getElementById('cdDetik').textContent = pad(Math.floor(d/1000)%60);
      }
      tick(); setInterval(tick,1000);
      var btn=document.getElementById('musicBtn'), audio=document.getElementById('bgMusic');
      if(btn&&audio){btn.addEventListener('click',function(){ if(audio.paused){audio.play();btn.textContent='❚❚';}else{audio.pause();btn.textContent='♪';} });}
    })();
  </script>
</body>
</html>
