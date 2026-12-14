@extends('layouts.situs')
@section('judul', 'Cek email')
@section('isi')
<section class="reset-hasil">
    <img src="{{ asset('img/ilustrasi-email.webp') }}" alt="" decoding="async">
    <h1>Cek email kamu</h1>
    <p>Tautan reset kata sandi telah dikirim ke<br><strong>{{ $hasil['email'] }}</strong>.</p>
    <p>Buka email untuk membuat kata sandi baru.</p>
    <a class="tombol tombol-penuh" href="{{ route('login') }}">Kembali ke masuk</a>
    <p class="auth-alt">Belum menerima email? <a href="{{ route('sandi.lupa') }}">Kirim ulang</a></p>
</section>
@endsection
