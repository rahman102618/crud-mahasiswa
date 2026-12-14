@extends('layouts.admin')
@section('judul', 'Undangan')
@section('isi')
<div class="halaman-kepala"><div><h1>Undangan</h1><p class="redup">{{ $undangan->total() }} undangan dibuat</p></div></div>
<section class="kartu kartu-tanpa-pad"><div class="tabel-gulir"><table class="tabel">
    <thead><tr><th>Pasangan</th><th>Pemilik</th><th>Acara</th><th>Tamu terdaftar</th><th>Tamu sudah membuka</th><th>Ucapan</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($undangan as $u)
        <tr>
            <td><strong>{{ $u->pasangan() }}</strong><small class="mono">/{{ $u->slug }}</small></td>
            <td>{{ $u->pesanan->pengguna->nama }}</td>
            <td class="mono">{{ $u->tanggal_acara->translatedFormat('d M Y') }}</td>
            <td class="mono">{{ $u->tamu_count }}</td>
            <td><strong>{{ $u->tamu_dibuka_count }}</strong><small>Tautan personal</small></td>
            <td class="mono">{{ $u->ucapan_count }}</td>
            <td>@if($u->aktifPublik())<span class="pil pil-hijau">Terbit</span>@elseif($u->terbit)<span class="pil pil-abu">Kedaluwarsa</span>@else<span class="pil pil-abu">Draft</span>@endif @if($u->aktif_sampai)<small>{{ $u->aktif_sampai->translatedFormat('d M Y') }}</small>@endif</td>
            <td class="kanan">@if($u->aktifPublik())<a class="ikon-tbl" href="{{ route('undangan.tampil', $u) }}" target="_blank" title="Buka">@ikon('luar')</a>@endif</td>
        </tr>
    @empty
        <tr><td colspan="8" class="kosong-kecil">Belum ada undangan.</td></tr>
    @endforelse
    </tbody>
</table></div></section>
{{ $undangan->links() }}
@endsection
