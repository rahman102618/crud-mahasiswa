@extends('layouts.admin')
@section('judul', $pesanan->kode_pesanan)
@section('isi')
<a class="kembali" href="{{ route('admin.pesanan.index') }}">@ikon('kembali') Kembali</a>
<div class="halaman-kepala">
    <div><p class="mono">{{ $pesanan->kode_pesanan }}</p><h1>{{ $pesanan->pengguna->nama }}</h1></div>
    <div class="aksi-kepala">
        @include('admin._status', ['s' => $pesanan->status])
        @if($pesanan->sumber === 'klaim_unesa')<span class="pil pil-emas">Klaim UNESA</span>@endif
        @if($pesanan->status === 'pending' && !$pesanan->pembayaran->whereIn('status', ['menunggu', 'diterima'])->count())
            <form method="post" action="{{ route('admin.pesanan.batal', $pesanan) }}" data-konfirmasi="Batalkan pesanan ini?">@csrf @method('PATCH')<button class="tbl tbl-merah">Batalkan</button></form>
        @endif
    </div>
</div>

<div class="grid-2">
    <section class="kartu">
        <h2>Rincian</h2>
        <dl class="dl">
            <dt>Pelanggan</dt><dd>{{ $pesanan->pengguna->email }}</dd>
            <dt>WhatsApp</dt><dd>{{ $pesanan->pengguna->no_hp ?: '—' }}</dd>
            <dt>Tema</dt><dd>{{ $pesanan->template->nama_template }} · {{ $pesanan->template->kategori->nama_kategori }}</dd>
            <dt>Harga normal</dt><dd class="mono">@rupiah($pesanan->harga_normal)</dd>
            <dt>Diskon</dt><dd class="mono merah">-{{ $pesanan->diskon_persen }}%</dd>
            <dt>Total</dt><dd class="mono tebal">@rupiah($pesanan->total_harga)</dd>
            <dt>Dibuat</dt><dd>{{ $pesanan->created_at->translatedFormat('d M Y, H:i') }}</dd>
            @if($pesanan->review)<dt>Review</dt><dd>{{ str_repeat('★', $pesanan->review->rating) }} {{ $pesanan->review->komentar }}</dd>@endif
        </dl>
    </section>
    <section class="kartu">
        <h2>Pembayaran</h2>
        @forelse($pesanan->pembayaran->sortByDesc('id_pembayaran') as $b)
            <div class="antri">
                <div class="antri-info"><strong>{{ strtoupper(str_replace('_', ' ', $b->metode)) }}</strong>
                    <span class="mono">{{ $b->tanggal_bayar->translatedFormat('d M H:i') }}@if($b->verifikator) · oleh {{ $b->verifikator->nama }}@endif</span></div>
                @include('admin._status', ['s' => $b->status])
                @if($b->bukti)<a class="ikon-tbl" href="{{ route('pembayaran.bukti', $b) }}" target="_blank" title="Bukti">@ikon('mata')</a>@endif
                @if($b->status === 'menunggu' && $b->bukti && $pesanan->status === 'pending')
                    <form method="post" action="{{ route('admin.pembayaran.verifikasi', $b) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="diterima"><button class="tbl tbl-kecil">Setujui</button></form>
                    <form method="post" action="{{ route('admin.pembayaran.verifikasi', $b) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="ditolak"><button class="tbl tbl-kecil tbl-garis">Tolak</button></form>
                @endif
            </div>
        @empty
            <p class="kosong-kecil">{{ $pesanan->total_harga ? 'Belum ada pembayaran.' : 'Gratis — tanpa pembayaran.' }}</p>
        @endforelse
    </section>
</div>

@if($u = $pesanan->undangan)
    <section class="kartu">
        <div class="kartu-kepala"><h2>Undangan · {{ $u->pasangan() }}</h2>
            @if($u->terbit)<a class="tautan" href="{{ route('undangan.tampil', $u) }}" target="_blank">Buka →</a>@else<span class="pil pil-abu">Draft</span>@endif</div>
        <p class="redup">{{ $u->tanggal_acara->translatedFormat('l, d M Y') }} · {{ substr($u->jam_mulai, 0, 5) }} · {{ $u->nama_tempat }}</p>
        <div class="tabel-gulir"><table class="tabel">
            <thead><tr><th>Tamu</th><th>Dibuka</th><th>RSVP</th><th>Orang</th></tr></thead>
            <tbody>@forelse($u->tamu as $t)<tr><td>{{ $t->nama_tamu }}</td><td class="mono redup">{{ $t->dibuka_pada?->diffForHumans() ?? '—' }}</td><td>{{ $t->rsvp ? \App\Models\Rsvp::LABEL[$t->rsvp->status_kehadiran] : '—' }}</td><td class="mono">{{ $t->rsvp?->jumlah_orang ?? '—' }}</td></tr>@empty<tr><td colspan="4" class="kosong-kecil">Belum ada tamu.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
@endif
@endsection
