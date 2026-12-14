@extends('layouts.auth')
@section('auth-varian', 'kedaluwarsa')
@section('judul', 'Tautan tidak valid')
@section('form')
<h1>Tautan tidak valid</h1>
<p class="teks-redup">Tautan sudah digunakan atau kedaluwarsa.</p>
<a class="tombol tombol-penuh" href="{{ route('sandi.lupa') }}">Minta tautan baru</a>
@endsection
