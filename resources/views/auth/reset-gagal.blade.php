@extends('layouts.situs')
@section('judul', 'Reset gagal')
@section('isi')
<section class="reset-hasil">
    <img src="{{ asset('img/ilustrasi-email-gagal.webp') }}" alt="" decoding="async">
    <h1>Reset gagal</h1>
    <p>{{ $hasil['pesan'] }}</p>
    <p><strong>{{ $hasil['email'] }}</strong></p>
    <a class="tombol tombol-penuh" href="{{ route('sandi.lupa') }}">Coba lagi</a>
    <p class="auth-alt">Belum punya akun? <a href="{{ route('daftar') }}">Buat akun</a></p>
</section>
@endsection
