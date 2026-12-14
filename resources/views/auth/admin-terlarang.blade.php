@extends('layouts.auth')
@section('auth-varian', 'admin')
@section('judul', 'Akses Admin')
@section('form')
<h1>Akses Admin</h1>
<p class="teks-redup">Masuk menggunakan akun admin.</p>
<form class="form" method="post" action="{{ route('keluar') }}">
    @csrf
    <input type="hidden" name="tujuan" value="admin">
    <button class="tombol tombol-penuh">Ganti akun</button>
</form>
<a class="kembali" href="{{ route('akun.index') }}">Kembali</a>
@endsection
