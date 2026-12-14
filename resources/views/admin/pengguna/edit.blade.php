@extends('layouts.admin')
@section('judul', 'Ubah pengguna')
@section('isi')
<a class="kembali" href="{{ route('admin.pengguna.index') }}">@ikon('kembali') Kembali</a>
<div class="halaman-kepala"><div><h1>{{ $pengguna->nama }}</h1><p class="redup">{{ $pengguna->email }}</p></div></div>
<form class="kartu form-adm" method="post" action="{{ route('admin.pengguna.update', $pengguna) }}" data-aman>
    @csrf @method('PUT') @include('partials.hp')
    <div class="grid-2">
        <label>Nama<input name="nama" maxlength="100" value="{{ old('nama', $pengguna->nama) }}" required></label>
        <label>Email<input type="email" name="email" maxlength="100" value="{{ old('email', $pengguna->email) }}" required></label>
        <label>WhatsApp<input name="no_hp" maxlength="20" value="{{ old('no_hp', $pengguna->no_hp) }}"></label>
        <label>Peran<select name="role" @disabled($pengguna->is(auth()->user()))><option value="customer" @selected($pengguna->role === 'customer')>Pelanggan</option><option value="admin" @selected($pengguna->role === 'admin')>Admin</option></select>
            @if($pengguna->is(auth()->user()))<input type="hidden" name="role" value="admin">@endif</label>
        <label class="lebar">Sandi baru <em>(kosongkan jika tidak diganti)</em><input type="password" name="password" maxlength="72" autocomplete="new-password"></label>
    </div>
    <p class="form-pesan" data-pesan role="alert"></p>
    <div class="form-adm-kaki"><button class="tbl">@ikon('cek') Simpan</button></div>
</form>
@endsection
