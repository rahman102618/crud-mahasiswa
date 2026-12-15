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
    $aset = fn ($f) => asset('desain/earthy-cream/asli/' . $f);
    $jam = fn ($j) => str_replace(':', '.', substr((string) $j, 0, 5));
    $mapsOk = $u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $u->pasangan() }}</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ $aset('style.css') }}">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
    <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
    <style>
    .bilah-contoh{position:fixed;inset:0 0 auto;z-index:3000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(92,64,51,.92);color:#fff;font-size:.84rem;font-family:system-ui,sans-serif;backdrop-filter:blur(8px)}
    .bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
    .bilah-contoh .bc-nama{opacity:.75}
    .bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#5C4033;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
    .bilah-contoh del{color:#b1392f;font-weight:500}
    .bilah-contoh .ikon{width:1.1em;height:1.1em;flex:none}
    .bilah-draft{background:#8a5a16}
    @@media (max-width:480px){.bilah-contoh .bc-nama{display:none}}
    .toast-nesa{position:fixed;left:50%;top:56px;transform:translateX(-50%);z-index:3100;background:#5C4033;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;font-family:system-ui,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
    .toast-nesa.toast-galat{background:#9d2c22}
    .hp{position:absolute !important;left:-10000px;width:1px;height:1px;overflow:hidden}
    
    .inisial-lingkaran{width:150px;height:150px;border-radius:50%;margin:0 auto 1rem;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#b76e79,#5C4033);color:#fff;font-family:'Great Vibes',cursive;font-size:4rem;box-shadow:0 .5rem 1rem rgba(0,0,0,.15)}
    .galeri-ornamen{height:100%;min-height:180px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--card-cream),#d9c3a5);color:var(--primary-brown);font-size:2.5rem}
    .mode-contoh:not(.mini) #navbar,.mode-pratinjau #navbar{top:44px}
    .konfirmasi-amplop{max-width:560px;margin:1.5rem auto 0;text-align:left}
    .konfirmasi-amplop summary{cursor:pointer;text-align:center;color:var(--primary-brown);font-weight:600;margin-bottom:1rem}

    </style>

</head>
<body data-bs-spy="scroll" data-bs-target="#navbar" data-bs-offset="80" class="mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">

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


    <!-- COVER / OPENING SECTION -->
    <section id="cover" class="cover-section d-flex align-items-center justify-content-center text-center"@if($u->foto_sampul) style="background-image:linear-gradient(rgba(92,64,51,.75),rgba(44,30,23,.85)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}')"@endif>
        <div class="container cover-content" data-aos="fade-up">
            <p class="text-uppercase tracking-widest cover-accent-text small mb-2">The Wedding Of</p>
            <h1 class="couple-names display-3 mb-3">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h1>
            <p class="mb-4 cover-accent-text">Kepada Yth. Bapak/Ibu/Saudara/i,</p>
            <div id="guest-box" class="guest-name-card mb-4 py-2 px-4 d-inline-block rounded-pill shadow-sm">
                <span id="guest-name" class="fw-bold fs-5 text-dark">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</span>
            </div>
            <p class="small cover-accent-text mb-4 px-3">Tanpa mengurangi rasa hormat, kami mengundang Anda untuk hadir di hari bahagia pernikahan kami.</p>
            <button id="open-invitation" class="btn btn-primary px-5 py-2 rounded-pill shadow-sm">
                <i class="fa-solid fa-envelope-open-text me-2"></i> Buka Undangan
            </button>
        </div>
    </section>

    <!-- MAIN INVITATION CONTENT (Hidden initially) -->
    <div id="main-content" class="d-none">
        
        <!-- NAVBAR -->
        <nav id="navbar" class="navbar navbar-expand-lg navbar-light bg-white/90 backdrop-blur fixed-top shadow-sm">
            <div class="container">
                <a class="navbar-brand font-script fs-4 fw-bold text-primary" href="#hero">{{ \Illuminate\Support\Str::substr($u->nama_wanita,0,1) }} &amp; {{ \Illuminate\Support\Str::substr($u->nama_pria,0,1) }}</a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                    <ul class="navbar-nav">
                        <li class="nav-item"><a class="nav-link" href="#hero">Beranda</a></li>
                        <li class="nav-item"><a class="nav-link" href="#couple">Mempelai</a></li>
                        <li class="nav-item"><a class="nav-link" href="#event">Acara</a></li>
                        <li class="nav-item"><a class="nav-link" href="#gallery">Galeri</a></li>
                        <li class="nav-item"><a class="nav-link" href="#rsvp">RSVP</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- HERO SECTION -->
        <header id="hero" class="hero-section d-flex align-items-center text-center text-white"@if($u->foto_sampul) style="background-image:linear-gradient(rgba(92,64,51,.65),rgba(44,30,23,.75)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}')"@endif>
            <div class="container py-5">
                <p class="text-uppercase tracking-widest mb-2">The Wedding Of</p>
                <h1 class="display-3 font-script mb-3">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h1>
                <p class="lead mb-4">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
                <!-- Countdown Timer -->
                <div id="countdown" class="row justify-content-center g-3 text-dark max-w-500 mx-auto">
                    <div class="col-3"><div class="p-2 bg-white rounded shadow-sm"><span id="days" class="d-block fw-bold fs-4">00</span><small class="text-muted">Hari</small></div></div>
                    <div class="col-3"><div class="p-2 bg-white rounded shadow-sm"><span id="hours" class="d-block fw-bold fs-4">00</span><small class="text-muted">Jam</small></div></div>
                    <div class="col-3"><div class="p-2 bg-white rounded shadow-sm"><span id="minutes" class="d-block fw-bold fs-4">00</span><small class="text-muted">Menit</small></div></div>
                    <div class="col-3"><div class="p-2 bg-white rounded shadow-sm"><span id="seconds" class="d-block fw-bold fs-4">00</span><small class="text-muted">Detik</small></div></div>
                </div>
            </div>
        </header>

        <!-- COUPLE SECTION -->
        <section id="couple" class="py-5 bg-light">
            <div class="container py-4">
                <div class="text-center mb-5">
                    <h2 class="font-script display-5 text-primary">Assalamu'alaikum Wr. Wb.</h2>
                    <p class="text-muted">{{ $u->kutipan ?: 'Maha suci Allah SWT yang telah menciptakan makhluk-Nya berpasang-pasangan.' }}</p>
                </div>
                <div class="row align-items-center justify-content-center text-center g-4">
                    <!-- Groom -->
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm p-4 rounded-4">
                            @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" class="rounded-circle mx-auto mb-3 object-fit-cover shadow" width="150" height="150" alt="{{ $u->nama_pria }}">@else<div class="inisial-lingkaran" aria-hidden="true">{{ \Illuminate\Support\Str::substr($u->nama_pria,0,1) }}</div>@endif
                            <h3 class="h4 fw-bold mb-1">{{ $u->nama_pria }}</h3>
                            @if($u->ortu_pria)<p class="text-muted small mb-0">{{ $u->ortu_pria }}</p>@endif
                        </div>
                    </div>
                    <div class="col-md-2 text-center">
                        <span class="font-script fs-1 text-primary">&</span>
                    </div>
                    <!-- Bride -->
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm p-4 rounded-4">
                            @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" class="rounded-circle mx-auto mb-3 object-fit-cover shadow" width="150" height="150" alt="{{ $u->nama_wanita }}">@else<div class="inisial-lingkaran" aria-hidden="true">{{ \Illuminate\Support\Str::substr($u->nama_wanita,0,1) }}</div>@endif
                            <h3 class="h4 fw-bold mb-1">{{ $u->nama_wanita }}</h3>
                            @if($u->ortu_wanita)<p class="text-muted small mb-0">{{ $u->ortu_wanita }}</p>@endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- EVENT TIMELINE SECTION -->
        <section id="event" class="py-5">
            <div class="container py-4">
                <div class="text-center mb-5">
                    <h2 class="font-script display-5 text-primary">Rangkaian Acara</h2>
                    <p class="text-muted">Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.</p>
                </div>
                
                <div class="row g-4 justify-content-center mb-5">
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm p-4 text-center rounded-4 h-100 border-top border-4 border-primary">
                            <div class="card-body">
                                <i class="fa-solid fa-ring fs-1 text-primary mb-3"></i>
                                <h3 class="h4 fw-bold mb-3">{{ $u->judul_acara }}</h3>
                                <p class="text-muted mb-2"><i class="fa-regular fa-calendar me-2"></i> {{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
                                <p class="text-muted mb-3"><i class="fa-regular fa-clock me-2"></i> {{ $jam($u->jam_mulai) }} WIB - {{ $u->jam_selesai ? $jam($u->jam_selesai) . ' WIB' : 'Selesai' }}</p>
                                <p class="small text-secondary mb-0">{{ $u->nama_tempat }}, {{ $u->alamat_tempat }}</p>
                            </div>
                        </div>
                    </div>
                    @foreach($u->acara as $a)
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm p-4 text-center rounded-4 h-100 border-top border-4 border-primary">
                            <div class="card-body">
                                <i class="fa-solid fa-champagne-glasses fs-1 text-primary mb-3"></i>
                                <h3 class="h4 fw-bold mb-3">{{ $a->nama_acara }}</h3>
                                <p class="text-muted mb-2"><i class="fa-regular fa-calendar me-2"></i> {{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
                                <p class="text-muted mb-3"><i class="fa-regular fa-clock me-2"></i> {{ $jam($a->jam_mulai) }} WIB{{ $a->jam_selesai ? ' - ' . $jam($a->jam_selesai) . ' WIB' : '' }}</p>
                                <p class="small text-secondary mb-0">{{ $a->lokasi }}, {{ $a->alamat }}</p>
                                @if($a->link_maps)<p class="mt-2"><a href="{{ $a->link_maps }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm rounded-pill px-4">Lihat Lokasi</a></p>@endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- EMBED GOOGLE MAPS -->
                <div class="row justify-content-center">
                    <div class="col-md-10">
                        <div class="card border-0 shadow-sm p-3 rounded-4">
                            <h4 class="h5 fw-bold text-center my-3 text-primary"><i class="fa-solid fa-map-location-dot me-2"></i>Lokasi Acara</h4>
                            <!-- Responsive Wrapper untuk iframe Google Maps -->
                            <div class="map-container rounded-3 overflow-hidden shadow-sm mb-3">
                                <iframe src="https://maps.google.com/maps?q={{ urlencode($u->nama_tempat . ', ' . $u->alamat_tempat) }}&output=embed" width="100%" height="380" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                            </div>
                            <div class="text-center mb-2">
                                @if($mapsOk)<a href="{{ $u->link_maps }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm rounded-pill px-4">@endif
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Buka di Google Maps App
                                @if($mapsOk)</a>@endif
                            <a href="{{ $kalender }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm rounded-pill px-4"><i class="fa-regular fa-calendar me-1"></i> Simpan Tanggal</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- GALLERY SECTION -->
        <section id="gallery" class="py-5 bg-light">
            <div class="container py-4">
                <div class="text-center mb-5">
                    <h2 class="font-script display-5 text-primary">Galeri Momen Bahagia</h2>
                    <p class="text-muted">Potret kebersamaan perjalanan cinta kami.</p>
                </div>
                <div class="row g-3 justify-content-center">
                    @forelse($u->galeri as $f)
                    <div class="col-md-4 col-12">
                        <img src="{{ route('undangan.foto', [$u, $f]) }}" class="w-100 rounded-3 shadow-sm gallery-img" loading="lazy" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}">
                    </div>
                    @empty
                    @for($i = 0; $i < 3; $i++)
                    <div class="col-md-4 col-12">
                        <div class="w-100 rounded-3 shadow-sm gallery-img galeri-ornamen" aria-hidden="true"><i class="fa-solid fa-leaf"></i></div>
                    </div>
                    @endfor
                    @endforelse
                </div>
            </div>
        </section>

        <!-- RSVP & DIGITAL GIFT SECTION -->
        <section id="rsvp" class="py-5">
            <div class="container py-4">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm p-4 p-md-5 rounded-4">
                            <h2 class="font-script display-5 text-primary text-center mb-3">RSVP & Ucapan</h2>
                            <p class="text-center text-muted mb-4">Silakan konfirmasi kehadiran Anda dan berikan doa restu.</p>
                            
                            <!-- RSVP Form -->
                            <form id="rsvp-form" class="mb-5" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                                @csrf @include('partials.hp')
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nama</label>
                                    <input type="text" id="rsvp-name" class="form-control" placeholder="Nama Anda" value="{{ $tamu?->nama_tamu ?? '' }}" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Konfirmasi Kehadiran</label>
                                    <select id="rsvp-status" name="status_kehadiran" class="form-select" required>
                                        @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Ucapan & Doa</label>
                                    <textarea id="rsvp-message" name="isi_ucapan" class="form-control" rows="3" maxlength="350" placeholder="Tulis ucapan dan doa restu...">{{ old('isi_ucapan') }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Jumlah Orang</label>
                                    <input type="number" name="jumlah_orang" class="form-control" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 rounded-pill" @disabled(!$bisaIsi)>Kirim Konfirmasi</button>
                                <p class="form-pesan" data-pesan role="alert"></p>
                            </form>

                            <!-- Message Feed List -->
                            <hr class="my-4">
                            <h4 class="h5 fw-bold mb-3">Daftar Ucapan Tamu</h4>
                            <div id="message-container" class="message-feed border rounded-3 p-3 bg-light">
                                @forelse($u->ucapan as $c)
                                <div class="mb-3 pb-2 border-bottom">
                                    <strong>{{ $c->nama_pengirim }}</strong> <span class="badge bg-secondary small ms-2">{{ $c->tanggal_kirim->diffForHumans() }}</span>
                                    <p class="small text-muted mb-0 mt-1">{{ $c->isi_ucapan }}</p>
                                </div>
                                @empty
                                <p class="small text-muted mb-0">Belum ada ucapan. Jadilah yang pertama.</p>
                                @endforelse
                            </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- DIGITAL ENVELOPE / GIFT -->
        @if($u->rekening->isNotEmpty())
        <section class="py-5 bg-light text-center">
            <div class="container">
                <h2 class="font-script display-5 text-primary mb-3">Kado Digital</h2>
                <p class="text-muted mb-4">Doa restu Anda merupakan karunia terindah bagi kami. Namun jika Anda ingin memberikan tanda kasih, dapat melalui:</p>
                <div class="row justify-content-center g-4">
                    @foreach($u->rekening as $r)
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm p-4 rounded-4">
                            <h4 class="h6 fw-bold text-uppercase text-secondary">{{ $r->nama_bank }}</h4>
                            <p class="fs-5 fw-bold text-dark my-2">{{ $r->nomor_rekening }}</p>
                            <p class="small text-muted mb-3">a.n. {{ $r->atas_nama }}</p>
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-4" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">
                                <i class="fa-regular fa-copy me-1"></i> Salin Nomor Rekening
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if($bisaIsi && $u->rekening->isNotEmpty())
                <details class="konfirmasi-amplop">
                    <summary>Sudah kirim? Konfirmasi di sini</summary>
                    <form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
                        @csrf @include('partials.hp')
                        <select name="id_rekening" class="form-select mb-2" required aria-label="Ke rekening">@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select>
                        <input type="number" name="nominal" class="form-control mb-2" min="1000" step="1000" placeholder="Nominal (Rp)" required>
                        <input name="pesan" class="form-control mb-2" maxlength="255" placeholder="Pesan (opsional)">
                        <button class="btn btn-primary w-100 rounded-pill">Kirim Konfirmasi</button>
                        <p class="form-pesan" data-pesan role="alert"></p>
                    </form>
                </details>
                @endif
            </div>
        </section>

        @endif

        <!-- FOOTER -->
        <footer class="py-4 text-center bg-white border-top">
            <div class="container">
                <p class="small text-muted mb-0">© {{ $u->tanggal_acara->format('Y') }} {{ $u->nama_wanita }} &amp; {{ $u->nama_pria }} Wedding.</p>
            </div>
        </footer>

    </div>

    <!-- AUDIO BACKSOUND -->
<audio id="backsound" loop>
    <source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('MusikWedding.mp3') }}" type="audio/mpeg">
    Browser Anda tidak mendukung elemen audio.
</audio>

    <!-- FLOATING MUSIC BUTTON -->
    <button id="music-toggle" class="btn btn-primary rounded-circle shadow-lg d-none">
        <i class="fa-solid fa-music"></i>
    </button>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="{{ $aset('script.js') }}"></script>
</body>
</html>