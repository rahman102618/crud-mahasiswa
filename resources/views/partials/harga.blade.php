{{-- $t = Template --}}
<div class="harga">
    @if($t->diskon_persen > 0)
        <span class="harga-lama"><del>@rupiah($t->harga)</del></span>
        <span class="lencana-diskon">-{{ $t->diskon_persen }}%</span>
    @endif
    <strong class="harga-baru">@rupiah($t->hargaAkhir())</strong>
</div>
