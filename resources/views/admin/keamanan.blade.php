@extends('layouts.admin')
@section('judul', 'Keamanan')
@section('isi')
<div class="halaman-kepala"><div><h1>Keamanan</h1><p class="redup">Log masuk</p></div></div>
<div class="grid-2">
    <section class="kartu"><h2>Keamanan akun</h2><p class="redup">Pantau aktivitas masuk melalui riwayat di bawah.</p></section>

    <section class="kartu">
        <h2>IP gagal terbanyak (7 hari)</h2>
        <ul class="log">
            @forelse($ipTeratas as $ip)
                <li><i class="gagal"></i><span class="log-email mono">{{ $ip->ip }}</span><span></span><b class="mono">{{ $ip->jml }}×</b></li>
            @empty
                <li class="kosong-kecil">Tidak ada percobaan gagal.</li>
            @endforelse
        </ul>
    </section>
</div>
<nav class="tab-pil">
    <a href="{{ route('admin.keamanan.index') }}" @if(!$hasil) aria-current="page" @endif>Semua</a>
    <a href="{{ route('admin.keamanan.index', ['hasil' => 'berhasil']) }}" @if($hasil === 'berhasil') aria-current="page" @endif>Berhasil</a>
    <a href="{{ route('admin.keamanan.index', ['hasil' => 'gagal']) }}" @if($hasil === 'gagal') aria-current="page" @endif>Gagal</a>
</nav>
<section class="kartu kartu-tanpa-pad"><div class="tabel-gulir"><table class="tabel">
    <thead><tr><th>Waktu</th><th>Email</th><th>Hasil</th><th>Metode</th><th>IP</th><th>Perangkat</th></tr></thead>
    <tbody>
    @forelse($log as $l)
        <tr>
            <td class="mono redup">{{ $l->created_at->translatedFormat('d M H:i:s') }}</td>
            <td>{{ $l->email }}</td>
            <td>@if($l->berhasil)<span class="pil pil-hijau">Berhasil</span>@else<span class="pil pil-merah">Gagal</span>@endif</td>
            <td>{{ ucfirst($l->metode) }}</td>
            <td class="mono">{{ $l->ip }}</td>
            <td class="redup potong">{{ $l->user_agent }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="kosong-kecil">Belum ada log.</td></tr>
    @endforelse
    </tbody>
</table></div></section>
{{ $log->links() }}
@endsection
