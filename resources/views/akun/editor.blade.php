@extends('layouts.akun')
@section('judul', 'Edit Undangan')
@section('akun')
@php $u = $undangan; @endphp
<a class="kembali" href="{{ route('akun.index') }}">@ikon('kembali') Kembali</a>
<header class="editor-kepala"><div><h1>{{ $u ? $u->pasangan() : 'Edit Undangan' }}</h1></div>
    <div class="editor-aksi">
        @if($u)@include('partials.status', ['s'=>$u->aktifPublik()?'terbit':'draft'])
        <a class="tombol tombol-kecil tombol-garis" href="{{ route('editor.pratinjau',$pesanan) }}" target="_blank" rel="noopener">Pratinjau</a>@endif
        <a class="tombol tombol-kecil" href="{{ route('editor.portal',$pesanan) }}">Portal Customer</a>
    </div>
</header>
@if(!$u)<p class="kotak-info editor-sambutan">Pembayaran berhasil — sekarang isi undanganmu. Mulai dari data mempelai dan acara, lalu simpan; tab Foto, Musik, Rekening, dan Publikasi akan terbuka setelahnya.</p>@endif
<div data-studio>
    <nav class="studio-tabs" aria-label="Editor undangan">
        <button class="tombol tombol-garis tombol-kecil" type="button" data-editor-tab="mempelai">Mempelai</button>
        <button class="tombol tombol-garis tombol-kecil" type="button" data-editor-tab="acara">Acara</button>
        @if($u)@foreach(['foto'=>'Foto','musik'=>'Musik','rekening'=>'Rekening','publikasi'=>'Publikasi'] as $id=>$label)<button class="tombol tombol-garis tombol-kecil" type="button" data-editor-tab="{{ $id }}">{{ $label }}</button>@endforeach @endif
    </nav>
    <form id="data" class="panel form" data-studio-data method="post" action="{{ route('editor.simpan', $pesanan) }}">
    @csrf @method('PUT')
    <div data-editor-panel="mempelai"><h2>Mempelai</h2><div class="grid-form">
        <label class="bidang"><span>Nama mempelai pria</span><input name="nama_pria" maxlength="100" value="{{ old('nama_pria', $u?->nama_pria) }}" required></label>
        <label class="bidang"><span>Nama mempelai wanita</span><input name="nama_wanita" maxlength="100" value="{{ old('nama_wanita', $u?->nama_wanita) }}" required></label>
        <label class="bidang"><span>Keterangan orang tua pria <em>(opsional)</em></span><input name="ortu_pria" maxlength="150" placeholder="Putra dari Bpk. … & Ibu …" value="{{ old('ortu_pria', $u?->ortu_pria) }}"></label>
        <label class="bidang"><span>Keterangan orang tua wanita <em>(opsional)</em></span><input name="ortu_wanita" maxlength="150" placeholder="Putri dari Bpk. … & Ibu …" value="{{ old('ortu_wanita', $u?->ortu_wanita) }}"></label>
    </div></div>
    <div data-editor-panel="acara"><h2>Acara</h2><div class="grid-form">
        <label class="bidang"><span>Judul acara</span><input name="judul_acara" maxlength="150" value="{{ old('judul_acara', $u?->judul_acara ?? 'Resepsi Pernikahan') }}" required></label>
        <label class="bidang"><span>Tanggal</span><input type="date" name="tanggal_acara" value="{{ old('tanggal_acara', $u?->tanggal_acara?->format('Y-m-d')) }}" required></label>
        <label class="bidang"><span>Jam mulai</span><input type="time" name="jam_mulai" value="{{ old('jam_mulai', $u ? substr($u->jam_mulai, 0, 5) : '10:00') }}" required></label>
        <label class="bidang"><span>Jam selesai <em>(opsional)</em></span><input type="time" name="jam_selesai" value="{{ old('jam_selesai', $u?->jam_selesai ? substr($u->jam_selesai, 0, 5) : '') }}"></label>
        <label class="bidang"><span>Nama tempat</span><input name="nama_tempat" maxlength="150" value="{{ old('nama_tempat', $u?->nama_tempat) }}" required></label>
        <label class="bidang"><span>Alamat</span><input name="alamat_tempat" maxlength="255" value="{{ old('alamat_tempat', $u?->alamat_tempat) }}" required></label>
        <label class="bidang"><span>Tautan Google Maps <em>(opsional)</em></span><input type="url" name="link_maps" maxlength="255" placeholder="https://maps.app.goo.gl/…" value="{{ old('link_maps', $u?->link_maps) }}"></label>
        <label class="bidang bidang-lebar"><span>Kutipan / doa <em>(opsional)</em></span><textarea name="kutipan" maxlength="255" rows="2">{{ old('kutipan', $u?->kutipan) }}</textarea></label>
    </div>
    </div>
    <div class="form-kaki">
        <input type="hidden" name="terbit" value="{{ $u?->terbit ? 1 : 0 }}">
        <button class="tombol studio-tombol">@ikon('cek') Simpan</button>
    </div>
</form>

@if($u)
    <section class="panel form studio-panel" data-editor-panel="acara"><h2>Acara Tambahan</h2>
        @foreach($u->acara as $a)<div class="panel-kepala"><div><strong>{{ $a->nama_acara }}</strong><p>{{ $a->tanggal->format('d/m/Y') }} {{ substr($a->jam_mulai,0,5) }} {{ $a->lokasi }}</p></div><form method="post" action="{{ route('editor.acara.hapus',[$pesanan,$a]) }}" data-konfirmasi="Hapus acara ini?">@csrf @method('DELETE')<button class="ikon-tombol ikon-hapus" aria-label="Hapus acara">@ikon('sampah')</button></form></div>@endforeach
        <form method="post" action="{{ route('editor.acara',$pesanan) }}" class="form">@csrf
            <div class="grid-form">
                <label class="bidang"><span>Nama acara</span><input name="nama_acara" maxlength="150" required></label>
                <label class="bidang"><span>Tanggal</span><input type="date" name="tanggal" required></label>
                <label class="bidang"><span>Jam mulai</span><input type="time" name="jam_mulai" required></label>
                <label class="bidang"><span>Jam selesai</span><input type="time" name="jam_selesai"></label>
                <label class="bidang"><span>Lokasi</span><input name="lokasi" maxlength="150" required></label>
                <label class="bidang"><span>Alamat</span><input name="alamat" maxlength="255" required></label>
                <label class="bidang"><span>Google Maps</span><input name="link_maps" type="url" maxlength="255"></label>
            </div><button class="tombol studio-tombol tombol-garis">Tambah Acara</button>
        </form>
    </section>
    <div class="studio-panel" data-editor-panel="foto">
        <section class="panel form"><h2>Foto</h2><div class="grid-form">
        @foreach(['foto_sampul'=>'Foto Sampul','foto_pria'=>'Mempelai Pria','foto_wanita'=>'Mempelai Wanita'] as $jenis=>$label)
            <div class="form studio-kartu-foto"><strong>{{ $label }}</strong>
                @if($u->{$jenis})<img class="studio-foto" src="{{ route('undangan.media',[$u,$jenis]) }}?thumb=1&v={{ substr(md5((string) $u->{$jenis}),0,10) }}" alt="{{ $label }}" width="400" height="500" loading="lazy" decoding="async">@endif
                <form class="form studio-form-foto" method="post" action="{{ route('editor.media',[$pesanan,$jenis]) }}" enctype="multipart/form-data">@csrf <label class="pilih-file"><input type="file" name="file" accept="image/jpeg,image/png,image/webp" aria-label="{{ $label }}" required data-pilih-file><span class="pilih-file-tombol">Pilih File</span><span class="pilih-file-nama" data-nama-file>Belum ada file dipilih</span></label><button class="tombol tombol-kecil studio-tombol">Simpan Foto</button></form>
                @if($u->{$jenis})<form class="studio-form-hapus" method="post" action="{{ route('editor.media.hapus',[$pesanan,$jenis]) }}">@csrf @method('DELETE')<button class="tombol tombol-kecil tombol-garis studio-tombol">Hapus Foto</button></form>@endif
            </div>
        @endforeach
        </div></section>
    <section id="galeri" class="panel">
        <div class="panel-kepala"><h2>Galeri</h2></div>
        <form class="form-sebaris studio-form-sebaris" method="post" action="{{ route('editor.foto', $pesanan) }}" enctype="multipart/form-data">
            @csrf
            <label class="pilih-file"><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" aria-label="Foto galeri" required data-pilih-file><span class="pilih-file-tombol">Pilih File</span><span class="pilih-file-nama" data-nama-file>Belum ada file dipilih</span></label>
            <input name="keterangan" maxlength="150" placeholder="Keterangan (opsional)" aria-label="Keterangan">
            <button class="tombol studio-tombol">@ikon('foto') Unggah</button>
        </form>
        <div class="galeri-grid">
            @foreach($u->galeri as $f)
                <figure>
                    <img src="{{ route('undangan.foto', [$u, $f]) }}?thumb=1&v={{ substr(md5((string) $f->url_foto),0,10) }}" alt="{{ $f->keterangan ?: 'Foto ' . $loop->iteration }}" width="400" height="400" loading="lazy" decoding="async">
                    <form method="post" action="{{ route('editor.foto.hapus', [$pesanan, $f]) }}" data-konfirmasi="Hapus foto ini?">@csrf @method('DELETE')<button class="ikon-tombol ikon-hapus" title="Hapus">@ikon('sampah')</button></form>
                </figure>
            @endforeach
        </div>
    </section>


    </div>
    <section class="panel form studio-panel" data-editor-panel="musik"><h2>Musik</h2>
        @if($u->musik)<audio controls preload="none" src="{{ route('undangan.media',[$u,'musik']) }}"></audio>@endif
        <form method="post" action="{{ route('editor.media',[$pesanan,'musik']) }}" enctype="multipart/form-data" class="form-sebaris studio-form-sebaris">@csrf <label class="pilih-file"><input type="file" name="file" accept="audio/mpeg,.mp3" aria-label="Pilih musik" required data-pilih-file><span class="pilih-file-tombol">Pilih File</span><span class="pilih-file-nama" data-nama-file>Belum ada file dipilih</span></label><button class="tombol studio-tombol">Simpan Musik</button></form>
        @if($u->musik)<form class="studio-form-hapus-musik" method="post" action="{{ route('editor.media.hapus',[$pesanan,'musik']) }}">@csrf @method('DELETE')<button class="tombol tombol-garis studio-tombol">Hapus Musik</button></form>@endif
    </section>
    <section id="hadiah" class="panel studio-panel" data-editor-panel="rekening">
        <div class="panel-kepala"><h2>Amplop digital</h2></div>
        <form class="form-sebaris studio-form-sebaris" method="post" action="{{ route('editor.rekening', $pesanan) }}">
            @csrf
            <input name="nama_bank" maxlength="50" placeholder="Bank / e-wallet" required aria-label="Nama bank">
            <input name="nomor_rekening" maxlength="30" inputmode="numeric" placeholder="Nomor rekening" required aria-label="Nomor rekening">
            <input name="atas_nama" maxlength="100" placeholder="Atas nama" required aria-label="Atas nama">
            <button class="tombol studio-tombol">@ikon('plus') Tambah</button>
        </form>
        <div class="kartu-rekening">
            @forelse($u->rekening as $r)
                <div class="rek">
                    <span class="rek-bank">{{ $r->nama_bank }}</span>
                    <strong class="mono">{{ $r->nomor_rekening }}</strong>
                    <small>a.n. {{ $r->atas_nama }} · {{ $r->amplop->count() }} konfirmasi · @rupiah($r->amplop->sum('nominal'))</small>
                    <form method="post" action="{{ route('editor.rekening.hapus', [$pesanan, $r]) }}" data-konfirmasi="Hapus rekening ini?">@csrf @method('DELETE')<button class="ikon-tombol ikon-hapus" title="Hapus">@ikon('sampah')</button></form>
                </div>
            @empty
                <p class="teks-redup">Belum ada rekening.</p>
            @endforelse
        </div>
    </section>


    <section class="panel form studio-panel" data-editor-panel="publikasi"><h2>Publikasi</h2>
        <form method="post" action="{{ route('editor.publikasi',$pesanan) }}" class="form">@csrf @method('PUT')
            <input type="hidden" name="terbit" value="0"><label class="saklar"><input type="checkbox" name="terbit" value="1" @checked($u->terbit)><span></span> Terbitkan Undangan</label><button class="tombol">Simpan</button>
        </form>
        @if($u->aktif_sampai)<p>Aktif sampai {{ $u->aktif_sampai->translatedFormat('d M Y') }}</p>@endif
        @if($u->aktifPublik())<button class="tombol tombol-garis" data-salin="{{ route('undangan.tampil',$u) }}">Salin Tautan</button>@endif
    </section>
@endif
</div>
@endsection
