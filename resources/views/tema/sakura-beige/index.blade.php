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
    $aset = fn ($f) => asset('desain/sakura-beige/asli/' . $f);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>The Wedding of {{ $u->pasangan() }}</title>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Montserrat:wght@300;400;500;600&family=Sacramento&display=swap" rel="stylesheet">
  
  <!-- Custom CSS -->
  <link rel="stylesheet" href="{{ $aset('undangan.css') }}?v=20261213b">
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
<body class="bg-light text-dark">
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


  <audio id="audio-bg" loop preload="metadata">
    <source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('asset/musik.mp3') }}" type="audio/mpeg">
    Browser Anda tidak mendukung elemen audio.
  </audio>

  <button id="btn-music" class="btn-music-float d-none" type="button" onclick="toggleAudio()" aria-label="Jeda musik" aria-pressed="true">
    <i id="icon-music" class="fa-solid fa-compact-disc fa-spin" aria-hidden="true"></i>
  </button>

  <!-- ================= COVER / OVERLAY ================= -->
  <section id="cover" class="cover-overlay d-flex flex-column justify-content-center align-items-center text-center text-white p-3" @if($u->foto_sampul) style="background-image:linear-gradient(90deg,rgba(31,30,26,.72),rgba(31,30,26,.2)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}');background-size:cover;background-position:center" @endif>
    <div class="cover-content text-center">
      <p class="text-uppercase tracking-widest mb-2">The Wedding Of</p>
      <h1 class="font-serif display-3 text-gold mb-3">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
      <p class="mb-4">Kepada Yth. Bapak/Ibu/Saudara/i:</p>
      
      <!-- Nama Tamu Dinamis dari URL Parameter -->
      <div class="guest-box mx-auto my-3 p-3 rounded-4">
        <h3 id="guest-name" class="fw-bold m-0 text-white">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</h3>
      </div>
      
      <p class="small mb-4">Mempunyai kehormatan mengundang Anda untuk hadir di hari bahagia kami.</p>
      
      <button id="btn-open" class="btn btn-gold btn-lg rounded-pill px-4 shadow">
        <i class="fa-solid fa-envelope-open me-2"></i> Buka Undangan
      </button>
    </div>
  </section>

  <!-- MAIN CONTENT CONTAINER (Hidden by default) -->
  <div id="main-content" class="main-content d-none">

    <!-- Navbar Sticky Bottom for Mobile -->
    <nav class="navbar fixed-bottom navbar-light bg-white border-top shadow-lg py-2" aria-label="Navigasi undangan">
      <div class="container d-flex justify-content-around text-center">
        <a href="#home" class="nav-link text-secondary"><i class="fa-solid fa-house d-block"></i><small>Beranda</small></a>
        <a href="#couple" class="nav-link text-secondary"><i class="fa-solid fa-heart d-block"></i><small>Mempelai</small></a>
        <a href="#event" class="nav-link text-secondary"><i class="fa-solid fa-calendar-days d-block"></i><small>Acara</small></a>
        <a href="#gallery" class="nav-link text-secondary"><i class="fa-solid fa-images d-block"></i><small>Galeri</small></a>
        <a href="#music" class="nav-link text-secondary"><i class="fa-solid fa-music d-block"></i><small>Musik</small></a>
        <a href="#rsvp" class="nav-link text-secondary"><i class="fa-solid fa-paper-plane d-block"></i><small>RSVP</small></a>
      </div>
    </nav>

    <!-- ================= HOME HERO ================= -->
    <section id="home" class="hero-section text-center text-white d-flex align-items-center justify-content-center">
      <div class="hero-overlay"></div>
      <div class="hero-text p-4">
        <p class="text-uppercase tracking-widest text-gold mb-1">Mengarungi Bahtera Rumah Tangga</p>
        <h1 class="font-serif display-2">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
        <div class="floral-divider" aria-hidden="true"><span></span><i class="fa-solid fa-heart"></i><span></span></div>
        <p class="lead font-italic mt-2">{{ $u->kutipan ?: '"Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup..."' }}</p>
        <p class="verse-reference">QS. Ar-Rum: 21</p>
        <div class="mt-4">
          <span class="badge bg-gold px-3 py-2 fs-6"><i class="fa-regular fa-calendar me-2"></i>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</span>
        </div>
      </div>
    </section>

    <section id="music" class="music-section text-center">
      <div class="container">
        <div class="music-card">
          <div class="music-disc" aria-hidden="true"><i class="fa-solid fa-music"></i></div>
          <div class="music-details">
            <p class="eyebrow mb-1">A little soundtrack for our day</p>
            <h2 class="font-serif section-title mb-1">Musik Pengiring</h2>
            <p class="text-muted mb-3">{{ $u->musik ? 'Musik pilihan mempelai' : 'Musik pengiring tema' }}</p>
            <button class="btn btn-outline-gold rounded-pill px-4" type="button" onclick="toggleAudio()">
              <i class="fa-solid fa-play me-2" aria-hidden="true"></i>Putar / Jeda Musik
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= MEMPELAI / COUPLE ================= -->
    <section id="couple" class="py-5 bg-white text-center">
      <div class="container">
        <h2 class="font-serif text-gold section-title">Pasangan Mempelai</h2>
        <p class="text-muted mb-5">Dengan memohon rahmat dan ridho Allah SWT, kami bermaksud menyelenggarakan pernikahan putra-putri kami:</p>
        
        <div class="row align-items-center gy-4">
          <!-- Mempelai Pria -->
          <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4 rounded-4 profile-card">
              <div class="avatar-wrapper mx-auto mb-3">
                @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="Foto {{ $u->nama_pria }}" class="img-fluid avatar-img">@else<img src="{{ $aset('asset/netral-1.svg') }}" alt="Ornamen sakura mempelai pria" class="img-fluid avatar-img">@endif
              </div>
              <h3 class="font-serif text-dark mb-1">{{ $u->nama_pria }}</h3>
              @if($u->ortu_pria)<p class="small text-muted mb-3">{{ $u->ortu_pria }}</p>@endif
              <div>
                <a href="https://instagram.com" target="_blank" class="btn btn-outline-dark btn-sm rounded-circle"><i class="fa-brands fa-instagram"></i></a>
              </div>
            </div>
          </div>

          <!-- Separator -->
          <div class="col-md-2 my-3">
            <h1 class="font-cursive text-gold display-3">&</h1>
          </div>

          <!-- Mempelai Wanita -->
          <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4 rounded-4 profile-card">
              <div class="avatar-wrapper mx-auto mb-3">
                @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="Foto {{ $u->nama_wanita }}" class="img-fluid avatar-img">@else<img src="{{ $aset('asset/netral-2.svg') }}" alt="Ornamen sakura mempelai wanita" class="img-fluid avatar-img">@endif
              </div>
              <h3 class="font-serif text-dark mb-1">{{ $u->nama_wanita }}</h3>
              @if($u->ortu_wanita)<p class="small text-muted mb-3">{{ $u->ortu_wanita }}</p>@endif
              <div>
                <a href="https://instagram.com" target="_blank" class="btn btn-outline-dark btn-sm rounded-circle"><i class="fa-brands fa-instagram"></i></a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= ACARA & COUNTDOWN ================= -->
    <section id="event" class="py-5 bg-light-cream text-center">
      <div class="container">
        <h2 class="font-serif text-gold section-title">Jadwal Acara</h2>
        <p class="text-muted mb-4">Insya Allah rangkaian acara akan dilaksanakan pada:</p>
        <p class="event-date"><i class="fa-regular fa-calendar me-2" aria-hidden="true"></i>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>

        <!-- Countdown Timer -->
        <div class="row justify-content-center mb-5">
          <div class="col-11 col-md-8">
            <div class="countdown-wrapper d-flex justify-content-around p-3 rounded-4 shadow-sm bg-white">
              <div><span id="days" class="display-6 fw-bold text-gold">00</span><p class="small m-0 text-muted">Hari</p></div>
              <div class="vr"></div>
              <div><span id="hours" class="display-6 fw-bold text-gold">00</span><p class="small m-0 text-muted">Jam</p></div>
              <div class="vr"></div>
              <div><span id="minutes" class="display-6 fw-bold text-gold">00</span><p class="small m-0 text-muted">Menit</p></div>
              <div class="vr"></div>
              <div><span id="seconds" class="display-6 fw-bold text-gold">00</span><p class="small m-0 text-muted">Detik</p></div>
            </div>
          </div>
        </div>

        <div class="row g-4 justify-content-center">
          <div class="col-md-5">
            <div class="card h-100 border-0 shadow-sm rounded-4 p-4 event-card">
              <i class="fa-solid fa-ring text-gold fs-1 mb-3"></i>
              <h3 class="font-serif text-dark">{{ $u->judul_acara }}</h3>
              <p class="text-muted"><i class="fa-regular fa-clock me-1"></i> {{ substr($u->jam_mulai,0,5) }} WIB - {{ $u->jam_selesai ? substr($u->jam_selesai,0,5) . ' WIB' : 'Selesai' }}</p>
              <p class="fw-bold mb-1">{{ $u->nama_tempat }}</p>
              <p class="small text-muted">{{ $u->alamat_tempat }}</p>
              <div class="d-flex flex-wrap justify-content-center gap-2 mt-auto">
                @if($u->link_maps)<a href="{{ $u->link_maps }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-gold rounded-pill btn-sm"><i class="fa-solid fa-map-location-dot me-1"></i> Buka Google Maps</a>@endif
                <a href="{{ $kalender }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-gold rounded-pill btn-sm"><i class="fa-regular fa-calendar me-1"></i> Simpan tanggal</a>
              </div>
            </div>
          </div>
          @foreach($u->acara as $a)
          <div class="col-md-5">
            <div class="card h-100 border-0 shadow-sm rounded-4 p-4 event-card">
              <i class="fa-solid fa-champagne-glasses text-gold fs-1 mb-3"></i>
              <h3 class="font-serif text-dark">{{ $a->nama_acara }}</h3>
              <p class="text-muted"><i class="fa-regular fa-calendar me-1"></i> {{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
              <p class="text-muted"><i class="fa-regular fa-clock me-1"></i> {{ substr($a->jam_mulai,0,5) }} WIB{{ $a->jam_selesai ? ' - ' . substr($a->jam_selesai,0,5) . ' WIB' : ' - Selesai' }}</p>
              <p class="fw-bold mb-1">{{ $a->lokasi }}</p>
              <p class="small text-muted">{{ $a->alamat }}</p>
              @if($a->link_maps)<a href="{{ $a->link_maps }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-gold rounded-pill btn-sm mt-auto"><i class="fa-solid fa-map-location-dot me-1"></i> Buka Google Maps</a>@endif
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- ================= GALERI FOTO ================= -->
    <section id="gallery" class="py-5 bg-white text-center">
      <div class="container">
        <h2 class="font-serif text-gold section-title">Galeri Bahagia</h2>
        <p class="text-muted mb-4">Momen-momen indah perjalanan cinta kami.</p>

        <div class="row g-3">
          @if($u->galeri->isNotEmpty())
            @foreach($u->galeri as $f)
            <div class="col-6 col-md-4"><img src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" class="img-fluid rounded-3 shadow-sm gallery-img" loading="lazy"></div>
            @endforeach
          @else
            @for($i = 1; $i <= 6; $i++)
            <div class="col-6 col-md-4"><img src="{{ $aset('asset/netral-' . $i . '.svg') }}" alt="Ornamen sakura {{ $i }}" class="img-fluid rounded-3 shadow-sm gallery-img" loading="lazy"></div>
            @endfor
          @endif
        </div>
      </div>
    </section>

    <!-- ================= KADO DIGITAL / AMPLOP ================= -->
    @if($u->rekening->isNotEmpty())
    <section id="amplop-digital" class="py-5 bg-light-cream text-center">
      <div class="container">
        <h2 class="font-serif text-gold section-title">Amplop Digital</h2>
        <p class="text-muted mb-4">Doa restu Anda merupakan hadiah terindah. Namun jika ingin memberi hadiah fisik/cashless, Anda dapat menyatukannya di bawah ini:</p>

        <div class="row justify-content-center g-4">
          @foreach($u->rekening as $r)
          <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
              <i class="fa-solid fa-credit-card fs-1 text-gold mb-2"></i>
              <h5 class="fw-bold text-dark">{{ $r->nama_bank }}</h5>
              <p class="mb-1 text-muted fs-5 fw-bold" id="norek-{{ $loop->index }}">{{ $r->nomor_rekening }}</p>
              <p class="small text-muted">a.n. {{ $r->atas_nama }}</p>
              <button class="btn btn-outline-gold rounded-pill btn-sm mx-auto" onclick="copyToClipboard('norek-{{ $loop->index }}', 'No. Rekening {{ $r->nama_bank }}')">
                <i class="fa-regular fa-copy me-1"></i> Salin No. Rekening
              </button>
            </div>
          </div>
          @endforeach
        </div>
        @if($bisaIsi)
        <div class="row justify-content-center mt-4"><div class="col-md-8">
          <details><summary>Sudah kirim? Konfirmasi di sini</summary>
          <form class="card border-0 shadow-sm p-4 rounded-4 bg-white text-start mt-3" method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
            @csrf @include('partials.hp')
            <div class="mb-3"><label class="form-label fw-bold" for="ampRek">Ke rekening</label>
            <select class="form-select rounded-3" id="ampRek" name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label fw-bold" for="ampNominal">Nominal (Rp)</label>
            <input class="form-control rounded-3" id="ampNominal" name="nominal" type="number" min="1000" step="1000" required></div>
            <div class="mb-3"><label class="form-label fw-bold" for="ampPesan">Pesan <span class="text-muted">(opsional)</span></label>
            <input class="form-control rounded-3" id="ampPesan" name="pesan" maxlength="255"></div>
            <button class="btn btn-gold w-100 rounded-pill py-2 shadow-sm">Kirim Konfirmasi</button>
          </form></details>
        </div></div>
        @endif
      </div>
    </section>

    @endif

    <!-- ================= RSVP & UCAPAN ================= -->
    <section id="rsvp" class="py-5 bg-white">
      <div class="container">
        <div class="text-center mb-4">
          <h2 class="font-serif text-gold section-title">Konfirmasi Kehadiran & Ucapan</h2>
          <p class="text-muted">Berikan doa restu dan konfirmasi kehadiran Anda di bawah ini.</p>
        </div>

        <div class="row justify-content-center">
          <div class="col-md-8">
            <!-- Form RSVP -->
            @if($tamu)<form id="rsvp-form" class="card border-0 shadow-sm p-4 rounded-4 bg-light" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
              @csrf @include('partials.hp')
              <div class="mb-3">
                <label for="input-nama" class="form-label fw-bold">Nama Lengkap</label>
                <input type="text" class="form-control rounded-3" id="input-nama" value="{{ $tamu->nama_tamu }}" readonly>
              </div>
              
              <div class="mb-3">
                <label for="input-kehadiran" class="form-label fw-bold">Konfirmasi Kehadiran</label>
                <select class="form-select rounded-3" id="input-kehadiran" name="status_kehadiran" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select>
              </div>

              <div class="mb-3">
                <label for="input-ucapan" class="form-label fw-bold">Ucapan & Doa Restu</label>
                <textarea class="form-control rounded-3" id="input-ucapan" name="isi_ucapan" rows="3" maxlength="350" placeholder="Tuliskan ucapan & doa hangat...">{{ old('isi_ucapan') }}</textarea>
              </div>

              <div class="mb-3">
                <label for="input-jumlah" class="form-label fw-bold">Jumlah Orang</label>
                <input type="number" class="form-control rounded-3" id="input-jumlah" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required>
              </div>
              <button type="submit" class="btn btn-gold w-100 rounded-pill py-2 shadow-sm" @disabled(!$bisaIsi)>
                <i class="fa-solid fa-paper-plane me-1"></i> {{ $bisaIsi ? 'Kirim Ucapan' : 'Contoh — tidak dikirim' }}
              </button>
              @if($tamu->rsvp)<p class="small text-muted mt-2 mb-0">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
            </form>@endif

            <!-- List Ucapan / Buku Tamu -->
            <div class="mt-5">
              <h4 class="font-serif text-dark mb-3"><i class="fa-regular fa-comments text-gold me-2"></i>Buku Tamu (<span id="guestbook-count">{{ $u->ucapan->count() }}</span>)</h4>
              <div id="guestbook-list" class="guestbook-scroll vstack gap-3">
                @forelse($u->ucapan as $c)
                <div class="p-3 bg-light rounded-3 border-start border-4 border-gold">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong class="text-dark">{{ $c->nama_pengirim }}</strong>
                    <span class="badge bg-secondary">{{ $c->tanggal_kirim->diffForHumans() }}</span>
                  </div>
                  <p class="small text-muted m-0">"{{ $c->isi_ucapan }}"</p>
                </div>
                @empty
                <p class="small text-muted">Jadilah yang pertama memberi ucapan.</p>
                @endforelse
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= FOOTER ================= -->
    <footer class="py-4 text-center bg-dark text-white-50 pb-5 mb-4">
      <div class="container">
        <h3 class="font-serif text-gold mb-2">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h3>
        <p class="small mb-2">Terima kasih atas doa & dukungan Anda.</p>
        <p class="small mb-2"><a class="text-white-50" href="{{ route('beranda') }}" target="_blank" rel="noopener">Dibuat dengan NESATECH</a></p>
        <p class="small m-0 text-secondary">&copy; 2026 Crafted with ❤️ for Web Development Assignment.</p>
      </div>
    </footer>

  </div>

  <!-- Toast Notification -->
  <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
    <div id="toast-notif" class="toast align-items-center text-bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body" id="toast-message">
          Pesan notifikasi
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
  </div>

  <!-- Bootstrap 5 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Custom JS Script -->
  <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
  <script src="{{ $aset('undangan.js') }}?v=20261213b"></script>
</body>
</html>