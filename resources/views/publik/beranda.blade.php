@extends('layouts.situs')
@section('judul', 'NESATECH')
@section('kelas-body', 'hal-beranda')
@section('isi')
@php
    $user = auth()->user();
    $aktif = $tema->firstWhere('status', 'aktif');
    $domain = $situs['klaim_domain'];
@endphp

{{-- HERO --}}
<section class="hero">
    <div class="hero-latar" aria-hidden="true">
        <span class="bulat bulat-1"></span><span class="bulat bulat-2"></span>
        <img class="hero-daun" src="{{ asset('img/logo.png') }}" alt="">
    </div>
    <div class="wadah hero-isi">
        <div class="hero-teks">
            @if((int) ($situs['diskon_persen'] ?? 0) > 0)
            <p class="chip chip-promo" data-muncul style="--i:0"><span class="titik-denyut"></span>Manfaatkan diskon {{ (int) $situs['diskon_persen'] }}%</p>
            @endif
            <h1 data-muncul style="--i:1">Kabar bahagia,<br><span class="hero-aksen">cukup satu tautan.</span></h1>
            <p class="hero-lead" data-muncul style="--i:2">Pilih tema, isi data acara, bagikan ke tamu.</p>
            <div class="hero-cta">
                <a class="tombol tombol-besar" data-muncul style="--i:3" href="#tema">Lihat tema @ikon('panah')</a>
                @if($situs['klaim_aktif'] && (!$user || $user->isAdmin() || $user->emailUnesa()))<a class="tombol tombol-besar tombol-garis" data-muncul style="--i:4" href="#klaim">@ikon('toga') Gratis untuk UNESA</a>@endif
            </div>
        </div>
        <div class="hero-visual" data-tilt data-reveal data-arah="visual" style="--i:2">
            <img class="hero-hp" src="{{ asset('img/hero-undangan.webp') }}" alt="Contoh undangan digital NESATECH di dua ponsel" width="1250" height="1180" fetchpriority="high">
        </div>
    </div>
</section>

{{-- MARQUEE --}}
<div class="pita" aria-hidden="true">
    <div class="pita-jalan">
        @foreach(range(1, 6) as $_)
            <span>Undangan Digital</span><span>RSVP &amp; ucapan</span><span>Galeri foto</span><span>Amplop digital</span><span>Hitung mundur acara</span><span>Peta lokasi</span><span>Pembayaran praktis</span><span>Revisi sepuasnya</span>
        @endforeach
    </div>
</div>

{{-- KLAIM UNESA --}}
@if($situs['klaim_aktif'] && (!$user || $user->isAdmin() || $user->emailUnesa()))
<section class="seksi" id="klaim">
    <div class="wadah">
        <div class="klaim klaim-ringkas">
            <div class="klaim-teks" data-muncul style="--i:0">
                <p class="label-kecil">Program mahasiswa</p>
                <h2>Mahasiswa UNESA?<br>Undanganmu <span class="gratis-teks">gratis.</span></h2>
                <p class="klaim-ringkas-info">Pilih satu tema yang tersedia, gratis selama 1 tahun.</p>
                <div class="klaim-aksi">
                    @guest
                        <a class="tombol tombol-emas tombol-besar" href="{{ route('daftar') }}">Daftar &amp; klaim @ikon('panah')</a>
                    @else
                        @if($user->isAdmin())
                            <a class="tombol tombol-emas" href="{{ route('admin.klaim.index') }}">Kelola klaim</a>
                        @elseif(!$user->emailUnesa())
                            <form method="post" action="{{ route('keluar') }}">@csrf <input type="hidden" name="tujuan" value="unesa"><button class="tombol tombol-emas">Masuk dengan akun UNESA</button></form>
                        @elseif($user->klaim)
                            <a class="tombol tombol-emas" href="{{ route('editor', $user->klaim->pesanan) }}">Buka undangan @ikon('panah')</a>
                        @else
                            <a class="tombol tombol-emas tombol-besar" href="{{ route('tema.index', ['klaim'=>1]) }}">@ikon('toga') Pilih tema gratis</a>
                        @endif
                    @endguest
                </div>
            </div>
            <div class="klaim-visual" data-muncul style="--i:1" aria-hidden="true">
                <img class="klaim-unesa" src="{{ asset('img/unesa-transparan.webp') }}" alt="UNESA" loading="lazy">
            </div>
        </div>
    </div>
</section>

@endif

{{-- TEMA --}}
<section class="seksi seksi-tema" id="tema">
    <div class="wadah">
        <div class="katalog-judul" data-reveal><h2>Pilihan Tema</h2></div>
        @include('publik._daftar-tema', ['tema' => $tema, 'beranda' => true])
    </div>
</section>

{{-- ULASAN --}}
<section class="seksi seksi-krem">
    <div class="wadah">
        <div class="kepala-seksi" data-reveal><div><p class="label-kecil">Ulasan</p><h2>Kata pelanggan.</h2></div></div>
        <div class="ulasan-layout">
        <div class="ulasan">
            @forelse($ulasan as $r)
                <figure class="ulasan-item" data-reveal style="--i:{{ $loop->index }}">
                    <div class="bintang" aria-label="{{ $r->rating }} dari 5">{{ str_repeat('★', $r->rating) }}<span>{{ str_repeat('★', 5 - $r->rating) }}</span></div>
                    <blockquote>{{ $r->komentar }}</blockquote>
                    <figcaption class="ulasan-orang">
                        <span class="avatar avatar-ulasan">{{ $r->pesanan->pengguna->inisial() }}@if($r->pesanan->pengguna->foto_profil)<img src="{{ route('review.avatar', $r) }}?v={{ $r->pesanan->pengguna->updated_at?->timestamp }}" loading="lazy" alt="" data-avatar-img>@endif</span>
                        <span><strong>{{ $r->pesanan->pengguna->nama }}</strong><small>Tema {{ $r->pesanan->template->nama_template }} · {{ $r->updated_at?->translatedFormat('d M Y') }}</small></span>
                    </figcaption>
                </figure>
            @empty
                <div class="ulasan-kosong">
                    <p><strong>Belum ada ulasan pelanggan.</strong></p>
                    <p class="teks-redup">Sudah pesan di NESATECH? Bagikan pengalamanmu dari halaman akun setelah pesananmu lunas.</p>
                    <a class="tautan-panah" href="{{ route('akun.index') }}">Beri ulasan @ikon('panah')</a>
                </div>
            @endforelse
        </div>
        <aside class="ulasan-fitur" data-reveal style="--i:1">
            <h3>Semua dalam satu undangan</h3>
            <ul>
                @foreach(['Aktif selama 1 tahun', 'Edit undangan kapan saja', 'Tautan personal untuk tamu', 'Pilih musik sendiri', 'Konfirmasi kehadiran & ucapan', 'Galeri foto dan peta lokasi'] as $fitur)
                    <li>@ikon('cek') <span>{{ $fitur }}</span></li>
                @endforeach
            </ul>
        </aside>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="seksi" id="hubungi">
    <div class="wadah">
        <div class="cta">
            <img class="cta-daun" src="{{ asset('img/logo.png') }}" alt="" aria-hidden="true">
            <h2 data-muncul style="--i:0">BINGUNG CARA PESAN??</h2>
            <p data-muncul style="--i:1">Hubungi di bawah ini, admin siap membantu!!</p>
            <div class="cta-aksi" data-muncul style="--i:2">
                <a class="tombol tombol-wa tombol-besar" href="{{ \App\Models\Pengaturan::waLink() }}" target="_blank" rel="noopener">@ikon('wa') WhatsApp</a>
            </div>
        </div>
    </div>
</section>
@endsection
