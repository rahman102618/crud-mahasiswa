@extends('layouts.admin')
@section('judul', 'Pembayaran')
@section('isi')
<div class="halaman-kepala"><div><h1>Pembayaran</h1><p class="redup">Verifikasi bukti transfer & status Midtrans</p></div></div>
<nav class="tab-pil">
    <a href="{{ route('admin.pembayaran.index') }}" @if(!$status) aria-current="page" @endif>Semua</a>
    @foreach(['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $v => $l)<a href="{{ route('admin.pembayaran.index', ['status' => $v]) }}" @if($status === $v) aria-current="page" @endif>{{ $l }}</a>@endforeach
</nav>
<section class="kartu kartu-tanpa-pad"><div class="tabel-gulir"><table class="tabel">
    <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Metode</th><th class="kanan">Jumlah</th><th>Waktu</th><th>Status</th><th class="kanan">Aksi</th></tr></thead>
    <tbody>
    @forelse($pembayaran as $b)
        <tr>
            <td class="mono"><a href="{{ route('admin.pesanan.show', $b->pesanan) }}">{{ $b->pesanan->kode_pesanan }}</a></td>
            <td><strong>{{ $b->pesanan->pengguna->nama }}</strong><small>{{ $b->pesanan->template->nama_template }}</small></td>
            <td>{{ strtoupper(str_replace('_', ' ', $b->metode)) }}@if($b->midtrans_status)<small class="mono">{{ $b->midtrans_status }}</small>@endif</td>
            <td class="kanan mono">@rupiah($b->jumlah)</td>
            <td class="mono redup">{{ $b->tanggal_bayar->translatedFormat('d M H:i') }}</td>
            <td>@include('admin._status', ['s' => $b->status])@if($b->verifikator)<small>{{ $b->verifikator->nama }}</small>@endif</td>
            <td class="kanan"><div class="aksi-baris">
                @if($b->bukti)<a class="ikon-tbl" href="{{ route('pembayaran.bukti', $b) }}" target="_blank" title="Bukti">@ikon('mata')</a>@endif
                @if($b->status === 'menunggu' && $b->bukti)
                    <form method="post" action="{{ route('admin.pembayaran.verifikasi', $b) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="diterima"><button class="ikon-tbl ikon-ok" title="Setujui">@ikon('cek')</button></form>
                    <form method="post" action="{{ route('admin.pembayaran.verifikasi', $b) }}" data-konfirmasi="Tolak pembayaran?">@csrf @method('PATCH')<input type="hidden" name="status" value="ditolak"><button class="ikon-tbl ikon-tolak" title="Tolak">@ikon('x')</button></form>
                @endif
            </div></td>
        </tr>
    @empty
        <tr><td colspan="7" class="kosong-kecil">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table></div></section>
{{ $pembayaran->links() }}
@endsection
