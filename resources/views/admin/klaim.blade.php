@extends('layouts.admin')
@section('judul', 'Klaim UNESA')
@section('isi')
<div class="halaman-kepala">
    <div><h1>Klaim gratis UNESA</h1></div>
    <a class="tbl tbl-garis" href="{{ route('admin.pengaturan') }}">@ikon('gear') Atur program</a>
</div>
<section class="kpi kpi-3">
    <div class="kpi-sel"><span class="kpi-label">Sudah klaim</span><strong class="kpi-angka">{{ $klaim->total() }}</strong></div>
    <div class="kpi-sel"><span class="kpi-label">Akun &#64;{{ $domain }}</span><strong class="kpi-angka">{{ $potensi }}</strong></div>
    <div class="kpi-sel"><span class="kpi-label">Konversi</span><strong class="kpi-angka">{{ $potensi ? round($klaim->total() / $potensi * 100) : 0 }}%</strong></div>
</section>
<section class="kartu kartu-tanpa-pad"><div class="tabel-gulir"><table class="tabel">
    <thead><tr><th>Mahasiswa</th><th>Verifikasi</th><th>Pesanan</th><th>Undangan</th><th>Waktu klaim</th></tr></thead>
    <tbody>
    @forelse($klaim as $k)
        <tr>
            <td><strong>{{ $k->pengguna->nama }}</strong><small>{{ $k->email }}</small></td>
            <td><span class="pil {{ $k->metode_verifikasi === 'google' ? 'pil-biru' : 'pil-hijau' }}">{{ ucfirst($k->metode_verifikasi) }}</span></td>
            <td class="mono"><a href="{{ route('admin.pesanan.show', $k->pesanan) }}">{{ $k->pesanan->kode_pesanan }}</a></td>
            <td>{{ $k->pesanan->undangan ? ($k->pesanan->undangan->terbit ? 'Terbit' : 'Draft') : 'Belum diisi' }}</td>
            <td class="mono redup">{{ $k->diklaim_pada->translatedFormat('d M Y, H:i') }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="kosong-kecil">Belum ada klaim.</td></tr>
    @endforelse
    </tbody>
</table></div></section>
{{ $klaim->links() }}
@endsection
