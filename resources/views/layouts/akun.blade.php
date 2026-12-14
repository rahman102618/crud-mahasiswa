@extends('layouts.situs')
@section('kelas-body', 'hal-akun')
@section('isi')
<section class="akun-wadah wadah">
    <nav class="akun-tab" aria-label="Menu akun">
        <a href="{{ route('akun.index') }}" @if(request()->routeIs('akun.index', 'pesanan.*', 'editor*')) aria-current="page" @endif>@ikon('grid') Ringkasan</a>
        <a href="{{ route('akun.pengaturan') }}" @if(request()->routeIs('akun.pengaturan')) aria-current="page" @endif>@ikon('gear') Pengaturan</a>
        <a href="{{ route('tema.index') }}">@ikon('palet') Tema</a>
    </nav>
    @yield('akun')
</section>
@endsection
