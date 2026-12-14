{{-- Form ulasan satu pesanan lunas. Rating + komentar bisa diubah kapan saja. --}}
<div class="form-ulasan-bungkus">
    <form class="form-ulasan" method="post" action="{{ route('review.store', $pesanan) }}">
        @csrf
        <div class="form-ulasan-kepala">
            <div>
                <h3>{{ $pesanan->review ? 'Ulasanmu' : 'Beri ulasan' }}</h3>
                <p>{{ $pesanan->review ? 'Rating dan komentar bisa kamu ubah kapan saja.' : 'Ceritakan pengalamanmu — ulasan tampil di beranda NESATECH.' }}</p>
            </div>
            @if($pesanan->review)
                <span class="ulasan-saat-ini" aria-label="Rating saat ini {{ $pesanan->review->rating }} dari 5">{{ str_repeat('★', $pesanan->review->rating) }}<span>{{ str_repeat('★', 5 - $pesanan->review->rating) }}</span></span>
            @endif
        </div>
        <div class="baris-bintang">
            <div class="pilih-bintang" role="radiogroup" aria-label="Pilih rating 1 sampai 5 bintang">
                @foreach(range(5, 1) as $n)
                    <input type="radio" id="ulasan-{{ $pesanan->getKey() }}-{{ $n }}" name="rating" value="{{ $n }}" @checked(old('rating', $pesanan->review?->rating) == $n) required><label for="ulasan-{{ $pesanan->getKey() }}-{{ $n }}" title="{{ $n }} bintang" aria-label="{{ $n }} bintang">★</label>
                @endforeach
            </div>
            <span class="pilih-bintang-label" data-label-rating>Pilih bintang</span>
        </div>
        <label class="bidang"><span>Komentar</span>
            <textarea name="komentar" maxlength="350" rows="3" required placeholder="Mis. Editornya gampang dipakai, hasil undangannya bagus…">{{ old('komentar', $pesanan->review?->komentar) }}</textarea>
        </label>
        <div class="form-ulasan-aksi">
            <button class="tombol tombol-kecil">@ikon('bintang') {{ $pesanan->review ? 'Simpan perubahan' : 'Kirim ulasan' }}</button>
        </div>
    </form>
    @if($pesanan->review)
        <form class="form-ulasan-hapus" method="post" action="{{ route('review.hapus', $pesanan) }}" data-konfirmasi="Hapus ulasan ini?">
            @csrf @method('DELETE')
            <button class="tombol-hapus-ulasan" type="submit">@ikon('sampah') Hapus ulasan</button>
        </form>
    @endif
</div>
