@extends('layouts.admin')
@section('judul', 'Review')
@section('isi')
<div class="halaman-kepala"><div><h1>Review</h1><p class="redup">Sembunyikan ulasan yang tidak pantas</p></div></div>
<div class="grid-ulasan">
    @forelse($reviews as $r)
        <article class="kartu ulasan-adm {{ $r->tampil ? '' : 'tersembunyi' }}">
            <div class="kartu-kepala"><span class="bintang">{{ str_repeat('★', $r->rating) }}<i>{{ str_repeat('★', 5 - $r->rating) }}</i></span><span class="mono">{{ $r->created_at->translatedFormat('d M Y') }}</span></div>
            <p>{{ $r->komentar }}</p>
            <div class="tema-adm-kaki">
                <span class="redup">{{ $r->pesanan->pengguna->nama }} · {{ $r->pesanan->template->nama_template }}</span>
                <form method="post" action="{{ route('admin.review.moderasi', $r) }}">@csrf @method('PATCH')<input type="hidden" name="tampil" value="{{ $r->tampil ? 0 : 1 }}">
                    <button class="tbl tbl-kecil {{ $r->tampil ? 'tbl-garis' : '' }}">{{ $r->tampil ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
            </div>
        </article>
    @empty
        <p class="kosong-kecil">Belum ada review.</p>
    @endforelse
</div>
{{ $reviews->links() }}
@endsection
