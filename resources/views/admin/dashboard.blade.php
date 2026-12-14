@extends('layouts.admin')
@section('judul', 'Dashboard Admin')
@section('isi')
@php
    $maks = max(1, $grafik->max('total'));
    $lebarBar = 100 / 30;
    $maksSpark = max(1, $sparkPesanan->max());
    $titik = $sparkPesanan->values()->map(fn ($v, $i) => round($i * (120 / 13), 1) . ',' . round(30 - ($v / $maksSpark) * 26, 1))->join(' ');
    $totalStatus = max(1, $status->sum());
    $warnaStatus = ['lunas' => 'var(--hijau)', 'pending' => 'var(--kuning)', 'dibatalkan' => 'var(--merah)'];
    $totalRsvp = max(1, $rsvp->sum());
    $keliling = 2 * M_PI * 38;
@endphp

<div class="halaman-kepala">
    <div>
        <h1>Ringkasan toko</h1>
        <p class="redup">Data per {{ now()->translatedFormat('d M Y, H:i') }} WIB</p>
    </div>
    <div class="aksi-kepala">
        <a class="tbl tbl-garis" href="{{ route('admin.laporan') }}">@ikon('grafik') Laporan</a>
        <a class="tbl" href="{{ route('admin.tema.create') }}">@ikon('plus') Tema baru</a>
    </div>
</div>

<section class="kpi">
    <div class="kpi-sel">
        <span class="kpi-label">Pendapatan</span>
        <strong class="kpi-angka">@rupiah($kpi['pendapatan'])</strong>
        <span class="kpi-sub">@rupiah($kpi['pendapatan30']) · 30 hari</span>
    </div>
    <div class="kpi-sel">
        <span class="kpi-label">Pesanan</span>
        <strong class="kpi-angka">{{ number_format($kpi['pesanan'], 0, ',', '.') }}</strong>
        <span class="kpi-sub"><b class="kuning">{{ $kpi['pending'] }}</b> menunggu bayar</span>
        <svg class="spark" viewBox="0 0 120 32" preserveAspectRatio="none" aria-hidden="true"><polyline points="{{ $titik }}"/></svg>
    </div>
    <div class="kpi-sel">
        <span class="kpi-label">Pelanggan</span>
        <strong class="kpi-angka">{{ number_format($kpi['pelanggan'], 0, ',', '.') }}</strong>
        <span class="kpi-sub"><b class="hijau">+{{ $kpi['pelangganBaru'] }}</b> minggu ini</span>
    </div>
    <div class="kpi-sel">
        <span class="kpi-label">Klaim UNESA</span>
        <strong class="kpi-angka">{{ $kpi['klaim'] }}</strong>
        <span class="kpi-sub">{{ $kpi['terbit'] }} undangan terbit</span>
    </div>
</section>

<div class="grid-dash">
    <section class="kartu kartu-grafik">
        <div class="kartu-kepala">
            <h2>Pendapatan 30 hari</h2>
            <span class="mono">@rupiah($kpi['pendapatan30'])</span>
        </div>
        <div class="grafik" role="img" aria-label="Grafik pendapatan harian 30 hari terakhir">
            <div class="grafik-sumbu"><span>@rupiah($maks)</span><span>@rupiah($maks / 2)</span><span>0</span></div>
            <div class="grafik-bar">
                @foreach($grafik as $g)
                    <div class="bar {{ $g['tgl']->isToday() ? 'bar-hari-ini' : '' }}" style="--h: {{ $g['total'] ? max(2, round($g['total'] / $maks * 100, 1)) : 0 }}%; --i: {{ $loop->index }}">
                        <span class="bar-tip">{{ $g['tgl']->translatedFormat('d M') }} · @rupiah($g['total'])</span>
                    </div>
                @endforeach
            </div>
            <div class="grafik-x mono"><span>{{ $grafik->first()['tgl']->translatedFormat('d M') }}</span><span>{{ $grafik[14]['tgl']->translatedFormat('d M') }}</span><span>Hari ini</span></div>
        </div>
    </section>

    <section class="kartu">
        <div class="kartu-kepala"><h2>Status pesanan</h2><span class="mono">{{ $status->sum() }} total</span></div>
        <div class="bar-tumpuk">
            @foreach(['lunas', 'pending', 'dibatalkan'] as $s)
                @if($status[$s] ?? 0)<i style="width: {{ ($status[$s] / $totalStatus) * 100 }}%; background: {{ $warnaStatus[$s] }}"></i>@endif
            @endforeach
        </div>
        <ul class="legenda">
            @foreach(['lunas' => 'Lunas', 'pending' => 'Menunggu', 'dibatalkan' => 'Batal'] as $s => $l)
                <li><i style="background: {{ $warnaStatus[$s] }}"></i>{{ $l }}<b>{{ $status[$s] ?? 0 }}</b></li>
            @endforeach
        </ul>
        <div class="pemisah-tipis"></div>
        <div class="kartu-kepala"><h2>RSVP tamu</h2><span class="mono">{{ $kpi['tamu'] }} tamu</span></div>
        <div class="cincin-wadah">
            <svg class="cincin" viewBox="0 0 100 100" aria-hidden="true">
                <circle cx="50" cy="50" r="38" class="cincin-dasar"/>
                @php $offset = 0; @endphp
                @foreach(['hadir' => 'var(--hijau)', 'ragu' => 'var(--kuning)', 'tidak_hadir' => 'var(--abu-3)'] as $s => $w)
                    @php $p = ($rsvp[$s] ?? 0) / $totalRsvp * $keliling; @endphp
                    @if($p > 0)<circle cx="50" cy="50" r="38" stroke="{{ $w }}" stroke-dasharray="{{ $p }} {{ $keliling }}" stroke-dashoffset="{{ -$offset }}" class="cincin-isi"/>@endif
                    @php $offset += $p; @endphp
                @endforeach
            </svg>
            <div class="cincin-tengah"><strong>{{ $kpi['hadir'] }}</strong><span>orang hadir</span></div>
        </div>
        <ul class="legenda">
            <li><i style="background: var(--hijau)"></i>Hadir<b>{{ $rsvp['hadir'] ?? 0 }}</b></li>
            <li><i style="background: var(--kuning)"></i>Ragu<b>{{ $rsvp['ragu'] ?? 0 }}</b></li>
            <li><i style="background: var(--abu-3)"></i>Tidak<b>{{ $rsvp['tidak_hadir'] ?? 0 }}</b></li>
        </ul>
    </section>

    <section class="kartu kartu-lebar-7">
        <div class="kartu-kepala"><h2>Antrian verifikasi</h2><a class="tautan" href="{{ route('admin.pembayaran.index') }}">Semua →</a></div>
        @forelse($antrian as $b)
            <div class="antri">
                <div class="antri-info">
                    <strong>{{ $b->pesanan->pengguna->nama }}</strong>
                    <span class="mono">{{ $b->pesanan->kode_pesanan }} · {{ strtoupper(str_replace('_', ' ', $b->metode)) }} · {{ $b->tanggal_bayar->diffForHumans() }}</span>
                </div>
                <strong class="antri-nominal">@rupiah($b->jumlah)</strong>
                <a class="ikon-tbl" href="{{ route('pembayaran.bukti', $b) }}" target="_blank" title="Lihat bukti">@ikon('mata')</a>
                <form method="post" action="{{ route('admin.pembayaran.verifikasi', $b) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="diterima"><button class="ikon-tbl ikon-ok" title="Setujui">@ikon('cek')</button></form>
                <form method="post" action="{{ route('admin.pembayaran.verifikasi', $b) }}" data-konfirmasi="Tolak pembayaran ini?">@csrf @method('PATCH')<input type="hidden" name="status" value="ditolak"><button class="ikon-tbl ikon-tolak" title="Tolak">@ikon('x')</button></form>
            </div>
        @empty
            <p class="kosong-kecil">@ikon('cek') Tidak ada bukti yang menunggu.</p>
        @endforelse
    </section>

    <section class="kartu kartu-lebar-5">
        <div class="kartu-kepala"><h2>Aktivitas masuk</h2>
            @if($kpi['gagalLogin'])<span class="pil pil-merah">{{ $kpi['gagalLogin'] }} gagal / 24 jam</span>@else<span class="pil pil-hijau">aman</span>@endif
        </div>
        <ul class="log">
            @forelse($log as $l)
                <li><i class="{{ $l->berhasil ? 'ok' : 'gagal' }}"></i><span class="log-email">{{ $l->email }}</span><span class="mono">{{ $l->metode }} · {{ $l->ip }}</span><time class="mono">{{ $l->created_at?->diffForHumans(null, true) ?? '—' }}</time></li>
            @empty
                <li class="kosong-kecil">Belum ada aktivitas.</li>
            @endforelse
        </ul>
        <a class="tautan" href="{{ route('admin.keamanan.index') }}">Log keamanan →</a>
    </section>

    <section class="kartu kartu-penuh">
        <div class="kartu-kepala"><h2>Pesanan terbaru</h2><a class="tautan" href="{{ route('admin.pesanan.index') }}">Semua pesanan →</a></div>
        @include('admin._tabel-pesanan', ['pesanan' => $terbaru])
    </section>
</div>
@endsection
