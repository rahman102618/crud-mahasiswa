@php
    $kategoriTema = $tema->pluck('kategori')->filter()->unique('id_kategori');
    $palet = ['sage' => ['#6f8f76', '#e7eee2'], 'navy' => ['#2c3e63', '#cdd8ec'], 'blush' => ['#b9787a', '#f5e0dc'], 'beige' => ['#a8885c', '#f1e8d8']];
@endphp
<div data-katalog @if($beranda ?? false) data-tema-batch @endif>
    @unless($beranda ?? false)
    <div class="filter-tema" aria-label="Kategori tema"><button type="button" class="aktif" aria-pressed="true" data-kategori="semua">Semua</button>
    @foreach($kategoriTema as $k)<button type="button" aria-pressed="false" data-kategori="{{ $k->id_kategori }}">{{ $k->nama_kategori }}</button>@endforeach</div>
    @endunless
    <div class="daftar-tema katalog-grid @if($beranda ?? false) daftar-tema-batch @endif">
    @forelse($tema as $t)
        @php [$a, $b] = $palet[$t->warna] ?? $palet['sage']; @endphp
        <article class="katalog-kartu" data-jenis="{{ $t->id_kategori }}" data-reveal style="--wa:{{ $a }};--wb:{{ $b }};--i:{{ $loop->index % 4 }}">
            <div class="katalog-foto warna-{{ $t->warna }}">
                @if($t->status === 'aktif')
                    <img src="{{ ($t->foto_url ?: asset('img/selaras-preview.webp')) . '?v=20261213c' }}" alt="{{ $t->nama_template }}" loading="lazy" width="480" height="480">
                    @if($t->diskon_persen)<span class="stiker-diskon diskon-kartu">-{{ $t->diskon_persen }}%</span>@endif
                @else
                    <div class="segera-seni" aria-hidden="true"><span class="segera-lingkar"></span><span class="segera-garis"></span><span class="segera-huruf">{{ \Illuminate\Support\Str::substr($t->nama_template, 0, 1) }}</span></div>
                @endif
            </div>
            <div class="katalog-info"><h3>{{ $t->nama_template }}</h3>
                @if($t->status === 'aktif')
                    @include('partials.harga', ['t' => $t])
                    <a class="tombol tombol-kecil tombol-penuh tombol-garis" href="{{ route('tema.contoh', $t) }}">Lihat Contoh</a>
                    @guest
                        <a class="tombol tombol-kecil tombol-penuh" href="{{ route('login', ['tema' => $t->slug]) }}">Pesan</a>
                    @else
                        @unless(auth()->user()->isAdmin())
                            @if(request()->boolean('klaim') && $situs['klaim_aktif'] && auth()->user()->emailUnesa() && auth()->user()->emailTerverifikasi() && !auth()->user()->klaim)
                                <form method="post" action="{{ route('klaim') }}" data-aman>@csrf @include('partials.hp')<input type="hidden" name="id_template" value="{{ $t->getKey() }}"><button class="tombol tombol-kecil tombol-penuh">Klaim Gratis</button></form>
                            @else
                                <form method="post" action="{{ route('pesanan.buat', $t) }}" data-aman>@csrf @include('partials.hp')<button class="tombol tombol-kecil tombol-penuh">Pesan</button></form>
                            @endif
                        @endunless
                    @endguest
                @else <span class="teks-redup">Segera Hadir</span> @endif
            </div>
        </article>
    @empty <p>Belum ada tema.</p> @endforelse
    </div>
    @if($beranda ?? false)
        <div class="tema-muat">
            <button type="button" class="tombol tombol-muat-tema" data-muat-tema>Muat tema lagi <span data-sisa-tema></span> @ikon('panah')</button>
            <p class="tema-muat-info" data-info-tema aria-live="polite"></p>
        </div>
        <noscript><style>.daftar-tema-batch .katalog-kartu{display:flex!important}.tema-muat{display:none}</style></noscript>
    @endif
</div>
