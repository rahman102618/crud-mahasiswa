@extends('layouts.admin')
@section('judul', 'Pesanan')
@section('isi')
<div class="halaman-kepala"><div><h1>Pesanan</h1><p class="redup">{{ $pesanan->total() }} pesanan</p></div></div>
<form class="filter" method="get">
    <label class="cari">@ikon('cari')<input name="cari" value="{{ $f['cari'] ?? '' }}" placeholder="Kode, nama, atau email"></label>
    <select name="status" aria-label="Status"><option value="">Semua status</option>@foreach(['pending' => 'Menunggu', 'lunas' => 'Lunas', 'dibatalkan' => 'Batal'] as $v => $l)<option value="{{ $v }}" @selected(($f['status'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
    <select name="sumber" aria-label="Sumber"><option value="">Semua sumber</option><option value="reguler" @selected(($f['sumber'] ?? '') === 'reguler')>Reguler</option><option value="klaim_unesa" @selected(($f['sumber'] ?? '') === 'klaim_unesa')>Klaim UNESA</option></select>
    <button class="tbl">Terapkan</button>
    @if(array_filter($f))<a class="tautan" href="{{ route('admin.pesanan.index') }}">Reset</a>@endif
</form>
<section class="kartu kartu-tanpa-pad">@include('admin._tabel-pesanan')</section>
{{ $pesanan->links() }}
@endsection
