@extends('layouts.auth')
@section('judul', 'Lupa sandi')
@section('form')
<h1>Lupa sandi</h1>
<p class="teks-redup">Masukkan email akunmu.</p>
<form method="post" action="{{ route('sandi.kirim') }}" data-aman class="form">
    @csrf @include('partials.hp')
    <label class="bidang"><span>Email</span><input type="email" name="email" autocomplete="email" maxlength="100" value="{{ old('email') }}" required></label>
    <button class="tombol tombol-penuh">Kirim tautan</button>
    <p class="form-pesan" data-pesan role="alert"></p>
</form>
<p class="auth-alt"><a href="{{ route('login') }}">Kembali ke masuk</a></p>
@endsection
