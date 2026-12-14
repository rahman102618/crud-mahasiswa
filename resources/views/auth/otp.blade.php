@extends('layouts.auth')
@section('judul', 'Verifikasi Email')
@section('form')
<a class="kembali" href="{{ route('beranda') }}">@ikon('kembali') Kembali</a>
<h1>Verifikasi Email</h1>
<p class="teks-redup">{{ $user->email }}</p>
<form method="post" action="{{ route('otp.verifikasi') }}" class="form">
    @csrf
    <label class="bidang"><span>Kode OTP</span><input class="otp-input" name="kode" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus></label>
    <button class="tombol tombol-penuh">Verifikasi</button>
</form>
@php
    $sisa = $user->otp_dikirim ? max(0, min(60, $user->otp_dikirim->getTimestamp() + 60 - now()->getTimestamp())) : 0;
@endphp
<form method="post" action="{{ route('otp.kirim') }}" class="auth-alt otp-kirim-ulang">
    @csrf
    <button class="tautan" type="submit" data-otp-sisa="{{ $sisa }}" @disabled($sisa > 0)>Kirim ulang kode{{ $sisa > 0 ? ' (' . sprintf('%02d:%02d', intdiv($sisa, 60), $sisa % 60) . ')' : '' }}</button>
</form>
<form method="post" action="{{ route('keluar') }}" class="auth-alt">@csrf <button class="tautan" type="submit">Keluar</button></form>
@endsection
