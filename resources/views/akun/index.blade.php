@extends('layouts.akun')
@section('judul', 'Akun Saya')
@section('akun')
<header class="akun-kepala">
    <div class="avatar avatar-besar">{{ $user->inisial() }}@if($user->foto_profil)<img src="{{ route('akun.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="Foto profil" data-avatar-img>@endif</div>
    <div class="akun-identitas">
        <h1>Halo, {{ \Illuminate\Support\Str::words($user->nama, 2, '') }}</h1>
        <p class="akun-email">{{ $user->email }}</p>
        @unless($user->emailTerverifikasi())<a class="akun-verifikasi" href="{{ route('otp.form') }}">Verifikasi email</a>@endunless
    </div>
</header>

@if($user->emailUnesa() && !$user->klaim && $situs['klaim_aktif'])
    <div class="banner-klaim">
        <div>
            <strong>Kamu bisa klaim 1 undangan gratis.</strong>
        </div>
        @if($user->emailTerverifikasi())
            <a class="tombol tombol-emas" href="{{ route('tema.index', ['klaim'=>1]) }}">Pilih tema gratis</a>
        @else
            <form method="post" action="{{ route('akun.verifikasi') }}">@csrf<button class="tombol tombol-garis">Kirim ulang verifikasi</button></form>
        @endif
    </div>
@endif

<div class="ringkas">
    <div><span>Pesanan</span><strong>{{ $pesanan->count() }}</strong></div>
    <div><span>Undangan terbit</span><strong>{{ $pesanan->filter(fn ($p) =>  $p->undangan?->aktifPublik())->count() }}</strong></div>
    <div><span>Tamu</span><strong>{{ $pesanan->sum(fn ($p) => $p->undangan?->tamu_count ?? 0) }}</strong></div>
    <div><span>Ucapan</span><strong>{{ $pesanan->sum(fn ($p) => $p->undangan?->ucapan_count ?? 0) }}</strong></div>
</div>

<div class="kepala-seksi kepala-kecil"><h2>Pesanan &amp; undangan</h2>@if($temaUtama)<a class="tautan-panah" href="{{ route('tema.index') }}">Pesan baru @ikon('plus')</a>@endif</div>

<div class="daftar-pesanan">
    @forelse($pesanan as $p)
        <article class="pesanan-kartu">
            <div class="pesanan-utama">
                <div class="pesanan-judul">
                    <h3>{{ $p->undangan ? $p->undangan->pasangan() : $p->template->nama_template }}</h3>
                    @include('partials.status', ['s' => $p->status])
                    @if($p->sumber === 'klaim_unesa')<span class="lencana lencana-emas">Gratis UNESA</span>@endif
                </div>
                <p class="mono">{{ $p->kode_pesanan }} · {{ $p->template->nama_template }} · {{ $p->created_at->translatedFormat('d M Y') }}</p>
            </div>
            <div class="pesanan-harga">
                @if($p->total_harga === 0)<strong>Gratis</strong>@else<strong>@rupiah($p->total_harga)</strong>@endif
                @if($p->diskon_persen && $p->total_harga)<del>@rupiah($p->harga_normal)</del>@endif
            </div>
            <div class="pesanan-aksi">
                @if($p->status === 'lunas')
                    <a class="tombol tombol-kecil" href="{{ route('editor', $p) }}">@ikon('surat') {{  $p->undangan ? 'Edit undangan' : 'Isi undangan' }}</a>
                    <a class="tombol tombol-kecil tombol-garis" href="{{ route('editor.portal', $p) }}">Portal Customer</a>
                    @if( $p->undangan?->aktifPublik())<a class="tombol tombol-kecil tombol-garis" href="{{ route('undangan.tampil', $p->undangan) }}" target="_blank">@ikon('luar') Buka</a>@endif
                @elseif($p->status === 'pending')
                    <a class="tombol tombol-kecil" href="{{ route('pesanan.show', $p) }}">@ikon('kartu') Bayar</a>
                @endif
                @include('partials.batal-pesanan', ['item' => $p])
                <a class="tombol tombol-kecil tombol-detail" href="{{ route('pesanan.show', [$p, 'detail' => 1]) }}">@ikon('mata') Detail @ikon('panah')</a>
            </div>
            @if($p->status === 'lunas')
                <details class="ulasan-kartu" id="ulasan-{{ $p->kode_pesanan }}" @if($errors->any()) open @endif>
                    <summary class="tombol tombol-kecil tombol-ulasan">
                        <span class="ulasan-bintang-mini" aria-hidden="true">★</span>
                        @if($p->review) Ulasanmu {{ $p->review->rating }}/5 · Ubah rating @else Beri ulasan @endif
                        <span class="ulasan-panah" aria-hidden="true">▾</span>
                    </summary>
                    @include('partials.form-ulasan', ['pesanan' => $p])
                </details>
            @endif
        </article>
    @empty
        <div class="kosong">
            <img src="{{ asset('img/logo.png') }}" alt="" width="44" height="56">
            <p>Belum ada pesanan.</p>
            <a class="tombol" href="{{ route('tema.index') }}">Pilih tema</a>
        </div>
    @endforelse
</div>
@endsection
