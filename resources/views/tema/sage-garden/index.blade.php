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
    $aset = fn ($f) => asset('desain/sage-garden/asli/' . $f);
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
    <link rel="stylesheet" href="{{ $aset('bootstrap-5.3.8-dist/css/bootstrap.min.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ $aset('style.css') }}?v=20261213-asli">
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

<body data-bs-spy="scroll" data-bs-target="#navbarNav" data-bs-offset="120" tabindex="0">

    <script src="{{ $aset('bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ $aset('script.js') }}?v=20261213-asli"></script>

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

    <!-- COVER SECTION -->
    <section id="cover-section" class="cover-section d-flex align-items-center justify-content-center text-center"@if($u->foto_sampul) style="background-image:linear-gradient(rgba(0,0,0,0.5),rgba(0,0,0,0.5)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}')"@endif>
        <div class="container py-5 reveal-element">
            <div class="cover-card p-4 p-md-5 mx-auto shadow-lg">
                <p class="text-uppercase tracking-widest text-muted small mb-2">The Wedding Of</p>
                <h1 class="display-4 fw-bold font-heading text-sage mb-3">{{ $u->nama_pria }} dan {{ $u->nama_wanita }}</h1>
                <p class="mb-4 text-secondary">Kepada Yth. Bapak/Ibu/Saudara/i/Penonton,</p>
                <div id="guest-box" class="guest-name-box mb-4 py-2 px-3 rounded bg-light border shadow-sm">
                    <h5 id="guest-name" class="fw-bold mb-0 text-dark">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</h5>
                </div>
                <p class="small text-muted mb-4">Tanpa mengurangi rasa hormat, kami mengundang Anda untuk hadir di acara pernikahan kami.</p>
                <button id="open-invitation" class="btn btn-sage px-5 py-3 rounded-pill shadow-lg">
                    <i class="bi bi-envelope-open-heart me-2"></i> Buka Undangan
                </button>
            </div>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <div id="main-content" class="d-none">

        <!-- NAVBAR -->
        <nav class="navbar navbar-expand-lg fixed-top shadow-sm py-3">
            <div class="container">
                <a class="navbar-brand font-heading fw-bold fs-3" href="#hero">{{ $inisialP }} &amp; {{ $inisialW }}</a>
                <button class="navbar-toggler border-0 shadow-none text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                    <ul class="navbar-nav align-items-center">
                        <li class="nav-item"><a class="nav-link custom-nav-link" href="#hero">Beranda</a></li>
                        <li class="nav-item"><a class="nav-link custom-nav-link" href="#couple">Mempelai</a></li>
                        <li class="nav-item"><a class="nav-link custom-nav-link" href="#events">Acara & Rundown</a></li>
                        <li class="nav-item"><a class="nav-link custom-nav-link" href="#gallery">Galeri</a></li>
                        <li class="nav-item"><a class="nav-link custom-nav-link" href="#rsvp">RSVP</a></li>
                        <li class="nav-item"><a class="nav-link custom-nav-link" href="#gift">Amplop Digital</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- HERO SECTION -->
        <header id="hero" class="hero-section text-center d-flex align-items-center justify-content-center"@if($u->foto_sampul) style="background-image:linear-gradient(rgba(0,0,0,0.45),rgba(0,0,0,0.45)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}')"@endif>
            <div class="container text-white hero-content reveal-element">
                <p class="text-uppercase tracking-widest mb-2 text-gold">The Wedding Of</p>
                <h1 class="display-3 font-heading fw-bold mb-3">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
                <p class="lead mb-4 fw-medium">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>

                <div class="row justify-content-center countdown-container g-2 g-md-3 mb-4">
                    <div class="col-3 col-md-2">
                        <div class="countdown-card p-3 rounded-4 shadow-sm">
                            <span id="days" class="d-block fs-2 fw-bold text-sage">00</span>
                            <small class="text-uppercase fw-semibold text-dark fs-7">Hari</small>
                        </div>
                    </div>
                    <div class="col-3 col-md-2">
                        <div class="countdown-card p-3 rounded-4 shadow-sm">
                            <span id="hours" class="d-block fs-2 fw-bold text-sage">00</span>
                            <small class="text-uppercase fw-semibold text-dark fs-7">Jam</small>
                        </div>
                    </div>
                    <div class="col-3 col-md-2">
                        <div class="countdown-card p-3 rounded-4 shadow-sm">
                            <span id="minutes" class="d-block fs-2 fw-bold text-sage">00</span>
                            <small class="text-uppercase fw-semibold text-dark fs-7">Menit</small>
                        </div>
                    </div>
                    <div class="col-3 col-md-2">
                        <div class="countdown-card p-3 rounded-4 shadow-sm">
                            <span id="seconds" class="d-block fs-2 fw-bold text-sage">00</span>
                            <small class="text-uppercase fw-semibold text-dark fs-7">Detik</small>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <section id="couple" class="py-5 bg-light">
            <div class="container py-4">
                <div class="text-center mb-5 reveal-element">
                    <span class="text-sage text-uppercase tracking-widest small fw-semibold">Assalamu'alaikum Wr. Wb.</span>
                    <h2 class="font-heading fw-bold mt-2">Mempelai Bahagia</h2>
                    <p class="text-muted">{{ $u->kutipan ?: 'Maha suci Allah SWT yang telah menciptakan makhluk-Nya berpasang-pasangan.' }}</p>
                </div>

                <div class="row justify-content-center align-items-center g-4">
                    <div class="col-lg-5 text-center reveal-element">
                        <div class="card border-0 shadow-sm p-4 h-100 rounded-4 hover-card">
                            <div class="couple-img-wrapper mb-3 mx-auto shadow">
                                @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" class="img-fluid rounded-circle">@else<span class="inisial">{{ $inisialP }}</span>@endif
                            </div>
                            <h3 class="font-heading fw-bold text-sage">{{ $u->nama_pria }}</h3>
                            @if($u->ortu_pria)<p class="text-muted small mb-2">{{ $u->ortu_pria }}</p>@endif
                        </div>
                    </div>
                    <div class="col-lg-2 text-center my-3 my-lg-0 reveal-element">
                        <h1 class="font-heading text-sage fw-bold display-4 heart-pulse">&</h1>
                    </div>

                    <div class="col-lg-5 text-center reveal-element">
                        <div class="card border-0 shadow-sm p-4 h-100 rounded-4 hover-card">
                            <div class="couple-img-wrapper mb-3 mx-auto shadow">
                                @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" class="img-fluid rounded-circle">@else<span class="inisial">{{ $inisialW }}</span>@endif
                            </div>
                            <h3 class="font-heading fw-bold text-sage">{{ $u->nama_wanita }}</h3>
                            @if($u->ortu_wanita)<p class="text-muted small mb-2">{{ $u->ortu_wanita }}</p>@endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- EVENTS & RUNDOWN TIMELINE SECTION -->
        <section id="events" class="py-5">
            <div class="container py-4">
                <div class="text-center mb-5 reveal-element">
                    <span class="text-sage text-uppercase tracking-widest small fw-semibold">Rangkaian Acara</span>
                    <h2 class="font-heading fw-bold mt-2">Waktu & Lokasi Utama</h2>
                    <p class="text-muted">Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i/Penonton berkenan hadir.</p>
                </div>

                <div class="row g-4 justify-content-center mb-5">
                    <div class="col-md-5 reveal-element">
                        <div class="card border-0 shadow-sm p-4 rounded-4 text-center h-100 border-top border-sage border-4 hover-card">
                            <div class="mb-3 text-sage fs-1"><i class="bi bi-people"></i></div>
                            <h3 class="font-heading fw-bold mb-3">{{ $u->judul_acara }}</h3>
                            <p class="text-muted mb-2"><i class="bi bi-calendar-event me-2 text-sage"></i> {{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
                            <p class="text-muted mb-3"><i class="bi bi-clock me-2 text-sage"></i> Pukul {{ $jamAcara }}</p>
                            <p class="text-dark small mb-4"><strong>{{ $u->nama_tempat }}</strong><br>{{ $u->alamat_tempat }}</p>
                            <div class="mt-auto d-flex flex-wrap gap-2 justify-content-center">@if($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http','https'], true))<a href="{{ $u->link_maps }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-sage rounded-pill"><i class="bi bi-geo-alt-fill me-2"></i> Petunjuk Lokasi</a>@endif<a href="{{ $kalender }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-sage rounded-pill"><i class="bi bi-calendar-plus me-2"></i> Simpan Tanggal</a></div>
                        </div>
                    </div>
                    @foreach($u->acara as $a)
                    <div class="col-md-5 reveal-element">
                        <div class="card border-0 shadow-sm p-4 rounded-4 text-center h-100 border-top border-sage border-4 hover-card">
                            <div class="mb-3 text-sage fs-1"><i class="bi bi-people"></i></div>
                            <h3 class="font-heading fw-bold mb-3">{{ $a->nama_acara }}</h3>
                            <p class="text-muted mb-2"><i class="bi bi-calendar-event me-2 text-sage"></i> {{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
                            <p class="text-muted mb-3"><i class="bi bi-clock me-2 text-sage"></i> Pukul {{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' – '.substr($a->jam_selesai,0,5) : ' – selesai' }} WIB</p>
                            <p class="text-dark small mb-4"><strong>{{ $a->lokasi }}</strong><br>{{ $a->alamat }}</p>
                            @if($a->link_maps)<a href="{{ $a->link_maps }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-sage rounded-pill mt-auto"><i class="bi bi-geo-alt-fill me-2"></i> Petunjuk Lokasi</a>@endif
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- RUNDOWN TIMELINE -->
                <div class="row justify-content-center mt-5 reveal-element">
                    <div class="col-lg-8">
                        <div class="text-center mb-4">
                            <h3 class="font-heading fw-bold text-sage">Rundown Acara (Timeline)</h3>
                        </div>
                        <div class="timeline">
                            <div class="timeline-item">
                                <div class="timeline-badge"><i class="bi bi-clock"></i></div>
                                <div class="timeline-content shadow-sm">
                                    <div class="timeline-time">07.30 - 08.00 WIB</div>
                                    <h5 class="fw-bold text-sage mb-1">Persiapan & Penyambutan Tamu VIP</h5>
                                    <p class="text-muted small mb-0">Keluarga besar kedua mempelai tiba di lokasi gedung acara.</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-badge"><i class="bi bi-heart-fill"></i></div>
                                <div class="timeline-content shadow-sm">
                                    <div class="timeline-time">08.00 - 09.30 WIB</div>
                                    <h5 class="fw-bold text-sage mb-1">Prosesi Akad Nikah</h5>
                                    <p class="text-muted small mb-0">Ijab kabul, penyerahan mahar, dan doa bersama.</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-badge"><i class="bi bi-camera-fill"></i></div>
                                <div class="timeline-content shadow-sm">
                                    <div class="timeline-time">10.00 - 11.00 WIB</div>
                                    <h5 class="fw-bold text-sage mb-1">Kirab Pengantin & Sesi Foto Keluarga</h5>
                                    <p class="text-muted small mb-0">Kedua mempelai memasuki pelaminan dan sesi foto bersama keluarga.</p>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="timeline-badge"><i class="bi bi-cup-hot-fill"></i></div>
                                <div class="timeline-content shadow-sm">
                                    <div class="timeline-time">11.00 - 14.00 WIB</div>
                                    <h5 class="fw-bold text-sage mb-1">Resepsi & Ramah Tamah</h5>
                                    <p class="text-muted small mb-0">Pemberian ucapan selamat dari tamu undangan dan jamuan makan.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- GALLERY SECTION -->
        <section id="gallery" class="py-5 bg-light">
            <div class="container py-4">
                <div class="text-center mb-5 reveal-element">
                    <span class="text-sage text-uppercase tracking-widest small fw-semibold">Momen Kebahagiaan</span>
                    <h2 class="font-heading fw-bold mt-2">Galeri Foto</h2>
                    <p class="text-muted">Potret kebersamaan perjalanan kisah kami.</p>
                </div>
                <div class="row g-3">
                    @forelse($u->galeri as $f)
                    <div class="col-md-4 col-6 reveal-element">
                        <div class="gallery-card rounded-4 overflow-hidden shadow-sm">
                            <img src="{{ route('undangan.foto', [$u, $f]) }}" class="img-fluid gallery-img w-100" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy">
                        </div>
                    </div>
                    @empty
                    @foreach(['❦','✦','❧','✦','❦','❧'] as $orn)
                    <div class="col-md-4 col-6 reveal-element">
                        <div class="gallery-card rounded-4 overflow-hidden shadow-sm">
                            <div class="gallery-placeholder" aria-hidden="true">{{ $orn }}</div>
                        </div>
                    </div>
                    @endforeach
                    @endforelse
                </div>
            </div>
        </section>

        <!-- RSVP SECTION -->
        <section id="rsvp" class="py-5">
            <div class="container py-4">
                <div class="text-center mb-5 reveal-element">
                    <span class="text-sage text-uppercase tracking-widest small fw-semibold">Konfirmasi Kehadiran</span>
                    <h2 class="font-heading fw-bold mt-2">RSVP & Ucapan</h2>
                    <p class="text-muted">Berikan doa restu serta konfirmasi kehadiran Anda.</p>
                </div>
                <div class="row justify-content-center">
                    <div class="col-lg-7 reveal-element">
                        <div class="card border-0 shadow-sm p-4 rounded-4">
                            <form id="rsvp-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                                @csrf @include('partials.hp')
                                <div class="mb-3">
                                    <label for="name" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="name" value="{{ $tamu?->nama_tamu }}" readonly placeholder="Masukkan nama Anda">
                                </div>
                                <div class="mb-3">
                                    <label for="status" class="form-label">Konfirmasi Kehadiran</label>
                                    <select class="form-select" id="status" name="status_kehadiran" required>
                                        @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="jumlah" class="form-label">Jumlah Orang</label>
                                    <input type="number" class="form-control mb-3" id="jumlah" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required>
                                </div>
                                <div class="mb-3">
                                    <label for="message" class="form-label">Ucapan & Doa</label>
                                    <textarea class="form-control" id="message" name="isi_ucapan" rows="4" maxlength="350" placeholder="Tuliskan ucapan atau doa untuk kedua mempelai...">{{ old('isi_ucapan') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-sage w-100 py-2 rounded-pill shadow-sm" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim Ucapan' : 'Contoh — tidak dikirim' }}</button>
                                <p data-pesan role="alert"></p>
                            </form>
                            <div id="wishes">
                                @forelse($u->ucapan as $c)
                                <div class="wish"><b>{{ $c->nama_pengirim }}</b> <small>· {{ $c->tanggal_kirim->diffForHumans() }}</small><p class="mb-0">{{ $c->isi_ucapan }}</p></div>
                                @empty
                                <p class="text-muted text-center mt-3 mb-0">Belum ada ucapan. Jadilah yang pertama!</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- GIFT SECTION -->
        @if($u->rekening->isNotEmpty())
        <section id="gift" class="py-5 bg-light">
            <div class="container py-4 text-center reveal-element">
                <span class="text-sage text-uppercase tracking-widest small fw-semibold">Tanda Kasih</span>
                <h2 class="font-heading fw-bold mt-2">Amplop Digital</h2>
                <p class="text-muted mb-5">Doa restu Anda merupakan karunia terindah bagi kami. Namun jika Anda ingin memberikan tanda kasih, dapat melalui:</p>

                <div class="row justify-content-center g-4">
                    @foreach($u->rekening as $r)
                    <div class="col-md-4 reveal-element">
                        <div class="card border-0 shadow-sm p-4 rounded-4 h-100 hover-card">
                            <h4 class="font-heading fw-bold text-sage mb-3">{{ $r->nama_bank }}</h4>
                            <p class="text-muted small mb-1">No. Rekening:</p>
                            <h5 class="fw-bold text-dark mb-3">{{ $r->nomor_rekening }}</h5>
                            <p class="text-muted small mb-3">a.n. {{ $r->atas_nama }}</p>
                            <button type="button" class="btn btn-outline-sage btn-sm rounded-pill copy-btn" data-clipboard="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">
                                <i class="bi bi-clipboard me-1"></i> Salin No. Rekening
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>
                <div class="row justify-content-center"><div class="col-lg-7">@if($bisaIsi)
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
<button class="btn btn-sage w-100 py-2 rounded-pill shadow-sm" type="submit">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
</details>
@endif</div></div>
            </div>
        </section>
        @endif

        <!-- FOOTER -->
        <footer class="bg-dark text-white text-center py-4">
            <div class="container">
                <h2 class="font-heading fw-bold text-sage mb-2">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h2>
                <p class="small text-white-50 mb-3">Terima kasih atas doa dan kehadiran Bapak/Ibu/Saudara/i/Penonton sekalian.
                </p>
                <p class="small text-white-50 mb-0"><a href="{{ route('beranda') }}" target="_blank" rel="noopener" class="text-white-50 text-decoration-none">Dibuat dengan NESATECH</a></p>
            </div>
        </footer>

        <!-- AUDIO CONTROL -->
        <button id="audio-control" class="btn btn-sage rounded-circle shadow floating-audio-btn" title="Putar/Hentikan Musik">
            <i id="audio-icon" class="bi bi-music-note-beamed"></i>
        </button>
        <audio id="bg-music" loop preload="none">
            <source src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('assets/audio/backsound.mp3') }}" type="audio/mpeg">
        </audio>

    </div>
</body>

</html>