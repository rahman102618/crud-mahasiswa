@extends('layouts.auth')
@section('judul', 'Masuk')
@section('form')
<a class="kembali" href="{{ route('beranda') }}">@ikon('kembali') Kembali</a>
<h1>Masuk</h1>

@include('partials.google')
<form method="post" action="{{ route('masuk') }}" data-aman class="form">
    @csrf @include('partials.hp')
    <label class="bidang"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="100" required autofocus></label>
    @include('partials.sandi', ['name' => 'password', 'label' => 'Kata sandi'])
    <div class="baris-antara">
        <label class="centang"><input type="checkbox" name="ingat_saya" value="1"> Ingat saya</label>
        <a href="{{ route('sandi.lupa') }}">Lupa sandi?</a>
    </div>
    <button class="tombol tombol-penuh">Masuk @ikon('panah')</button>
    <p class="form-pesan" data-pesan role="alert"></p>
</form>
<p class="auth-alt">Belum punya akun? <a href="{{ route('daftar') }}">Daftar</a></p>
<p class="auth-privasi">Dengan melanjutkan, kamu menyetujui penggunaan informasi sesuai <a href="{{ route('privasi') }}">Kebijakan Privasi</a> NESATECH.</p>
@endsection
