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
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1f1209">
    <title>{{ $u->pasangan() }} — Undangan Pernikahan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Great+Vibes&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('desain/burgundy-silk/asli/style.css') }}?v=20261213">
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
.monogram-wrap{position:relative;display:block;width:fit-content;margin:0 auto}
.monogram-wrap .monogram{margin-bottom:0}
.monogram-inisial{position:absolute;inset:22% 14%;display:grid;place-items:center;border-radius:50%;background:rgba(26,15,7,.94);color:#f3dcaa;font-family:'Great Vibes',cursive;font-size:clamp(22px,6vw,38px);line-height:1}
.opening .monogram-wrap{margin-bottom:12px}
.closing .monogram-wrap{margin-bottom:22px}
.nesa-amplop{max-width:520px;margin:34px auto 0;text-align:left}
.nesa-amplop label{color:#7a5a34}
.nesa-amplop input,.nesa-amplop select{color:#2e1a0c;border-bottom-color:#c9a86a}
.nesa-amplop button{width:100%;padding:13px;border:1px solid #8a6a3a;background:transparent;color:#5a3418;letter-spacing:2px;text-transform:uppercase;font-size:11px;cursor:pointer}
</style>
<script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
</head>
<body class="lock mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">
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


    <div class="progress" id="progress"></div>
    <canvas id="petals" aria-hidden="true"></canvas>

    <!-- ============ COVER ============ -->
    <div class="opening" id="opening">
        <div class="ring r1"></div>
        <div class="ring r2"></div>
        <img class="cover-flower cf-tl" src="{{ asset('desain/burgundy-silk/asli/assets/flower-burgundy.svg') }}" alt="">
        <img class="cover-flower cf-br" src="{{ asset('desain/burgundy-silk/asli/assets/flower-white.svg') }}" alt="">
        <img class="cover-silk" src="{{ asset('desain/burgundy-silk/asli/assets/silk-burgundy.svg') }}" alt="">
        <div class="cover-inner">
            <span class="monogram-wrap"><img class="monogram" src="{{ asset('desain/burgundy-silk/asli/assets/monogram.svg') }}" alt=""><span class="monogram-inisial">{{ $inisialWanita }} &amp; {{ $inisialPria }}</span></span>
            <p class="eyebrow">THE WEDDING OF</p>
            <h1>
                <span class="n">{{ $u->nama_wanita }}</span>
                <span class="amp">&amp;</span>
                <span class="n">{{ $u->nama_pria }}</span>
            </h1>
            <p class="opening-date">{{ $u->tanggal_acara->translatedFormat('d · m · Y') }}</p>

            <div class="guest-box">
                <p>Kepada Yth. Bapak/Ibu/Saudara/i</p>
                <h3 id="guestName">{{ $namaTamu }}</h3>
                <small>Mohon maaf apabila ada kesalahan penulisan nama/gelar</small>
            </div>

            <button class="gold-btn filled" id="openInvitation">
                <span>✉</span> Buka Undangan
            </button>
        </div>
    </div>

    <!-- ============ HERO ============ -->
    <header class="hero section" id="home">
        <div class="hero-bg" id="heroBg"></div>
        <div class="hero-glow"></div>
        <div class="frame"></div>
        <img class="flower hero-fl-l" src="{{ asset('desain/burgundy-silk/asli/assets/flower-burgundy.svg') }}" alt="">
        <img class="flower hero-fl-r" src="{{ asset('desain/burgundy-silk/asli/assets/flower-white.svg') }}" alt="">
        <img class="hero-silk" src="{{ asset('desain/burgundy-silk/asli/assets/silk-burgundy.svg') }}" alt="">

        <div class="hero-content">
            <p class="eyebrow reveal">UNDANGAN PERNIKAHAN</p>
            <h2 class="reveal d1">
                <span class="n">{{ $u->nama_wanita }}</span>
                <span class="amp">&amp;</span>
                <span class="n">{{ $u->nama_pria }}</span>
            </h2>
            <div class="ornament reveal d2"><i></i><b>✦</b><i></i></div>
            <p class="hero-date reveal d2">{{ strtoupper($u->tanggal_acara->translatedFormat('l · d F Y')) }}</p>
            <p class="hero-place reveal d3">{{ $u->nama_tempat }}</p>
        </div>

        <div class="scroll-cue"><i></i>SCROLL</div>
    </header>

    <main>

        <!-- ============ INTRO ============ -->
        <section class="cream section" id="intro">
            <div class="container narrow">
                <p class="eyebrow dark reveal">DENGAN PENUH CINTA</p>
                <h2 class="script reveal d1">Kami Mengundang Anda</h2>
                <div class="ornament dark reveal d1"><i></i><b>✦</b><i></i></div>
                <p class="copy reveal d2">
                    Dengan penuh sukacita, kami mengundang Bapak/Ibu/Saudara/i
                    untuk hadir dan menjadi bagian dari hari bahagia kami.
                </p>
                <p class="quote reveal d3">
                    {{ $u->kutipan ?: '“Cinta bukan hanya tentang menemukan seseorang untuk hidup bersama, tetapi tentang menemukan seseorang yang membuat hidup terasa lebih berarti.”' }}
                </p>
            </div>
            <img class="silk-bottom" src="{{ asset('desain/burgundy-silk/asli/assets/silk-burgundy.svg') }}" alt="">
        </section>

        <!-- ============ COUPLE ============ -->
        <section class="wine section" id="couple">
            <div class="container">
                <p class="eyebrow reveal">PASANGAN PENGANTIN</p>
                <h2 class="script reveal d1">Mempelai</h2>

                <div class="couple-grid">
                    <article class="person reveal from-left">
                        <div class="portrait">
                            <div class="ph"><span>{{ $inisialWanita }}</span></div>@if($u->foto_wanita)<img src="{{ route('undangan.media', [$u, 'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" loading="lazy">@endif
                        </div>
                        <h3>{{ $u->nama_wanita }}</h3>
                        <p class="role">PENGANTIN WANITA</p>
                        @if($u->ortu_wanita)<p class="parents">{{ $u->ortu_wanita }}</p>@endif
                    </article>

                    <div class="amp-big reveal">&amp;</div>

                    <article class="person reveal from-right">
                        <div class="portrait">
                            <div class="ph"><span>{{ $inisialPria }}</span></div>@if($u->foto_pria)<img src="{{ route('undangan.media', [$u, 'foto_pria']) }}" alt="{{ $u->nama_pria }}" loading="lazy">@endif
                        </div>
                        <h3>{{ $u->nama_pria }}</h3>
                        <p class="role">PENGANTIN PRIA</p>
                        @if($u->ortu_pria)<p class="parents">{{ $u->ortu_pria }}</p>@endif
                    </article>
                </div>
            </div>
        </section>

        <!-- ============ SAVE THE DATE + COUNTDOWN ============ -->
        <section class="date-section section" id="date">
            <img class="flower flower-r" src="{{ asset('desain/burgundy-silk/asli/assets/flower-burgundy.svg') }}" alt="">
            <img class="flower flower-l" src="{{ asset('desain/burgundy-silk/asli/assets/flower-white.svg') }}" alt="">
            <div class="container narrow">
                <p class="eyebrow reveal">SAVE THE DATE</p>
                <h2 class="big reveal d1">{{ $u->tanggal_acara->translatedFormat('l') }}</h2>

                <div class="date reveal d1">
                    <strong>{{ $u->tanggal_acara->format('d') }}</strong>
                    <div>
                        <span>{{ strtoupper($u->tanggal_acara->translatedFormat('F')) }}</span>
                        <b>{{ $u->tanggal_acara->format('Y') }}</b>
                    </div>
                </div>

                <div class="count reveal d2">
                    <div><strong id="days">00</strong><span>HARI</span></div>
                    <div><strong id="hours">00</strong><span>JAM</span></div>
                    <div><strong id="minutes">00</strong><span>MENIT</span></div>
                    <div><strong id="seconds">00</strong><span>DETIK</span></div>
                </div>

                <p class="copy reveal d3">
                    Satu hari, satu janji, dan satu kisah yang akan kami mulai bersama.
                </p>

                <button class="gold-btn reveal d3" id="addCalendar">＋ Simpan ke Kalender</button>
            </div>
        </section>

        <!-- ============ EVENTS ============ -->
        <section class="cream section" id="events">
            <div class="container">
                <p class="eyebrow dark reveal">WEDDING EVENT</p>
                <h2 class="script small reveal d1">Waktu &amp; Tempat</h2>

                <img class="envelope reveal d1" src="{{ asset('desain/burgundy-silk/asli/assets/envelope.svg') }}" alt="Amplop undangan">

                <div class="event-grid">
                    <article class="event-card reveal from-left">
                        <div class="ev-icon">💍</div>
                        <h3>{{ $u->judul_acara }}</h3>
                        <p class="ev-day">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
                        <p class="ev-time">{{ $jamAcara }}</p>
                        <p class="ev-note">{{ $u->nama_tempat }}</p>
                    </article>
                    @foreach($u->acara as $a)
                    <article class="event-card reveal from-right">
                        <div class="ev-icon">🥂</div>
                        <h3>{{ $a->nama_acara }}</h3>
                        <p class="ev-day">{{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
                        <p class="ev-time">{{ substr($a->jam_mulai, 0, 5) }}{{ $a->jam_selesai ? ' – ' . substr($a->jam_selesai, 0, 5) : ' – selesai' }} WIB</p>
                        <p class="ev-note">{{ $a->lokasi }}</p>
                    </article>
                    @endforeach
                </div>

                <div class="venue-box reveal d1">
                    <h3 class="venue">{{ $u->nama_tempat }}</h3>
                    <p class="muted">{{ $u->alamat_tempat }}</p>
                    <div class="btn-row">
                        <a class="gold-btn dark" target="_blank" rel="noopener"
                           href="{{ $petaUrl }}">Lihat Lokasi</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ TIMELINE ============ -->
        <section class="wine section" id="rundown">
            <div class="container">
                <p class="eyebrow reveal">WEDDING DAY</p>
                <h2 class="script reveal d1">Rangkaian Acara</h2>

                <div class="timeline">
                    <div class="item reveal"><b>{{ $mulai->copy()->subHour()->format('H.i') }}</b><i></i><div><h3>Kedatangan Tamu</h3><p>Para tamu dipersilakan hadir dan menikmati suasana acara.</p></div></div>
                    <div class="item reveal"><b>{{ $mulai->copy()->subMinutes(30)->format('H.i') }}</b><i></i><div><h3>Registrasi</h3><p>Registrasi dan penerimaan tamu undangan.</p></div></div>
                    <div class="item reveal"><b>{{ $mulai->format('H.i') }}</b><i></i><div><h3>{{ $u->judul_acara }}</h3><p>Prosesi sakral pernikahan {{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}.</p></div></div>
                    @foreach($u->acara as $a)
                    <div class="item reveal"><b>{{ str_replace(':', '.', substr($a->jam_mulai, 0, 5)) }}</b><i></i><div><h3>{{ $a->nama_acara }}</h3><p>{{ $a->lokasi }}</p></div></div>
                    @endforeach
                    <div class="item reveal"><b>{{ $selesai->format('H.i') }}</b><i></i><div><h3>Penutupan</h3><p>Terima kasih telah menjadi bagian dari hari kami.</p></div></div>
                </div>
            </div>
            <img class="silk-bottom" src="{{ asset('desain/burgundy-silk/asli/assets/silk-burgundy.svg') }}" alt="">
        </section>

        <!-- ============ GALLERY ============ -->
        <section class="cream section tall" id="gallery">
            <div class="container">
                <p class="eyebrow dark reveal">OUR MOMENTS</p>
                <h2 class="script small reveal d1">Galeri Kami</h2>

                <div class="gallery">
                    @forelse($u->galeri as $f)
                    <figure class="g g{{ ($loop->index % 6) + 1 }} reveal"><div class="ph"><span>✿</span></div><img src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy" onerror="this.remove()"></figure>
                    @empty
                    @foreach(['✿','♡','✦','♡','✿','✦'] as $simbol)
                    <figure class="g g{{ $loop->iteration }} reveal{{ $loop->index % 3 ? ' d' . ($loop->index % 3) : '' }}"><div class="ph"><span>{{ $simbol }}</span></div></figure>
                    @endforeach
                    @endforelse
                </div>
            </div>
        </section>

        <!-- ============ DRESS CODE ============ -->
        <section class="wine section" id="dress">
            <div class="container narrow">
                <p class="eyebrow reveal">DRESS CODE</p>
                <h2 class="script small reveal d1">Wedding Attire</h2>
                <p class="copy reveal d2">
                    Untuk menyelaraskan suasana perayaan, kami mengundang Anda
                    mengenakan warna bernuansa elegan berikut.
                </p>
                <div class="palette reveal d3">
                    <div><i class="c1"></i>Sogan</div>
                    <div><i class="c2"></i>Indigo</div>
                    <div><i class="c3"></i>Champagne</div>
                    <div><i class="c4"></i>Cream</div>
                </div>
            </div>
        </section>

        <!-- ============ GIFT ============ -->
        <section class="cream section" id="gift">
            <div class="container narrow">
                <p class="eyebrow dark reveal">WEDDING GIFT</p>
                <h2 class="script small reveal d1">Amplop Digital</h2>
                <p class="copy reveal d2">
                    Doa restu Anda adalah hadiah terindah bagi kami. Namun apabila
                    ingin memberikan tanda kasih, dapat melalui rekening berikut.
                </p>

                @if($u->rekening->isNotEmpty())
                <div class="cards">
                    @foreach($u->rekening as $r)
                    <div class="bank reveal {{ $loop->even ? 'from-right' : 'from-left' }}">
                        <small>{{ strtoupper($r->nama_bank) }}</small>
                        <strong id="acc{{ $loop->iteration }}">{{ $r->nomor_rekening }}</strong>
                        <p>a.n. {{ $r->atas_nama }}</p>
                        <button type="button" class="gold-btn dark mini" data-copy="acc{{ $loop->iteration }}">Salin Nomor</button>
                    </div>
                    @endforeach
                </div>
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
                @endif
            </div>
        </section>

        <!-- ============ RSVP + WISHES ============ -->
        <section class="wine section tall" id="rsvp-section">
            <div class="container narrow">
                <p class="eyebrow reveal">RSVP</p>
                <h2 class="script small reveal d1">Konfirmasi Kehadiran</h2>
                <p class="copy reveal d2">
                    Mohon konfirmasi agar kami dapat mempersiapkan acara
                    dengan sebaik-baiknya.
                </p>

                <form id="rsvp" class="reveal d2" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                    @csrf @include('partials.hp')
                    <label>Nama Lengkap
                        <input id="name" value="{{ $namaTamu }}" readonly autocomplete="name">
                    </label>
                    <label>Kehadiran
                        <select id="attendance" name="status_kehadiran" required>
                            <option value="hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'hadir')>Ya, saya akan hadir</option>
                            <option value="tidak_hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'tidak_hadir')>Maaf, saya tidak dapat hadir</option>
                            <option value="ragu" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'ragu')>Masih ragu</option>
                        </select>
                    </label>
                    <label>Jumlah Tamu
                        <select id="guests" name="jumlah_orang" required>
                            @for($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) == $i)>{{ $i }} Orang</option>@endfor
                        </select>
                    </label>
                    <label>Ucapan &amp; Doa
                        <textarea id="message" name="isi_ucapan" rows="4" maxlength="350" placeholder="Tulis ucapan...">{{ old('isi_ucapan') }}</textarea>
                    </label>
                    <button class="gold-btn filled" type="submit" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim Konfirmasi' : 'Contoh — tidak dikirim' }}</button>
                    <p data-pesan role="alert"></p>
                </form>

                <div class="wishes reveal">
                    <h3>Ucapan untuk Kami</h3>
                    <div id="wishList">
                    @forelse($u->ucapan as $c)
                    <div class="wish"><b>{{ $c->nama_pengirim }}</b><em>{{ $c->tanggal_kirim->diffForHumans() }}</em><p>{{ $c->isi_ucapan }}</p></div>
                    @empty
                    <p class="empty">Jadilah yang pertama memberi ucapan ♡</p>
                    @endforelse
                </div>
                </div>
            </div>
        </section>

        <!-- ============ CLOSING ============ -->
        <section class="closing section" id="closing">
            <img class="flower closing-fl-l" src="{{ asset('desain/burgundy-silk/asli/assets/flower-burgundy.svg') }}" alt="">
            <img class="flower closing-fl-r" src="{{ asset('desain/burgundy-silk/asli/assets/flower-white.svg') }}" alt="">
            <div class="container narrow">
                <span class="monogram-wrap small reveal"><img class="monogram" src="{{ asset('desain/burgundy-silk/asli/assets/monogram.svg') }}" alt=""><span class="monogram-inisial">{{ $inisialWanita }} &amp; {{ $inisialPria }}</span></span>
                <p class="quote light reveal d1">
                    Merupakan suatu kehormatan bagi kami apabila Anda dapat hadir
                    dan berbagi kebahagiaan bersama kami.
                </p>
                <h2 class="closing-names reveal d2">
                    <span class="n">{{ $u->nama_wanita }}</span>
                    <span class="amp">&amp;</span>
                    <span class="n">{{ $u->nama_pria }}</span>
                </h2>
                <p class="hero-date reveal d3">{{ $u->tanggal_acara->translatedFormat('d · m · Y') }}</p>
                <div class="ornament reveal d3"><i></i><b>✦</b><i></i></div>
                <small class="with-love reveal d3">WITH LOVE</small>
            </div>
        </section>

    </main>

    <nav class="dock" id="dock" aria-label="Navigasi">
        <a href="#home" title="Beranda">⌂</a>
        <a href="#couple" title="Mempelai">♡</a>
        <a href="#events" title="Acara">✦</a>
        <a href="#gallery" title="Galeri">❖</a>
        <a href="#rsvp-section" title="RSVP">✉</a>
    </nav>

    <button class="music" id="musicToggle" aria-label="Putar atau hentikan musik">♫</button>
    <audio id="musicAudio" loop preload="none" src="{{ $u->musik ? route('undangan.media', [$u, 'musik']) : asset('desain/burgundy-silk/asli/assets/lagu.mp3') }}"></audio>

    <div class="toast" id="toast" role="status"></div>
    <div class="lightbox" id="lightbox"><img alt=""></div>

    @php $nesaTema = ['groom' => $u->nama_pria, 'bride' => $u->nama_wanita, 'weddingDate' => $mulai->toIso8601String(), 'endDate' => $selesai->toIso8601String(), 'venue' => $u->nama_tempat . ', ' . $u->alamat_tempat]; @endphp
<script>window.NESA_TEMA = {!! json_encode($nesaTema) !!};</script>
    <script src="{{ asset('desain/burgundy-silk/asli/script.js') }}?v=20261213"></script>
</body>
</html>
