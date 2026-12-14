@extends('layouts.admin')
@section('judul', 'Pengguna')
@section('isi')
<div class="halaman-kepala"><div><h1>Pengguna</h1><p class="redup">{{ $pengguna->total() }} akun</p></div></div>
<form class="filter" method="get">
    <label class="cari">@ikon('cari')<input name="cari" value="{{ $f['cari'] ?? '' }}" placeholder="Nama atau email"></label>
    <select name="role" aria-label="Peran"><option value="">Semua peran</option><option value="customer" @selected(($f['role'] ?? '') === 'customer')>Pelanggan</option><option value="admin" @selected(($f['role'] ?? '') === 'admin')>Admin</option></select>
    <button class="tbl">Terapkan</button>
</form>
<section class="kartu kartu-tanpa-pad"><div class="tabel-gulir"><table class="tabel">
    <thead><tr><th>Nama</th><th>Peran</th><th>Masuk via</th><th>Email</th><th>Pesanan</th><th>Login terakhir</th><th class="kanan">Aksi</th></tr></thead>
    <tbody>
    @foreach($pengguna as $p)
        <tr>
            <td><div class="sel-user"><span class="av">{{ $p->inisial() }}</span><div><strong>{{ $p->nama }}</strong><small>{{ $p->email }}</small></div></div></td>
            <td>@if($p->isAdmin())<span class="pil pil-gelap">Admin</span>@else<span class="pil pil-abu">Pelanggan</span>@endif</td>
            <td>{{ $p->google_id ? 'Google' : 'Sandi' }}</td>
            <td>@if($p->emailTerverifikasi())<span class="pil pil-hijau">Terverifikasi</span>@else<span class="pil pil-kuning">Belum</span>@endif @if($p->klaim)<span class="pil pil-emas">Klaim</span>@endif</td>
            <td class="mono">{{ $p->pesanan_count }}</td>
            <td class="mono redup">{{ $p->login_terakhir?->diffForHumans() ?? '—' }}</td>
            <td class="kanan"><div class="aksi-baris">
                <a class="ikon-tbl" href="{{ route('admin.pengguna.edit', $p) }}" title="Ubah">@ikon('gear')</a>
                @unless($p->is(auth()->user()))
                    <form method="post" action="{{ route('admin.pengguna.destroy', $p) }}" data-konfirmasi="Hapus akun {{ $p->nama }}?">@csrf @method('DELETE')<button class="ikon-tbl ikon-tolak" title="Hapus">@ikon('sampah')</button></form>
                @endunless
            </div></td>
        </tr>
    @endforeach
    </tbody>
</table></div></section>
{{ $pengguna->links() }}
@endsection
