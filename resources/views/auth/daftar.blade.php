@extends('layouts.auth')
@section('judul', 'Daftar')
@section('form')
<a class="kembali" href="{{ route('beranda') }}">@ikon('kembali') Kembali</a>
<h1>Buat akun</h1>
@include('partials.google', ['teks' => 'Daftar dengan Google', 'tujuan' => 'daftar'])
<form method="post" action="{{ route('daftar.proses') }}" data-aman class="form">
    @csrf @include('partials.hp')
    <label class="bidang"><span>Nama lengkap</span><input name="nama" value="{{ old('nama') }}" maxlength="100" autocomplete="name" required></label>
    <label class="bidang"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required></label>
    <label class="bidang"><span>WhatsApp <em>(opsional)</em></span><input type="tel" name="no_hp" value="{{ old('no_hp') }}" maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx"></label>
    <div class="dua-kolom">
        @include('partials.sandi', ['name' => 'password', 'label' => 'Kata sandi', 'auto' => 'new-password', 'min' => 8, 'meter' => true])
        @include('partials.sandi', ['name' => 'password_confirmation', 'label' => 'Ulangi sandi', 'auto' => 'new-password', 'min' => 8])
    </div>

    <button class="tombol tombol-penuh">Daftar @ikon('panah')</button>
    <p class="form-pesan" data-pesan role="alert"></p>
</form>
<p class="auth-alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
<p class="auth-privasi">Dengan melanjutkan, kamu menyetujui penggunaan informasi sesuai <a href="{{ route('privasi') }}">Kebijakan Privasi</a> NESATECH.</p>
@endsection
