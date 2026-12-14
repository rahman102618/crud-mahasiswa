@extends('layouts.admin')
@section('judul', 'Tema')
@section('isi')
<div class="halaman-kepala">
    <div><h1>Tema</h1><p class="redup">Aktif = bisa dipesan · Segera hadir = tampil terkunci · Draft = tersembunyi</p></div>
    <a class="tbl" href="{{ route('admin.tema.create') }}">@ikon('plus') Tema baru</a>
</div>
<div class="grid-tema">
    @foreach($tema as $t)
        <article class="kartu tema-adm tema-{{ $t->status }}">
            <div class="kartu-kepala"><h2>{{ $t->nama_template }}</h2>@include('admin._status', ['s' => $t->status])</div>
            <p class="redup">{{ $t->kategori->nama_kategori }} · {{ ucfirst($t->gaya) }} · {{ $t->warna }} · folder <span class="mono">{{ $t->tema }}</span></p>
            <div class="harga-adm"><del>@rupiah($t->harga)</del><span class="pil pil-merah">-{{ $t->diskon_persen }}%</span><strong>@rupiah($t->hargaAkhir())</strong></div>
            <div class="tema-adm-kaki">
                <span class="mono">{{ $t->pesanan_count }} pesanan · urutan {{ $t->urutan }}</span>
                <div class="aksi-baris">
                    @if($t->status === 'aktif')<a class="ikon-tbl" href="{{ route('tema.contoh', $t) }}" target="_blank" title="Contoh">@ikon('mata')</a>@endif
                    <a class="ikon-tbl" href="{{ route('admin.tema.edit', $t) }}" title="Ubah">@ikon('gear')</a>
                    <form method="post" action="{{ route('admin.tema.destroy', $t) }}" data-konfirmasi="Hapus tema {{ $t->nama_template }}?">@csrf @method('DELETE')<button class="ikon-tbl ikon-tolak" title="Hapus">@ikon('sampah')</button></form>
                </div>
            </div>
        </article>
    @endforeach
</div>
@endsection
