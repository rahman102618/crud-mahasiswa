@extends('layouts.auth')
@section('judul', 'Ubah kata sandi')
@section('form')
<a class="kembali" href="{{ route('beranda') }}">@ikon('kembali') Kembali</a>
<h1>Ubah kata sandi</h1>
<form method="post" action="{{ route('sandi.reset') }}" data-aman class="form">
    @csrf @include('partials.hp')
    <input type="hidden" name="kode_reset" value="{{ $kode }}">
    @include('partials.sandi', ['name' => 'password', 'label' => 'Sandi baru', 'auto' => 'new-password', 'min' => 8, 'meter' => true])
    @include('partials.sandi', ['name' => 'password_confirmation', 'label' => 'Ulangi sandi', 'auto' => 'new-password', 'min' => 8])
    <button class="tombol tombol-penuh">Simpan sandi</button>
    <p class="form-pesan" data-pesan role="alert"></p>
</form>
@endsection
