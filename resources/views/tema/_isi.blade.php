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
    $aset = fn ($f) => asset('desain/' . $temaSlug . '/' . $f);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <meta name="theme-color" content="{{ $warnaTema }}">
    <title>{{ $u->pasangan() }}</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?{{ $fontUrl }}&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ $aset('gaya.css') }}?v=20261207-2">
    <script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
    <script src="{{ $aset('undangan.js') }}?v=20261207-2" defer></script>
</head>
<body class="mode-{{ $mode }} tema-{{ $temaSlug }} {{ $mini ? 'mini' : '' }}">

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
    <div class="toast {{ $errors->any() ? 'toast-galat' : '' }}" role="status" data-toast>{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif

{{-- GERBANG / SAMPUL --}}
<section class="gerbang" data-gerbang>
    @if(!empty($videoLatar))<video class="video-latar" src="{{ $aset($videoLatar) }}" autoplay muted loop playsinline preload="metadata" aria-hidden="true"></video>@endif
    @if($ornamenA)<img class="bunga bunga-a" src="{{ $aset($ornamenA) }}" alt="">@endif
    @if($ornamenB)<img class="bunga bunga-b" src="{{ $aset($ornamenB) }}" alt="">@endif
    @if($ornamenB)<img class="bunga bunga-c" src="{{ $aset($ornamenB) }}" alt="">@endif
    @if($u->foto_sampul)<img class="foto-sampul" src="{{ route('undangan.media',[$u,'foto_sampul']) }}" alt="">@endif
    <div class="gerbang-isi">
        <p class="kecil">Undangan Pernikahan</p>
        <h1 class="nama-besar"><span>{{ $u->nama_pria }}</span><em>&amp;</em><span>{{ $u->nama_wanita }}</span></h1>
        <p class="tgl-garis"><span></span>{{ $u->tanggal_acara->translatedFormat('d . m . Y') }}<span></span></p>
        <div class="kepada">
            <small>Kepada Yth.</small>
            <strong>{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong>
            <small>di tempat</small>
        </div>
        <button type="button" class="tombol-buka" data-buka>@ikon('surat') Buka undangan</button>
    </div>
</section>

<div class="daun-jatuh" aria-hidden="true">@for($i = 0; $i < 14; $i++)<i style="--x:{{ ($i * 37) % 100 }}vw; --d:{{ 9 + ($i % 5) * 2 }}s; --t:{{ ($i * 1.3) }}s; --s:{{ 0.6 + ($i % 4) * 0.18 }}"></i>@endfor</div>

@if($u->musik && !$mini)
    <audio data-musik loop preload="none" src="{{ route('undangan.media',[$u,'musik']) }}"></audio>
    <button class="musik-kontrol" data-musik-toggle type="button" aria-label="Putar musik" hidden>♫</button>
@endif
<main class="isi" id="atas">
    {{-- PEMBUKA --}}
    <section class="pembuka">
        @if($ornamenA)<img class="bunga bunga-p1" src="{{ $aset($ornamenA) }}" alt="" aria-hidden="true">@endif
        @if($ornamenB)<img class="bunga bunga-p2" src="{{ $aset($ornamenB) }}" alt="" aria-hidden="true">@endif
        <p class="kecil" data-muncul>{{ $u->judul_acara }}</p>
        <h2 class="nama-besar" data-muncul><span>{{ $u->nama_pria }}</span><em>&amp;</em><span>{{ $u->nama_wanita }}</span></h2>
        <p class="hari" data-muncul>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
        <a class="gulir" href="#mempelai" aria-label="Gulir ke bawah"><span></span></a>
    </section>

    @if($u->kutipan)
        <section class="kutipan" data-muncul><span class="kutip-ikon">“</span><p>{{ $u->kutipan }}</p></section>
    @endif

    {{-- MEMPELAI --}}
    <section class="mempelai" id="mempelai">
        <p class="kecil" data-muncul>Mempelai</p>
        <div class="pasangan">
            <article class="orang" data-muncul>
                @if($u->foto_pria)<img class="foto-mempelai" src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" loading="lazy">@else<span class="inisial">{{ \Illuminate\Support\Str::substr($u->nama_pria, 0, 1) }}</span>@endif
                <h3>{{ $u->nama_pria }}</h3>
                @if($u->ortu_pria)<p>{{ $u->ortu_pria }}</p>@endif
            </article>
            <span class="dan" data-muncul>&amp;</span>
            <article class="orang" data-muncul>
                @if($u->foto_wanita)<img class="foto-mempelai" src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" loading="lazy">@else<span class="inisial">{{ \Illuminate\Support\Str::substr($u->nama_wanita, 0, 1) }}</span>@endif
                <h3>{{ $u->nama_wanita }}</h3>
                @if($u->ortu_wanita)<p>{{ $u->ortu_wanita }}</p>@endif
            </article>
        </div>
    </section>

    {{-- HITUNG MUNDUR + ACARA --}}
    <section class="acara" id="acara">
        <p class="kecil" data-muncul>Menuju hari bahagia</p>
        <div class="hitung" data-hitung-mundur="{{ $mulai->toIso8601String() }}" data-muncul>
            <div><b data-h>00</b><span>Hari</span></div>
            <div><b data-j>00</b><span>Jam</span></div>
            <div><b data-m>00</b><span>Menit</span></div>
            <div><b data-d>00</b><span>Detik</span></div>
        </div>
        <article class="kartu-acara" data-muncul>
            <h3>{{ $u->judul_acara }}</h3>
            <ul>
                <li>@ikon('kalender')<span>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</span></li>
                <li>@ikon('jam')<span>{{ substr($u->jam_mulai, 0, 5) }}{{ $u->jam_selesai ? ' – ' . substr($u->jam_selesai, 0, 5) : ' – selesai' }} WIB</span></li>
                <li>@ikon('lokasi')<span><strong>{{ $u->nama_tempat }}</strong><br>{{ $u->alamat_tempat }}</span></li>
            </ul>
            <div class="aksi-acara">
                @if($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true))
                    <a class="tombol-isi" href="{{ $u->link_maps }}" target="_blank" rel="noopener noreferrer">@ikon('lokasi') Buka peta</a>
                @endif
                <a class="tombol-garis" href="{{ $kalender }}" target="_blank" rel="noopener noreferrer">@ikon('kalender') Simpan tanggal</a>
            </div>
        </article>
        @foreach($u->acara as $a)
        <article class="kartu-acara" data-muncul><h3>{{ $a->nama_acara }}</h3><ul>
            <li>@ikon('kalender')<span>{{ $a->tanggal->translatedFormat('l, j F Y') }}</span></li>
            <li>@ikon('jam')<span>{{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' – '.substr($a->jam_selesai,0,5) : '' }} WIB</span></li>
            <li>@ikon('lokasi')<span><strong>{{ $a->lokasi }}</strong><br>{{ $a->alamat }}</span></li>
        </ul>@if($a->link_maps)<a class="tombol-buka" href="{{ $a->link_maps }}" target="_blank" rel="noopener noreferrer">Lihat Lokasi</a>@endif</article>
    @endforeach
    </section>

    {{-- GALERI --}}
    @if($u->galeri->isNotEmpty())
        <section class="galeri" id="galeri">
            <p class="kecil" data-muncul>Galeri</p>
            <div class="galeri-susun">
                @foreach($u->galeri as $f)
                    <figure data-muncul style="--i:{{ $loop->index }}"><img src="{{ route('undangan.foto', [$u, $f]) }}" loading="lazy" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}"></figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- RSVP --}}
    @if($tamu)
        <section class="rsvp" id="rsvp">
            <p class="kecil" data-muncul>Konfirmasi kehadiran</p>
            <h2 data-muncul>Hadir, {{ \Illuminate\Support\Str::words($tamu->nama_tamu, 2, '') }}?</h2>
            <form class="kartu-form" method="post" data-muncul
                  @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                @csrf @include('partials.hp')
                <div class="pilih-hadir">
                    @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)
                        <label><input type="radio" name="status_kehadiran" value="{{ $nilai }}" @checked(old('status_kehadiran', $tamu->rsvp?->status_kehadiran ?? 'hadir') === $nilai) required><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                <label class="bidang-u"><span>Jumlah orang</span>
                    <span class="stepper"><button type="button" data-kurang>−</button><input type="number" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu->rsvp?->jumlah_orang ?? 1)) }}" required><button type="button" data-tambah>+</button></span>
                </label>
                <label class="bidang-u"><span>Ucapan &amp; doa <em>(opsional)</em></span><textarea name="isi_ucapan" maxlength="350" rows="3" placeholder="Tulis ucapan…">{{ old('isi_ucapan') }}</textarea></label>
                <button class="tombol-isi tombol-lebar" @disabled(!$bisaIsi)>@ikon('kirim') {{ $bisaIsi ? 'Kirim konfirmasi' : 'Contoh — tidak dikirim' }}</button>
                <p class="form-pesan" data-pesan role="alert"></p>
                @if($tamu->rsvp)<p class="catatan-u">Terakhir: {{ \App\Models\Rsvp::LABEL[$tamu->rsvp->status_kehadiran] }}, {{ $tamu->rsvp->tanggal_konfirmasi->diffForHumans() }}</p>@endif
            </form>
        </section>
    @endif

    {{-- HADIAH --}}
    @if($u->rekening->isNotEmpty())
        <section class="hadiah" id="hadiah">
            <p class="kecil" data-muncul>Amplop digital</p>
            <p class="teks-tengah" data-muncul>Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
            <div class="rekening-daftar">
                @foreach($u->rekening as $r)
                    <article class="kartu-bank" data-muncul style="--i:{{ $loop->index }}">
                        <span class="chip-bank"></span>
                        <small>{{ $r->nama_bank }}</small>
                        <strong>{{ $r->nomor_rekening }}</strong>
                        <span>a.n. {{ $r->atas_nama }}</span>
                        <button type="button" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">@ikon('salin') Salin</button>
                    </article>
                @endforeach
            </div>
            @if($bisaIsi)
                <details class="konfirmasi-hadiah" data-muncul>
                    <summary>@ikon('hadiah') Sudah kirim? Konfirmasi di sini</summary>
                    <form class="kartu-form" method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
                        @csrf @include('partials.hp')
                        <label class="bidang-u"><span>Ke rekening</span><select name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></label>
                        <label class="bidang-u"><span>Nominal (Rp)</span><input type="number" name="nominal" min="1000" step="1000" required></label>
                        <label class="bidang-u"><span>Pesan <em>(opsional)</em></span><input name="pesan" maxlength="255"></label>
                        <button class="tombol-isi tombol-lebar">Kirim konfirmasi</button>
                        <p class="form-pesan" data-pesan role="alert"></p>
                    </form>
                </details>
            @endif
        </section>
    @endif

    {{-- UCAPAN --}}
    <section class="ucapan" id="ucapan">
        <p class="kecil" data-muncul>Ucapan &amp; doa</p>
        <div class="ucapan-daftar">
            @forelse($u->ucapan as $c)
                <article data-muncul style="--i:{{ min($loop->index, 6) }}">
                    <span class="av">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($c->nama_pengirim, 0, 1)) }}</span>
                    <div><strong>{{ $c->nama_pengirim }}</strong><time>{{ $c->tanggal_kirim->diffForHumans() }}</time><p>{{ $c->isi_ucapan }}</p></div>
                </article>
            @empty
                <p class="teks-tengah">Jadilah yang pertama memberi ucapan.</p>
            @endforelse
        </div>
    </section>

    <footer class="penutup">
        @if($ornamenA)<img class="bunga bunga-t" src="{{ $aset($ornamenA) }}" alt="" aria-hidden="true">@endif
        <p data-muncul>Merupakan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.</p>
        <h2 class="nama-besar kecil-nama" data-muncul><span>{{ $u->nama_pria }}</span><em>&amp;</em><span>{{ $u->nama_wanita }}</span></h2>
        <a class="dibuat" href="{{ route('beranda') }}" target="_blank" rel="noopener"><img src="{{ asset('img/logo.png') }}" alt="" width="14" height="18"> Dibuat dengan NESATECH</a>
    </footer>
</main>

<nav class="nav-bawah" aria-label="Navigasi undangan" data-nav-bawah>
    <a href="#atas" aria-label="Awal">@ikon('hati')</a>
    <a href="#mempelai" aria-label="Mempelai">@ikon('tamu')</a>
    <a href="#acara" aria-label="Acara">@ikon('kalender')</a>
    @if($u->galeri->isNotEmpty())<a href="#galeri" aria-label="Galeri">@ikon('foto')</a>@endif
    @if($tamu)<a href="#rsvp" aria-label="RSVP">@ikon('kirim')</a>@endif
    @if($u->rekening->isNotEmpty())<a href="#hadiah" aria-label="Hadiah">@ikon('hadiah')</a>@endif
</nav>
</body>
</html>
