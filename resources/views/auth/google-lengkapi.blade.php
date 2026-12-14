@extends('layouts.auth')
@section('judul', 'Lengkapi Identitas')
@section('form')
<a class="kembali" href="{{ route('beranda') }}">@ikon('kembali') Kembali</a>
<h1>Lengkapi identitas</h1>
<p class="teks-redup">Akun Google: {{ $google['email'] }}</p>
<form method="post" action="{{ route('google.lengkapi.simpan') }}" data-aman class="form">
    @csrf @include('partials.hp')
    <label class="bidang"><span>Nama lengkap</span><input name="nama" value="{{ old('nama', $google['nama'] ?? '') }}" maxlength="100" autocomplete="name" required autofocus></label>
    <label class="bidang"><span>Nomor HP / WhatsApp</span><input type="tel" name="no_hp" value="{{ old('no_hp') }}" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" required></label>
    <button class="tombol tombol-penuh">Daftar @ikon('panah')</button>
    <p class="form-pesan" data-pesan role="alert"></p>
</form>
<p class="auth-alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
<p class="auth-privasi">Dengan melanjutkan, kamu menyetujui penggunaan informasi sesuai <a href="{{ route('privasi') }}">Kebijakan Privasi</a> NESATECH.</p>
@endsection
