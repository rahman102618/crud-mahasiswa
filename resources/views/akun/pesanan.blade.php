@extends('layouts.akun')
@section('judul', 'Pembayaran')
@section('akun')
<a class="kembali" href="{{ route('akun.index') }}">@ikon('kembali') Kembali</a>
<header class="kepala-seksi kepala-kecil">
    <div>
        <p class="mono">{{ $pesanan->kode_pesanan }}</p>
        <h1>{{ $pesanan->template->nama_template }}</h1>
    </div>
    @include('partials.status', ['s' => $pesanan->status])
</header>

<div class="dua-panel">
    <section class="panel">
        <h2>Rincian</h2>
        <dl class="rincian">
            <dt>Harga tema</dt><dd>@rupiah($pesanan->harga_normal)</dd>
            <dt>Diskon</dt><dd class="merah">-{{ $pesanan->diskon_persen }}% (@rupiah($pesanan->harga_normal - $pesanan->total_harga))</dd>
            <dt class="total">Total</dt><dd class="total">{{ $pesanan->total_harga ? '' : 'Gratis · ' }}@rupiah($pesanan->total_harga)</dd>
        </dl>
        @if($pesanan->pembayaran->isNotEmpty())
            <h3 class="sub">Riwayat bayar</h3>
            <ul class="riwayat">
                @foreach($pesanan->pembayaran->sortByDesc('id_pembayaran') as $b)
                    <li><span>{{ strtoupper(str_replace('_', ' ', $b->metode)) }} · {{ $b->tanggal_bayar->translatedFormat('d M H:i') }}</span>
                        @include('partials.status', ['s' => $b->status])
                        @if($b->bukti)<a href="{{ route('pembayaran.bukti', $b) }}" target="_blank">Bukti</a>@endif</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="panel checkout-panel">
        @php
            $menunggu = $pesanan->pembayaran->contains('status', 'menunggu');
            $online = $pesanan->pembayaran->contains(fn($b)=>$b->status==='menunggu' && $b->metode==='midtrans');
            $snapAktif = config('midtrans.client_key') && config('midtrans.server_key');
            $manualQris = !$online && config('nesatech.qris');
            $manualTransfer = !$online && $situs['transfer'];
            $kanal = ['other_qris'=>['QRIS','qris'],'bca_va'=>['BCA','bca'],'bni_va'=>['BNI','bni'],'bri_va'=>['BRI','bri'],'echannel'=>['Mandiri','mandiri'],'permata_va'=>['Permata','permata'],'gopay'=>['GoPay','gopay']];
        @endphp
        @if($pesanan->status === 'pending' && (!$menunggu || $online))
            <h2>Metode pembayaran</h2>
            @if($snapAktif)
                <fieldset class="metode-bayar" aria-label="Metode pembayaran">
                    @foreach($kanal as $kode=>[$nama,$logo])
                        <label><input type="radio" name="kanal_bayar" value="{{ $kode }}" @checked($loop->first)><span class="nama-metode">{{ $nama }}</span>@include('partials.logo-bayar', ['logo'=>$logo])</label>
                    @endforeach
                </fieldset>
                <div class="bayar-total"><span>Total pembayaran</span><strong>@rupiah($pesanan->total_harga)</strong></div>
                <p class="bayar-privasi">Dengan melanjutkan, data transaksi akan diproses sesuai <a href="{{ route('privasi') }}" target="_blank" rel="noopener">Kebijakan Privasi NESATECH</a> dan <a href="https://midtrans.com/privacy-notice" target="_blank" rel="noopener">Pemberitahuan Privasi Midtrans</a>.</p>
                @if($online)
                    <div class="tunggu-bayar" data-poll-cek="{{ route('pembayaran.midtrans.cek', $pesanan) }}" role="status" aria-live="polite">
                        <span class="tunggu-ikon" aria-hidden="true"><i></i><i></i><i></i></span>
                        <div><strong>Menunggu pembayaran…</strong>
                        <small>Status dicek otomatis. Begitu terbayar, kamu langsung masuk menu mengisi undangan — tidak perlu menekan apa pun.</small></div>
                        <button class="tunggu-cek" type="button" data-cek-status="{{ route('pembayaran.midtrans.cek', $pesanan) }}">Cek sekarang</button>
                    </div>
                @endif
                <div class="bayar-aksi"><button class="tombol tombol-penuh" type="button" data-midtrans="{{ route('pembayaran.midtrans', $pesanan) }}" data-cek="{{ route('pembayaran.midtrans.cek', $pesanan) }}">{{ $online ? 'Lanjutkan pembayaran' : 'Bayar Sekarang' }} @ikon('panah')</button></div>
            @else
                <form method="post" action="{{ route('pembayaran.store', $pesanan) }}" enctype="multipart/form-data" data-bayar-manual>
                    @csrf
                    @php $pilihanManual = old('metode', $manualQris ? 'qris' : ($manualTransfer ? 'transfer_bank' : '')); @endphp
                    <fieldset class="metode-bayar" aria-label="Metode pembayaran">
                        @foreach($kanal as $kode=>[$nama,$logo])
                            @if($kode === 'other_qris' && $manualQris)
                                <label><input type="radio" name="metode" value="qris" @checked($pilihanManual === 'qris') required><span class="nama-metode">QRIS</span>@include('partials.logo-bayar', ['logo'=>'qris'])</label>
                            @else
                                <label><input type="radio" disabled><span class="nama-metode">{{ $nama }}</span>@include('partials.logo-bayar', ['logo'=>$logo])</label>
                            @endif
                        @endforeach
                        @if($manualTransfer)
                            <label><input type="radio" name="metode" value="transfer_bank" @checked($pilihanManual === 'transfer_bank') required><span class="nama-metode">Transfer bank (manual)</span>@ikon('kartu')</label>
                        @endif
                    </fieldset>
                    <p class="metode-catatan">Pembayaran otomatis belum tersedia.</p>
                    @if($manualQris)<div class="bayar-detail" data-detail-metode="qris" @if($pilihanManual !== 'qris') hidden @endif><img class="qris" src="{{ asset(config('nesatech.qris')) }}" alt="QRIS NESATECH"></div>@endif
                    @if($manualTransfer)<div class="bayar-detail" data-detail-metode="transfer_bank" @if($pilihanManual !== 'transfer_bank') hidden @endif><p class="kotak-info">{{ $situs['transfer'] }}</p></div>@endif
                    @if($manualQris || $manualTransfer)
                        <div class="bayar-aksi" data-aksi-manual>
                            <label class="bidang"><span>Bukti bayar</span><input type="file" name="bukti" accept="image/jpeg,image/png,image/webp" required></label>
                            <div class="bayar-total"><span>Total pembayaran</span><strong>@rupiah($pesanan->total_harga)</strong></div>
                            <p class="bayar-privasi">Data pembayaran diproses sesuai <a href="{{ route('privasi') }}" target="_blank" rel="noopener">Kebijakan Privasi NESATECH</a>.</p>
                            <button class="tombol tombol-penuh">Kirim bukti @ikon('panah')</button>
                        </div>
                    @else
                        <a class="tombol tombol-garis tombol-penuh" href="{{ \App\Models\Pengaturan::waLink('Halo admin, saya ingin menanyakan pembayaran ' . $pesanan->kode_pesanan) }}" target="_blank" rel="noopener">Hubungi admin</a>
                    @endif
                </form>
            @endif
        @elseif($menunggu)
            <h2>Sedang diperiksa</h2>
            <p class="teks-redup">Admin memverifikasi pembayaranmu. Biasanya kurang dari 24 jam.</p>
            <a class="tombol tombol-wa" href="{{ \App\Models\Pengaturan::waLink('Halo admin, mohon cek pembayaran ' . $pesanan->kode_pesanan) }}" target="_blank" rel="noopener">@ikon('wa') Ingatkan admin</a>
        @elseif($pesanan->status === 'lunas')
            <div class="sukses-bayar"><span class="sukses-cek" aria-hidden="true">@ikon('cek')</span><div><strong>Pembayaran berhasil</strong><small>Pesanan lunas — undanganmu siap diisi.</small></div></div>
            <h2>Undangan</h2>
            <p class="teks-redup">{{ $pesanan->undangan ? ($pesanan->undangan->aktifPublik() ? 'Sudah terbit.' : ($pesanan->undangan->terbit ? 'Kedaluwarsa.' : 'Masih draft.')) : 'Belum diisi.' }}</p>
            <a class="tombol tombol-penuh" href="{{ route('editor', $pesanan) }}">@ikon('surat') {{ $pesanan->undangan ? 'Edit undangan' : 'Isi undangan' }}</a>
            <a class="tombol tombol-penuh tombol-garis" style="margin-top:8px" href="{{ route('editor.portal', $pesanan) }}">Portal Customer</a>
        @else
            <h2>Dibatalkan</h2>
            <p class="teks-redup">Pesanan ini tidak aktif.</p>
        @endif
        @include('partials.batal-pesanan', ['item' => $pesanan])
    </section>
</div>

@if($pesanan->status === 'lunas')
    <section class="panel panel-ulasan">
        @include('partials.form-ulasan', ['pesanan' => $pesanan])
    </section>
@endif
@endsection
