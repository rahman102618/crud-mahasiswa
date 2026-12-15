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
  <meta name="theme-color" content="#1269AB">
  <title>☁ {{ $u->pasangan() }} ☁ — Love Among The Clouds</title>
  <link rel="stylesheet" href="{{ asset('desain/awan-biru/asli/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('desain/awan-biru/asli/css/style.css') }}?v=20261213">
  <script defer src="{{ asset('desain/awan-biru/asli/bootstrap.bundle.min.js') }}"></script>
  @php $nesaTema = [
    'bride' => ['fullName' => $u->nama_wanita],
    'groom' => ['fullName' => $u->nama_pria],
    'venue' => ['name' => $u->nama_tempat, 'address' => $u->alamat_tempat,
        'mapQuery' => $u->nama_tempat . ', ' . $u->alamat_tempat, 'mapsUrl' => $petaUrl],
    'schedule' => collect([['title' => $u->judul_acara, 'start' => $mulai->toIso8601String(), 'end' => $selesai->toIso8601String()]])
        ->concat($u->acara->map(fn ($a) => ['title' => $a->nama_acara,
            'start' => \Illuminate\Support\Carbon::parse($a->tanggal->format('Y-m-d') . ' ' . substr($a->jam_mulai, 0, 5), 'Asia/Jakarta')->toIso8601String(),
            'end' => \Illuminate\Support\Carbon::parse($a->tanggal->format('Y-m-d') . ' ' . substr($a->jam_selesai ?: $a->jam_mulai, 0, 5), 'Asia/Jakarta')->toIso8601String()]))->values(),
    'music' => ['src' => $u->musik ? route('undangan.media', [$u, 'musik']) : asset('desain/awan-biru/asli/assets/music/wedding-song.mp3'), 'volume' => 0.5],
    'gallery' => $u->galeri->isNotEmpty()
        ? $u->galeri->map(fn ($f) => ['src' => route('undangan.foto', [$u, $f]), 'alt' => $f->keterangan ?: 'Foto ' . $u->pasangan(), 'caption' => $f->keterangan ?: 'Momen kami'])->values()
        : [
            ['src' => asset('desain/awan-biru/asli/assets/pics/sky-bg.jpg'), 'alt' => 'Langit biru', 'caption' => 'Where our forever begins'],
            ['src' => asset('desain/awan-biru/asli/assets/pics/clouds-2.webp'), 'alt' => 'Awan', 'caption' => 'Di antara bentang awan'],
            ['src' => asset('desain/awan-biru/asli/assets/pics/sky-bg.jpg'), 'alt' => 'Langit biru', 'caption' => 'Kita menemukan rumah'],
        ],
    'closing' => 'Kehadiranmu adalah bahagia yang melengkapi hari kami. Terima kasih untuk setiap doa dan cinta yang dititipkan.',
];
@endphp
<script>window.NESA_TEMA = {!! json_encode($nesaTema) !!};</script>
<script defer src="{{ asset('desain/awan-biru/asli/js/main.js') }}?v=20261213"></script>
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
.nesa-inisial{position:absolute;inset:0;display:grid;place-items:center;font-family:Georgia,serif;font-size:72px;color:#1269ab;text-shadow:0 2px 18px #fff}
.nesa-amplop{margin-top:16px;text-align:left}
.nesa-amplop label{display:block;margin-bottom:12px;font-size:.9rem}
.nesa-amplop input,.nesa-amplop select{display:block;width:100%;margin-top:4px;padding:8px 12px;border:1px solid #ced4da;border-radius:12px;background:#fff}
.nesa-amplop button{width:100%;padding:9px;border:0;border-radius:999px;background:#1269ab;color:#fff;font-weight:600}
</style>
<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-salin]');if(!b)return;navigator.clipboard&&navigator.clipboard.writeText(b.dataset.salin);b.textContent='Tersalin';setTimeout(function(){b.textContent='Salin nomor'},2000)});</script>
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

  <noscript>
    <div class="noscript-note">Aktifkan JavaScript untuk membuka undangan dan menikmati interaksinya.</div>
  </noscript>

  <!-- COVER -->
  <section id="cover" class="cover">
    <img class="cover-background" src="{{ asset('desain/awan-biru/asli/assets/pics/sky-bg.jpg') }}" alt="">
    <div class="cover-door door-left"></div>
    <div class="cover-door door-right"></div>
    <img class="cover-cloud cloud-left" src="{{ asset('desain/awan-biru/asli/assets/pics/clouds-2.webp') }}" alt="">
    <img class="cover-cloud cloud-right" src="{{ asset('desain/awan-biru/asli/assets/pics/clouds-2.webp') }}" alt="">
    <div class="cover-inner">
      <div class="cover-top">
        <span class="fine-label">THE WEDDING CELEBRATION</span>
        <span class="cover-edition">{{ strtoupper($u->nama_wanita) }} &amp; {{ strtoupper($u->nama_pria) }}</span>
      </div>
      <div class="cover-main">
        <div class="cover-portrait">
          <div class="portrait-border"></div>
          <img src="{{ $u->foto_sampul ? route('undangan.media', [$u, 'foto_sampul']) : asset('desain/awan-biru/asli/assets/pics/sky-bg.jpg') }}" alt="{{ $u->pasangan() }}" width="1024" height="1536" fetchpriority="high">
          <span class="orbit-label">TOGETHER IS A BEAUTIFUL PLACE TO BE</span>
        </div>
        <div class="cover-copy">
          <span class="ornament">☁</span>
          <p class="eyebrow">LOVE AMONG THE CLOUDS</p>
          <h1 id="coverTitle">
            <span>{{ $u->nama_wanita }}</span>
            <em>&</em>
            <span>{{ $u->nama_pria }}</span>
          </h1>
          <div class="cover-date" data-date="long"></div>
          <div class="guest-block">
            <p>Kepada Yth. Bapak/Ibu/Saudara/i</p>
            <strong id="coverGuest">{{ $namaTamu }}</strong>
          </div>
          <button id="openInvitation" class="button button-gold cover-cta-button" type="button">
            <span class="icon" data-icon="envelope"></span>Buka Undangan<span>↗</span>
          </button>
        </div>
      </div>
    </div>
  </section>

  <div id="petals" class="petal-layer"></div>

  <div id="invitationContent" inert>
    <div id="readingProgress" class="reading-progress"></div>

    <!-- NAVBAR -->
    <header class="site-header navbar fixed-top mx-auto mt-3 px-3 px-lg-4 rounded-pill shadow">
      <a href="#opening" class="navbar-brand wordmark m-0">{{ $u->nama_wanita }}<span>&amp;</span>{{ $u->nama_pria }}</a>
      <nav class="nav nav-pills d-none d-lg-flex small">
        <a class="nav-link" href="#couple">Mempelai</a>
        <a class="nav-link" href="#events">Acara</a>
        <a class="nav-link" href="#gallery">Galeri</a>
        <a class="nav-link" href="#gift">Hadiah & Doa</a>
      </nav>
    </header>

    <main>
      <!-- PEMBUKA + COUNTDOWN -->
      <section id="opening" class="top-section position-relative overflow-hidden section-anchor">
        <img class="top-bg" src="{{ asset('desain/awan-biru/asli/assets/pics/sky-bg.jpg') }}" alt="">
        <img class="top-cloud" src="{{ asset('desain/awan-biru/asli/assets/pics/clouds-2.webp') }}" alt="">
        <div class="container position-relative">
          <div class="row align-items-center justify-content-center g-4 g-md-5">
            <div class="col-7 col-sm-5 col-md-4 col-lg-3 reveal">
              <div class="top-photo overflow-hidden shadow">
                <img class="w-100 h-100 object-fit-cover" src="{{ $u->foto_sampul ? route('undangan.media', [$u, 'foto_sampul']) : asset('desain/awan-biru/asli/assets/pics/sky-bg.jpg') }}" alt="{{ $u->pasangan() }}" width="1024" height="1536">
              </div>
            </div>
            <div class="col-md-7 col-lg-6 text-center text-md-start reveal">
              <p class="eyebrow">THE WEDDING OF {{ strtoupper($u->nama_wanita) }} &amp; {{ strtoupper($u->nama_pria) }}</p>
              <h2 class="top-title display-5 mb-3">Di antara bentang awan,<br>kita <em>menemukan rumah.</em></h2>
              <p class="mb-3">{{ $u->kutipan ?: 'Menembus waktu dan jarak, cinta ini menemukan takdirnya di bawah langit yang sama. Kami mengundangmu merayakan awal perjalanan abadi kami.' }}</p>
              <time class="badge rounded-pill text-bg-light border fw-normal fs-6 text-primary" data-date="long"></time>
            </div>
          </div>

          <div class="row justify-content-center mt-4">
            <div class="col-lg-10 col-xl-9">
              <div class="countdown-card reveal d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 p-4 rounded-4 shadow text-white text-center text-md-start">
                <div>
                  <p class="eyebrow mb-1">EVERY SECOND BRINGS US CLOSER</p>
                  <p id="countdownMessage" class="small mb-2"></p><a class="btn btn-light btn-sm rounded-pill" href="{{ $kalender }}" target="_blank" rel="noopener noreferrer">Simpan tanggal</a>
                </div>
                <div class="countdown d-flex align-items-center gap-2">
                  <div class="text-center"><span id="days">—</span><small>HARI</small></div>
                  <b>:</b>
                  <div class="text-center"><span id="hours">—</span><small>JAM</small></div>
                  <b>:</b>
                  <div class="text-center"><span id="minutes">—</span><small>MENIT</small></div>
                  <b>:</b>
                  <div class="text-center"><span id="seconds">—</span><small>DETIK</small></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- MEMPELAI -->
      <section id="couple" class="py-5 section-anchor">
        <div class="container">
          <div class="text-center mb-4 reveal">
            <h2 class="fs-1">Yang berbahagia.</h2>
          </div>
          <div class="row g-3 align-items-center justify-content-center">
            <div class="col-md-5 col-lg-4 reveal">
              <article class="text-center">
                <div class="position-relative overflow-hidden rounded-4 shadow">
                  <div class="ratio" style="--bs-aspect-ratio: 62.5%">
                    <img class="object-fit-cover" src="{{ $u->foto_wanita ? route('undangan.media', [$u, 'foto_wanita']) : asset('desain/awan-biru/asli/assets/pics/clouds-2.webp') }}" alt="{{ $u->nama_wanita }}" loading="lazy" width="736" height="458">@unless($u->foto_wanita)<span class="nesa-inisial">{{ $inisialWanita }}</span>@endunless
                  </div>
                  <span class="badge rounded-pill text-bg-light position-absolute top-0 start-0 m-3">THE BRIDE</span>
                  <span class="handwritten position-absolute bottom-0 start-0 end-0 px-3 pb-2 pt-5 text-white">a gentle kind of love</span>
                </div>
                <p class="eyebrow mt-3 mb-0">MEMPELAI WANITA</p>
                <h3 class="mb-0" data-bind="bride.fullName"></h3>@if($u->ortu_wanita)<p class="small text-body-secondary mb-0">{{ $u->ortu_wanita }}</p>@endif
              </article>
            </div>
            <div class="col-md-auto text-center">
              <span class="couple-ampersand">&</span>
            </div>
            <div class="col-md-5 col-lg-4 reveal">
              <article class="text-center">
                <div class="position-relative overflow-hidden rounded-4 shadow">
                  <div class="ratio" style="--bs-aspect-ratio: 62.5%">
                    <img class="object-fit-cover" src="{{ $u->foto_pria ? route('undangan.media', [$u, 'foto_pria']) : asset('desain/awan-biru/asli/assets/pics/clouds-2.webp') }}" alt="{{ $u->nama_pria }}" loading="lazy" width="736" height="458">@unless($u->foto_pria)<span class="nesa-inisial">{{ $inisialPria }}</span>@endunless
                  </div>
                  <span class="badge rounded-pill text-bg-light position-absolute top-0 start-0 m-3">THE GROOM</span>
                  <span class="handwritten position-absolute bottom-0 start-0 end-0 px-3 pb-2 pt-5 text-white">my favorite place is you</span>
                </div>
                <p class="eyebrow mt-3 mb-0">MEMPELAI PRIA</p>
                <h3 class="mb-0" data-bind="groom.fullName"></h3>@if($u->ortu_pria)<p class="small text-body-secondary mb-0">{{ $u->ortu_pria }}</p>@endif
              </article>
            </div>
          </div>
        </div>
      </section>

      <!-- ACARA -->
      <section id="events" class="py-5 bg-body-secondary section-anchor">
        <div class="container">
          <div class="text-center mb-4 reveal">
            <h2 class="fs-1">Satu hari, <em>sejuta kenangan.</em></h2>
            <p class="mx-auto mb-0 small event-lead">Merupakan kebahagiaan bagi kami apabila kamu berkenan hadir dan memberikan doa restu.</p>
          </div>
          <article class="card event-card border-0 shadow overflow-hidden mx-auto reveal">
            <div class="row g-0">
              <div class="col-md-5 p-4 d-flex flex-column justify-content-center align-items-start">
                <p class="eyebrow mb-2">LOKASI ACARA</p>
                <h3 class="fs-2" data-bind="venue.name"></h3>
                <p class="small mb-3" data-bind="venue.address"></p>
                <ul id="eventSchedule" class="list-unstyled row g-2 w-100 mb-3"></ul>
                <a id="mapLink" class="btn btn-primary rounded-pill px-4" target="_blank" rel="noopener noreferrer">Buka Google Maps ↗</a>
              </div>
              <div class="col-md-7 order-md-first">
                <iframe id="eventMap" class="w-100 h-100 border-0" title="Peta lokasi acara" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
              </div>
            </div>
          </article>
        </div>
      </section>

      <!-- GALERI -->
      <section id="gallery" class="py-5 section-anchor">
        <div class="container">
          <div class="text-center mb-4 reveal">
            <h2 class="fs-1">Momen kecil, <em>cinta yang besar.</em></h2>
          </div>
          <div id="galleryGrid" class="gallery-grid row g-2 justify-content-center mx-auto"></div>
        </div>
      </section>

      <!-- HADIAH & UCAPAN -->
      <section id="gift" class="py-5 bg-body-secondary section-anchor">
        <div class="container">
          <div class="text-center mb-4 reveal">
            <h2 class="fs-1">Doamu, hadiah <em>terindah.</em></h2>
            <p class="mx-auto mb-0 small event-lead">Jika ingin berbagi tanda kasih, gunakan rekening di bawah ini, lalu titipkan doa untuk kami.</p>
          </div>
          <div class="gift-grid row g-4 justify-content-center mx-auto">
            <div class="col-sm-8 col-md-5 col-lg-4 reveal">
              @forelse($u->rekening as $r)
              <figure class="card border-0 shadow text-center p-3 mb-3">
                <figcaption>
                  <strong class="dana-title d-block">{{ strtoupper($r->nama_bank) }}</strong>
                  <small class="text-body-secondary">TANDA KASIH UNTUK MEMPELAI</small>
                </figcaption>
                <div class="dana-frame my-3 d-flex flex-column justify-content-center">
                  <strong class="fs-4" id="acc{{ $loop->iteration }}">{{ $r->nomor_rekening }}</strong>
                  <span class="small">a.n. {{ $r->atas_nama }}</span>
                </div>
                <button type="button" class="btn btn-primary rounded-pill" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin nomor</button>
              </figure>
              @empty
              <figure class="card border-0 shadow text-center p-3 mb-0">
                <figcaption><strong class="dana-title d-block">DOA RESTU</strong>
                <small class="text-body-secondary">KEHADIRANMU ADALAH HADIAH TERINDAH</small></figcaption>
              </figure>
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

            <div class="col-md-7 col-lg-8 reveal">
              <form id="wishForm" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                @csrf @include('partials.hp')
                <div class="mb-3">
                  <label class="form-label" for="wishName">Nama pengirim</label>
                  <input id="wishName" class="form-control" value="{{ $namaTamu }}" autocomplete="name" readonly>
                </div>
                <div class="row g-3 mb-3">
                  <div class="col-sm-7">
                    <label class="form-label" for="attendance">Kehadiran</label>
                    <select id="attendance" class="form-select" name="status_kehadiran" required>
                      <option value="hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'hadir')>Ya, saya akan hadir</option>
                      <option value="tidak_hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'tidak_hadir')>Maaf, belum bisa hadir</option>
                      <option value="ragu" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'ragu')>Masih ragu</option>
                    </select>
                  </div>
                  <div class="col-sm-5">
                    <label class="form-label" for="guestCount">Jumlah orang</label>
                    <select id="guestCount" class="form-select" name="jumlah_orang" required>
                      @for($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) == $i)>{{ $i }} orang</option>@endfor
                    </select>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label" for="wishText">Ucapan &amp; doa</label>
                  <textarea id="wishText" class="form-control" name="isi_ucapan" maxlength="350" rows="3" placeholder="Semoga kisah ini selalu dipenuhi cinta…">{{ old('isi_ucapan') }}</textarea>
                  <div class="form-text text-end"><span id="wishCounter">0 / 350</span></div>
                </div>
                <button class="btn btn-primary rounded-pill w-100" type="submit" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim konfirmasi ↗' : 'Contoh — tidak dikirim' }}</button>
                <p id="wishStatus" class="form-text mt-2 mb-0" data-pesan role="alert"></p>
              </form>

              <div class="d-flex justify-content-between small text-uppercase text-body-secondary mt-4 mb-2">
                <span>Ucapan dari tamu</span>
                <span id="wishCount">{{ $u->ucapan->count() }} ucapan</span>
              </div>
              <div id="wishList" class="wish-list overflow-y-auto">
                @forelse($u->ucapan as $c)
                <article class="card card-body border-0 bg-body-tertiary mb-2 py-2">
                  <div class="d-flex justify-content-between align-items-baseline gap-2"><strong>{{ $c->nama_pengirim }}</strong><time class="small text-body-secondary">{{ $c->tanggal_kirim->diffForHumans() }}</time></div>
                  <p class="small mb-0 mt-1">{{ $c->isi_ucapan }}</p>
                </article>
                @empty
                <p class="small text-body-secondary">Jadilah yang pertama memberi ucapan.</p>
                @endforelse
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>

    <!-- PENUTUP -->
    <footer class="site-footer text-bg-primary bg-gradient text-center py-5">
      <div class="container">
        <span class="ornament">☁</span>
        <h2 class="fs-1">Terima <em>kasih.</em></h2>
        <p class="mx-auto small" data-bind="closing"></p>
        <span class="footer-names d-block mb-3">{{ $u->nama_wanita }} <em>&amp;</em> {{ $u->nama_pria }}</span>
        <a class="small text-white-50" href="#opening">Kembali ke atas ↑</a>
      </div>
    </footer>

    <!-- NAVIGASI BAWAH (khusus HP) -->
    <nav class="bottom-nav nav nav-fill d-md-none">
      <a class="nav-link active" href="#opening"><span class="icon" data-icon="home"></span><span>Awal</span></a>
      <a class="nav-link" href="#couple"><span class="icon" data-icon="heart"></span><span>Mempelai</span></a>
      <a class="nav-link" href="#events"><span class="icon" data-icon="calendar"></span><span>Acara</span></a>
      <a class="nav-link" href="#gallery"><span class="icon" data-icon="image"></span><span>Galeri</span></a>
      <a class="nav-link" href="#gift"><span class="icon" data-icon="gift"></span><span>Hadiah</span></a>
    </nav>
  </div>

  <!-- AUDIO PLAYER -->
  <audio id="weddingMusic" preload="none" loop></audio>
  <div id="musicPlayer" class="player border shadow" hidden>
    <button id="musicControl" class="player-btn btn btn-primary rounded-circle p-0" type="button">▶</button>
    <div class="flex-grow-1 overflow-hidden">
      <strong class="player-title d-block text-truncate">Musik Undangan</strong>
      <div class="d-flex justify-content-between small text-body-secondary"><span>{{ $u->pasangan() }}</span><span id="playerTime">0:00</span></div>
      <div id="playerBar" class="progress mt-1">
        <div id="playerProgress" class="progress-bar"></div>
      </div>
    </div>
    <span class="player-wave"><i></i><i></i><i></i></span>
  </div>

  <div id="musicNotice" class="music-notice" hidden>
    <button id="dismissMusicNotice" class="notice-close" type="button">×</button>
    <strong>Musik undangan</strong>
    <p id="musicMessage"></p>
    <label class="text-link" for="localMusic">Pilih audio dari perangkat ↗</label>
    <input id="localMusic" type="file" accept="audio/*" class="visually-hidden">
  </div>

  <!-- MODAL GALERI -->
  <div id="galleryModal" class="modal fade gallery-modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <button type="button" class="gallery-close" data-bs-dismiss="modal">×</button>
        <img id="lightboxImage" alt="">
        <div class="lightbox-bar">
          <button id="previousPhoto" type="button">←</button>
          <p id="galleryCaption"></p>
          <button id="nextPhoto" type="button">→</button>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
