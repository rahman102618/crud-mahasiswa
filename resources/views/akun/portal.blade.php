@extends('layouts.akun')
@section('judul', 'Bagikan Undangan')
@section('akun')
@if(!$undangan)
<a class="kembali" href="{{ route('akun.index') }}">@ikon('kembali') Kembali</a>
<header class="editor-kepala"><div><h1>Portal Customer</h1><p>{{ $pesanan->template->nama_template }}</p></div></header>
<section class="panel portal-awal">
    <h2>Isi undangan terlebih dahulu.</h2>
    <a class="tombol" href="{{ route('editor', $pesanan) }}">Isi undangan @ikon('panah')</a>
</section>
@else
@php
    $u = $undangan;
    $pesan = $u->pesan_tamu ?: "Dengan hormat, kami mengundang Bapak/Ibu/Saudara/i untuk hadir pada acara pernikahan kami.\n\n{namapasangan}\n{linkundangan}\n\nTerima kasih.";
@endphp
<a class="kembali" href="{{ route('akun.index') }}">@ikon('kembali') Kembali</a>
<header class="editor-kepala"><div><h1>Bagikan Undangan</h1><p>{{ $u->pasangan() }}</p></div><div class="editor-aksi"><a class="tombol tombol-garis tombol-kecil" href="{{ route('editor',$pesanan) }}">Edit Undangan</a>@if($u->aktifPublik())<a class="tombol tombol-kecil" target="_blank" rel="noopener" href="{{ route('undangan.tampil',$u) }}">Buka Undangan</a>@endif</div></header>
@if(!$u->aktifPublik())<div class="panel"><a href="{{ route('editor',['pesanan'=>$pesanan,'tab'=>'publikasi']) }}">Undangan belum aktif. Periksa publikasi.</a></div>@endif
@if($u->aktifPublik())<div class="panel panel-kepala"><div><h2>Tautan Undangan</h2><a href="{{ route('undangan.tampil',$u) }}" target="_blank" rel="noopener">{{ route('undangan.tampil',$u) }}</a></div><button class="tombol tombol-garis tombol-kecil" type="button" data-salin="{{ route('undangan.tampil',$u) }}">Salin</button></div>@endif
<div class="ringkas"><div><span>Tamu terdaftar</span><strong>{{ $u->tamu->count() }}</strong></div><div><span>Terkirim</span><strong>{{ $u->tamu->whereNotNull('terkirim_pada')->count() }}</strong></div><div><span>Tamu sudah membuka</span><strong>{{ $u->tamu->whereNotNull('dibuka_pada')->count() }}</strong></div><div><span>Hadir</span><strong>{{ $u->tamu->filter(fn($t)=>$t->rsvp?->status_kehadiran==='hadir')->sum(fn($t)=>$t->rsvp->jumlah_orang) }}</strong></div></div>
<div data-portal data-pasangan="{{ $u->pasangan() }}" data-link="{{ route('undangan.tampil',$u) }}">
    <div class="portal-grid">
        <section class="panel form"><h2>Pesan Undangan</h2><form class="form" method="post" action="{{ route('editor.portal.pesan',$pesanan) }}">@csrf @method('PUT')<textarea name="pesan" data-template-pesan rows="7" maxlength="3000" required>{{ old('pesan',$pesan) }}</textarea><button class="tombol">Simpan Pesan</button></form></section>
        <section class="panel"><h2>Pratinjau Pesan</h2><div class="portal-preview" data-preview-pesan></div></section>
    </div>
    <section class="panel form"><h2>Tambah Tamu</h2><form method="post" action="{{ route('editor.portal.tambah',$pesanan) }}" class="form">@csrf <textarea name="nama" rows="4" maxlength="12000" placeholder="Satu nama per baris" required>{{ old('nama') }}</textarea><button class="tombol">Tambah Tamu</button></form>
        <details><summary>Tambah dengan nomor WhatsApp</summary><form class="form-sebaris" method="post" action="{{ route('editor.tamu',$pesanan) }}">@csrf <input name="nama_tamu" placeholder="Nama tamu" maxlength="100" required><input name="no_hp" placeholder="Nomor WhatsApp" maxlength="20"><button class="tombol tombol-kecil">Tambah</button></form></details>
    </section>
    <section class="panel"><div class="panel-kepala"><h2>Daftar Tamu</h2><a class="tombol tombol-kecil tombol-garis" href="{{ route('editor.portal.export',$pesanan) }}">Ekspor CSV</a></div>
        <div class="portal-filter"><input type="search" placeholder="Cari nama" data-cari-tamu><select aria-label="Filter tamu" data-filter-tamu><option value="semua">Semua</option><option value="terkirim">Terkirim</option><option value="belum">Belum terkirim</option><option value="dibuka">Dibuka</option></select></div>
        <div class="tabel-wadah"><table class="tabel portal-table"><thead><tr><th>Nama</th><th>Dibuka</th><th>RSVP</th><th>Terkirim</th><th>Aksi</th></tr></thead><tbody>
        @forelse($u->tamu as $t)
            @php $link = route('undangan.tampil',['undangan'=>$u,'tamu'=>$t->kode_akses]); $nomor = $t->no_hp ? preg_replace('/^0/','62',preg_replace('/\D/','',$t->no_hp)) : ''; @endphp
            <tr data-tamu data-nama="{{ $t->nama_tamu }}" data-link="{{ $link }}" data-nomor="{{ $nomor }}" data-terkirim="{{ $t->terkirim_pada?'1':'0' }}" data-dibuka="{{ $t->dibuka_pada?'1':'0' }}">
                <td><strong>{{ $t->nama_tamu }}</strong></td><td>{{ $t->dibuka_pada?'Ya':'Belum' }}</td><td>{{ $t->rsvp ? \App\Models\Rsvp::LABEL[$t->rsvp->status_kehadiran] : '—' }}</td>
                <td><form method="post" action="{{ route('editor.portal.status',[$pesanan,$t]) }}">@csrf @method('PUT')<input type="hidden" name="terkirim" value="0"><label class="centang"><input type="checkbox" name="terkirim" value="1" @checked($t->terkirim_pada) data-status-tamu> Terkirim</label></form></td>
                <td><div class="portal-aksi"><button type="button" class="tombol tombol-kecil tombol-garis" data-preview-tamu>Pratinjau</button>
                    @if($u->aktifPublik())<button type="button" class="tombol tombol-kecil tombol-garis" data-copy-tamu>Salin</button><a class="tombol tombol-kecil tombol-wa" data-wa-tamu target="_blank" rel="noopener" href="https://wa.me/{{ $nomor }}?text={{ rawurlencode('Yth. '.$t->nama_tamu.' '.$link) }}">WhatsApp</a>@endif
                    <form method="post" action="{{ route('editor.tamu.hapus',[$pesanan,$t]) }}" data-konfirmasi="Hapus tamu ini?">@csrf @method('DELETE')<button class="ikon-tombol ikon-hapus" aria-label="Hapus tamu">@ikon('sampah')</button></form></div></td>
            </tr>
        @empty<tr><td colspan="5">Belum ada tamu.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    <section class="panel"><h2>Ucapan Tamu</h2>@forelse($u->ucapan as $c)<div class="ucapan-baris"><strong>{{ $c->nama_pengirim }}</strong><p>{{ $c->isi_ucapan }}</p></div>@empty<p>Belum ada ucapan.</p>@endforelse</section>
</div>
@endif
@endsection
