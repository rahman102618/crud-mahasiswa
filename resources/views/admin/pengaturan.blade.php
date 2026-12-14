@extends('layouts.admin')
@section('judul', 'Pengaturan')
@section('isi')
<div class="halaman-kepala"><div><h1>Pengaturan</h1><p class="redup">Situs, program klaim, dan akun admin</p></div></div>

<form class="kartu form-adm" method="post" action="{{ route('admin.pengaturan.situs') }}">
    @csrf @method('PUT')
    <h2>Situs &amp; kontak</h2>
    <div class="grid-3">
        <label>WhatsApp admin<input name="whatsapp" value="{{ old('whatsapp', $p['whatsapp']) }}" placeholder="6281554181821" required></label>
        <label>Instagram<span class="awalan"><i>@</i><input name="instagram" value="{{ old('instagram', $p['instagram']) }}" required></span></label>
        <label>TikTok<span class="awalan"><i>@</i><input name="tiktok" value="{{ old('tiktok', $p['tiktok']) }}" required></span></label>
    </div>
    <h2 class="sub">Promo &amp; klaim</h2>
    <div class="grid-3">
        <label>Diskon default (%)<input type="number" name="diskon_persen" min="0" max="90" value="{{ old('diskon_persen', $p['diskon_persen']) }}" required>
            <span class="cek"><input type="checkbox" name="terapkan_diskon" value="1"> Terapkan ke semua tema</span></label>
        <label>Domain klaim gratis<span class="awalan"><i>@</i><input name="klaim_domain" value="{{ old('klaim_domain', $p['klaim_domain']) }}" required></span></label>
        <label>Program klaim<span class="cek cek-besar"><input type="checkbox" name="klaim_aktif" value="1" @checked($p['klaim_aktif'])> Aktif</span></label>
        <label class="lebar">Instruksi transfer manual <em>(kosongkan untuk menonaktifkan)</em><input name="transfer" maxlength="255" value="{{ old('transfer', $p['transfer']) }}"></label>
    </div>
    <div class="form-adm-kaki"><button class="tbl">@ikon('cek') Simpan pengaturan</button></div>
</form>

<div class="grid-2">
    <form class="kartu form-adm" method="post" action="{{ route('admin.pengaturan.profil') }}" data-aman>
        @csrf @method('PUT') @include('partials.hp')
        <h2>Profil admin</h2>
        <label>Nama<input name="nama" maxlength="100" value="{{ old('nama', $user->nama) }}" required></label>
        <label>Email<input value="{{ $user->email }}" disabled></label>
        <label>WhatsApp<input name="no_hp" maxlength="20" value="{{ old('no_hp', $user->no_hp) }}"></label>
        <p class="form-pesan" data-pesan role="alert"></p>
        <div class="form-adm-kaki"><button class="tbl">Simpan profil</button></div>
    </form>
    <form class="kartu form-adm" method="post" action="{{ route('admin.pengaturan.sandi') }}" data-aman>
        @csrf @method('PUT') @include('partials.hp')
        <h2>Ganti sandi admin</h2>
        <label>Sandi lama<input type="password" name="password_lama" maxlength="72" autocomplete="current-password" required></label>
        <label>Sandi baru <em>(min. 12 karakter)</em><input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
        <label>Ulangi sandi baru<input type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required></label>
        <p class="form-pesan" data-pesan role="alert"></p>
        <div class="form-adm-kaki"><button class="tbl">Perbarui sandi</button></div>
    </form>
</div>
@endsection
