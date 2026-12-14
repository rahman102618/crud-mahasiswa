@if($item->bisaDibatalkan())
    <form method="post" action="{{ route('pesanan.batal', $item) }}" class="batal-pesanan" data-konfirmasi="Batalkan pesanan ini?">
        @csrf
        <button type="submit" class="tombol tombol-kecil tombol-hantu tombol-batal">Batalkan pesanan</button>
    </form>
@endif
