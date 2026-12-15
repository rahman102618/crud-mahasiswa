@extends('layouts.akun')
@section('judul', 'Profil')
@section('akun')
<header class="kepala-seksi kepala-kecil"><div><p class="label-kecil">Akun</p><h1>Pengaturan</h1></div></header>

<section class="panel form">
    <h2>Foto Profil</h2>
    @if($user->foto_profil)<img class="foto-profil" src="{{ route('akun.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="Foto profil">@else<div class="foto-profil">{{ $user->inisial() }}</div>@endif
    <form method="post" enctype="multipart/form-data" action="{{ route('akun.avatar.simpan') }}" class="form-sebaris">@csrf<label class="pilih-file"><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" aria-label="Foto profil" required data-pilih-file><span class="pilih-file-tombol">Pilih File</span><span class="pilih-file-nama" data-nama-file>Belum ada file dipilih</span></label><button class="tombol">Ganti Foto</button></form>
    @if($user->foto_profil)<form method="post" action="{{ route('akun.avatar.hapus') }}">@csrf @method('DELETE')<button class="tombol tombol-garis">Hapus Foto</button></form>@endif
</section>
<div class="dua-panel">
    <form class="panel form" method="post" action="{{ route('akun.profil') }}" data-aman>
        @csrf @method('PUT') @include('partials.hp')
        <h2>Profil</h2>
        <label class="bidang"><span>Nama</span><input name="nama" maxlength="100" value="{{ old('nama', $user->nama) }}" required></label>
        <label class="bidang"><span>Email</span><input value="{{ $user->email }}" disabled></label>
        <label class="bidang"><span>WhatsApp</span><input type="tel" name="no_hp" maxlength="20" value="{{ old('no_hp', $user->no_hp) }}" placeholder="08xxxxxxxxxx"></label>
        <button class="tombol">Simpan profil</button>
        <p class="form-pesan" data-pesan role="alert"></p>
    </form>

    <form class="panel form" method="post" action="{{ route('akun.sandi') }}" data-aman>
        @csrf @method('PUT') @include('partials.hp')
        <h2>Ganti Sandi</h2>
        @include('partials.sandi', ['name' => 'password_lama', 'label' => 'Sandi lama', 'wajib' => true])
        @include('partials.sandi', ['name' => 'password', 'label' => 'Sandi baru', 'auto' => 'new-password', 'min' => 8, 'meter' => true])
        @include('partials.sandi', ['name' => 'password_confirmation', 'label' => 'Ulangi sandi baru', 'auto' => 'new-password', 'min' => 8])
        <button class="tombol">Perbarui sandi</button>
        <p class="form-pesan" data-pesan role="alert"></p>
    </form>
</div>

<section class="panel">
    <h2>Keamanan akun</h2>
    <dl class="rincian rincian-lebar">
        <dt>Metode masuk</dt><dd>{{ $user->google_id ? 'Google + email' : 'Email & sandi' }}</dd>
        <dt>Status email</dt>
        <dd>
            @if($user->emailTerverifikasi())<span class="status status-lunas">Terverifikasi</span>
            @else<span class="status status-pending">Belum</span>
                <form class="sebaris" method="post" action="{{ route('akun.verifikasi') }}">@csrf<button class="tautan">Kirim tautan verifikasi</button></form>
            @endif
        </dd>
        <dt>Login terakhir</dt><dd>{{ $user->login_terakhir?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
    </dl>
</section>
@endsection
