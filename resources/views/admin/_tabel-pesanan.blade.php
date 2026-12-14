<div class="tabel-gulir">
<table class="tabel">
    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tema</th><th>Sumber</th><th class="kanan">Total</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
    <tbody>
    @forelse($pesanan as $p)
        <tr>
            <td class="mono">{{ $p->kode_pesanan }}</td>
            <td><strong>{{ $p->pengguna->nama }}</strong><small>{{ $p->pengguna->email }}</small></td>
            <td>{{ $p->template->nama_template }}</td>
            <td>@if($p->sumber === 'klaim_unesa')<span class="pil pil-emas">UNESA</span>@else<span class="redup">Reguler</span>@endif</td>
            <td class="kanan mono">@rupiah($p->total_harga)</td>
            <td>@include('admin._status', ['s' => $p->status])</td>
            <td class="mono redup">{{ $p->created_at->translatedFormat('d M y, H:i') }}</td>
            <td class="kanan"><a class="ikon-tbl" href="{{ route('admin.pesanan.show', $p) }}" title="Detail">@ikon('panah')</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="kosong-kecil">Belum ada pesanan.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
