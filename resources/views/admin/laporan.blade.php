@extends('layouts.admin')
@section('judul', 'Laporan')
@section('isi')
<div class="halaman-kepala"><div><h1>Laporan</h1><p class="redup">Pendapatan diterima & performa tema</p></div>
    <button class="tbl tbl-garis" type="button" onclick="window.print()">@ikon('unduh') Cetak</button></div>
<section class="kpi kpi-3">
    <div class="kpi-sel"><span class="kpi-label">Pendapatan diterima</span><strong class="kpi-angka">@rupiah($ringkas['pendapatan'])</strong></div>
    <div class="kpi-sel"><span class="kpi-label">Pesanan lunas</span><strong class="kpi-angka">{{ $ringkas['lunas'] }}</strong></div>
    <div class="kpi-sel"><span class="kpi-label">Total diskon diberikan</span><strong class="kpi-angka merah">@rupiah($ringkas['diskon'])</strong></div>
</section>
<div class="grid-2">
    <section class="kartu">
        <h2>Per bulan</h2>
        @php $maksB = max(1, $perBulan->max('total')); @endphp
        <ul class="bar-horizontal">
            @forelse($perBulan as $b)
                <li><span class="mono">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $b->bulan)->translatedFormat('M Y') }}</span>
                    <div><i style="width: {{ $b->total / $maksB * 100 }}%"></i></div><b class="mono">@rupiah($b->total)</b></li>
            @empty
                <li class="kosong-kecil">Belum ada pendapatan.</li>
            @endforelse
        </ul>
    </section>
    <section class="kartu kartu-tanpa-pad">
        <div class="tabel-gulir"><table class="tabel">
            <thead><tr><th>Tema</th><th>Pesanan</th><th>Lunas</th><th>Klaim</th><th class="kanan">Pendapatan</th></tr></thead>
            <tbody>@foreach($perTema as $t)<tr><td><strong>{{ $t->nama_template }}</strong> @include('admin._status', ['s' => $t->status])</td><td class="mono">{{ $t->jml }}</td><td class="mono">{{ $t->lunas }}</td><td class="mono">{{ $t->klaim }}</td><td class="kanan mono">@rupiah($t->pendapatan)</td></tr>@endforeach</tbody>
        </table></div>
    </section>
</div>
@endsection
