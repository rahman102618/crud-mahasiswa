@extends('layouts.situs')
@section('judul', 'Pilihan Tema')
@section('isi')
<section class="seksi seksi-atas">
    <div class="wadah">
        <a class="kembali" href="{{ route('beranda') }}">@ikon('kembali') Kembali</a>
        <div class="katalog-judul" data-reveal><h1>Pilihan Tema</h1></div>
        @include('publik._daftar-tema', ['tema' => $tema])
    </div>
</section>
@endsection
