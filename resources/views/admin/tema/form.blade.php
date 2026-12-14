@extends('layouts.admin')
@section('judul', $tema->exists ? 'Ubah tema' : 'Tema baru')
@section('isi')
<a class="kembali" href="{{ route('admin.tema.index') }}">@ikon('kembali') Kembali</a>
<div class="halaman-kepala"><h1>{{ $tema->exists ? $tema->nama_template : 'Tema baru' }}</h1></div>
<form class="kartu form-adm" method="post" action="{{ $tema->exists ? route('admin.tema.update', $tema) : route('admin.tema.store') }}">
    @csrf @if($tema->exists) @method('PUT') @endif
    <div class="grid-2">
        <label>Nama tema<input name="nama_template" maxlength="100" value="{{ old('nama_template', $tema->nama_template) }}" required></label>
        <label>Kategori<select name="id_kategori" required>@foreach($kategori as $k)<option value="{{ $k->id_kategori }}" @selected(old('id_kategori', $tema->id_kategori) == $k->id_kategori)>{{ $k->nama_kategori }}</option>@endforeach</select></label>
        <label>Status<select name="status" required>@foreach(\App\Models\Template::STATUS as $v => $l)<option value="{{ $v }}" @selected(old('status', $tema->status) === $v)>{{ $l }}</option>@endforeach</select></label>
        <label>Folder desain<select name="tema" required>@foreach(config('nesatech.tema') as $v => $l)<option value="{{ $v }}" @selected(old('tema', $tema->tema) === $v)>{{ $l }}</option>@endforeach</select></label>
        <label>Gaya<select name="gaya">@foreach(['modern', 'elegan', 'romantis'] as $v)<option value="{{ $v }}" @selected(old('gaya', $tema->gaya) === $v)>{{ ucfirst($v) }}</option>@endforeach</select></label>
        <label>Warna<select name="warna">@foreach(['sage', 'navy', 'blush', 'beige'] as $v)<option value="{{ $v }}" @selected(old('warna', $tema->warna) === $v)>{{ ucfirst($v) }}</option>@endforeach</select></label>
        <label>Harga normal (Rp)<input type="number" name="harga" min="1000" step="500" value="{{ old('harga', $tema->harga) }}" required></label>
        <label>Diskon (%)<input type="number" name="diskon_persen" min="0" max="90" value="{{ old('diskon_persen', $tema->diskon_persen) }}" required></label>
        <label>Urutan tampil<input type="number" name="urutan" min="0" max="999" value="{{ old('urutan', $tema->urutan ?? 0) }}" required></label>
        <label class="lebar">Deskripsi<textarea name="deskripsi" rows="3" maxlength="500">{{ old('deskripsi', $tema->deskripsi) }}</textarea></label>
    </div>
    <div class="form-adm-kaki"><button class="tbl">@ikon('cek') Simpan</button></div>
</form>
@endsection
