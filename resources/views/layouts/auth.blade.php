@extends('layouts.situs')
@section('kelas-body', 'hal-auth')
@section('isi')
<section class="auth">
    @php
        // Panel kiri simpel gaya nomor 3: logo + NESATECH di atas,
        // garis emas + judul besar di tengah, tanpa teks informatif.
        $judulPanel = match (true) {
            request()->routeIs('daftar') => 'Akun baru',
            request()->routeIs('google.lengkapi') => 'Lengkapi identitas',
            request()->routeIs('sandi.lupa') => 'Lupa sandi',
            request()->routeIs('password.reset') && !View::hasSection('auth-varian') => 'Sandi baru',
            request()->routeIs('sandi.terkirim', 'otp.form') => 'Kode verifikasi',
            View::hasSection('auth-varian') && trim(View::getSection('auth-varian')) === 'kedaluwarsa' => 'Tautan kedaluwarsa',
            View::hasSection('auth-varian') && trim(View::getSection('auth-varian')) === 'admin' => 'Salah alamat',
            default => 'Selamat datang kembali',
        };
    @endphp
    <aside class="auth-sisi auth-sisi-simpel3" aria-hidden="true">
        <img class="auth-watermark" src="{{ asset('img/logo@2x.png') }}" alt="" aria-hidden="true">
        <img class="auth-logo" src="{{ asset('img/logo@2x.png') }}" alt="">
        <p class="auth-simpel3-nama">NESATECH</p>
        <div class="auth-simpel3-tengah">
            <span class="auth-simpel3-garis"></span>
            <p class="auth-kutip">{{ $judulPanel }}</p>
        </div>
        <p class="auth-chip auth-simpel3-copy">&copy; {{ date('Y') }} NESATECH &mdash; Undangan Digital</p>
    </aside>
    <div class="auth-utama">
        <div class="auth-kartu">
            @yield('form')
        </div>
    </div>
</section>
@endsection
