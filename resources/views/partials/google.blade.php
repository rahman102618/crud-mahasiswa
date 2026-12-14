@if(config('nesatech.google.id') && config('nesatech.google.secret'))
    <a class="tombol-google" href="{{ route('google', isset($tujuan) && $tujuan === 'daftar' ? ['tujuan' => 'daftar'] : []) }}">@ikon('google') <span>{{ $teks ?? 'Masuk dengan Google' }}</span></a>
@else
    <span class="tombol-google nonaktif" aria-disabled="true">@ikon('google') <span>{{ $teks ?? 'Masuk dengan Google' }}</span></span>
@endif
<div class="pemisah"><span>atau</span></div>
