@php
    $u = $undangan;
    $mini = request()->boolean('mini');
    $mulai = \Illuminate\Support\Carbon::parse($u->tanggal_acara->format('Y-m-d') . ' ' . substr($u->jam_mulai, 0, 5), 'Asia/Jakarta');
    $selesai = $u->jam_selesai ? \Illuminate\Support\Carbon::parse($u->tanggal_acara->format('Y-m-d') . ' ' . substr($u->jam_selesai, 0, 5), 'Asia/Jakarta') : $mulai->copy()->addHours(3);
    $kalender = 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $u->judul_acara . ' ' . $u->pasangan(),
        'dates' => $mulai->format('Ymd\THis') . '/' . $selesai->format('Ymd\THis'), 'ctz' => 'Asia/Jakarta',
        'location' => $u->nama_tempat . ', ' . $u->alamat_tempat,
    ]);
    $bisaIsi = $mode === 'publik' && $tamu && $tamu->exists;
    $aset = fn ($f) => asset('desain/sakura-pink/asli/' . $f);
    $jam = fn ($j) => str_replace(':', '.', substr((string) $j, 0, 5));
    $mapsOk = $u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#fff3f6">
  <title>{{ $u->pasangan() }}</title>
  <meta name="description" content="{{ $u->judul_acara }} {{ $u->pasangan() }}, {{ $u->tanggal_acara->translatedFormat('j F Y') }} di {{ $u->nama_tempat }}.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400;0,500;1,400&family=Pinyon+Script&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <link href="{{ $aset('style.css') }}" rel="stylesheet">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
    <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
    <style>
    .bilah-contoh{position:fixed;inset:0 0 auto;z-index:3000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(142,38,70,.92);color:#fff;font-size:.84rem;font-family:system-ui,sans-serif;backdrop-filter:blur(8px)}
    .bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
    .bilah-contoh .bc-nama{opacity:.75}
    .bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#8e2646;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
    .bilah-contoh del{color:#b1392f;font-weight:500}
    .bilah-contoh .ikon{width:1.1em;height:1.1em;flex:none}
    .bilah-draft{background:#8a5a16}
    @@media (max-width:480px){.bilah-contoh .bc-nama{display:none}}
    .toast-nesa{position:fixed;left:50%;top:56px;transform:translateX(-50%);z-index:3100;background:#8e2646;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;font-family:system-ui,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
    .toast-nesa.toast-galat{background:#9d2c22}
    .hp{position:absolute !important;left:-10000px;width:1px;height:1px;overflow:hidden}
    
    .arch-placeholder{aspect-ratio:2/3;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1rem;background:radial-gradient(circle at 50% 35%,#fff 0%,var(--blush) 75%)}
    .arch-placeholder svg{width:46%;height:auto}
    .arch-placeholder .inisial-besar{font-family:"Pinyon Script",cursive;font-size:3rem;color:var(--rose-deep);line-height:1}
    .hitung-baris{display:flex;justify-content:center;gap:.8rem;flex-wrap:wrap}
    .hitung-kotak{min-width:70px;padding:1rem .5rem;background:var(--white);border:1px solid var(--petal);border-radius:12px;box-shadow:0 8px 24px rgba(142,38,70,.08)}
    .hitung-kotak b{display:block;font-size:1.9rem;font-weight:500;color:var(--rose-deep);line-height:1.1}
    .hitung-kotak span{font-size:.85rem;font-style:italic}
    .nesa-galeri{display:grid;grid-template-columns:repeat(2,1fr);gap:.8rem;max-width:640px;margin:0 auto}
    .nesa-galeri figure{margin:0;overflow:hidden;border-radius:12px;border:1px solid var(--petal)}
    .nesa-galeri img{width:100%;height:100%;aspect-ratio:1;object-fit:cover;display:block}
    .kartu-rekening{max-width:420px;margin:0 auto 1rem;padding:1.6rem 1.2rem;background:var(--white);border:1px solid var(--petal);border-radius:16px;box-shadow:0 8px 24px rgba(142,38,70,.08);text-align:center}
    .kartu-rekening small{display:block;letter-spacing:.15em;text-transform:uppercase;color:var(--rose)}
    .kartu-rekening strong{display:block;font-size:1.5rem;font-weight:500;color:var(--rose-deep);margin:.3rem 0}
    .konfirmasi-amplop{max-width:420px;margin:0 auto;text-align:left}
    .konfirmasi-amplop summary{cursor:pointer;text-align:center;color:var(--rose-deep);margin-bottom:1rem}
    .musik-nesa{position:fixed;right:16px;bottom:16px;z-index:2500;width:46px;height:46px;border-radius:50%;border:1px solid var(--rose);background:var(--rose);color:#fff;font-size:1.1rem;cursor:pointer;box-shadow:0 8px 20px rgba(142,38,70,.3)}

    </style>

</head>

<body class="locked mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">

@if($mode === 'contoh' && !$mini)
    <nav class="bilah-contoh" aria-label="Pratinjau tema">
        <a href="{{ route('tema.index') }}">@ikon('kembali') Tema</a>
        <span class="bc-nama">Contoh · {{ $template->nama_template }}</span>
        @auth
            @unless(auth()->user()->isAdmin())
                <form method="post" action="{{ route('pesanan.buat', $template) }}" data-aman>@csrf @include('partials.hp')
                    <button><del>@rupiah($template->harga)</del> @rupiah($template->hargaAkhir()) · Pesan</button></form>
            @endunless
        @else
            <a class="bc-pesan" href="{{ route('login', ['tema' => $template->slug]) }}"><del>@rupiah($template->harga)</del> @rupiah($template->hargaAkhir()) · Pesan</a>
        @endauth
    </nav>
@elseif($mode === 'pratinjau')
    <nav class="bilah-contoh bilah-draft"><a href="{{ route('editor', $u->pesanan) }}">@ikon('kembali') Editor</a><span>Pratinjau {{ $u->terbit ? '' : '· belum terbit' }}</span></nav>
@endif

@if(session('pesan_sukses') || $errors->any())
    <div class="toast-nesa {{ $errors->any() ? 'toast-galat' : '' }}" role="status" data-toast>{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif

@if($u->musik && !$mini)
  <audio id="musikNesa" loop preload="none" src="{{ route('undangan.media',[$u,'musik']) }}"></audio>
  <button type="button" class="musik-nesa" id="musikNesaBtn" aria-label="Putar atau jeda musik" hidden>&#9835;</button>
@endif


  
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="mawar" viewBox="0 0 100 100">
      
      <g fill="#f6c1d0" stroke="#d9758f" stroke-width="1">
        <circle cx="50" cy="24" r="22"/>
        <circle cx="74.7" cy="41.9" r="22"/>
        <circle cx="60.3" cy="71" r="22"/>
        <circle cx="39.7" cy="71" r="22"/>
        <circle cx="25.3" cy="41.9" r="22"/>
      </g>
      
      <g fill="#e58aa5" stroke="#c2486b" stroke-width="1">
        <circle cx="58.2" cy="38.7" r="14"/>
        <circle cx="63.3" cy="54.3" r="14"/>
        <circle cx="50" cy="64" r="14"/>
        <circle cx="36.7" cy="54.3" r="14"/>
        <circle cx="41.8" cy="38.7" r="14"/>
      </g>
      
      <circle cx="50" cy="50" r="11" fill="#c2486b"/>
      <path d="M50 50m-4 0a4 4 0 1 1 4 4a8 8 0 1 1-8-8" fill="none" stroke="#fff" stroke-opacity="0.6" stroke-width="1.3"/>
    </symbol>

    
    <symbol id="daun" viewBox="0 0 60 100">
      <path d="M30 2C58 30 58 70 30 98C2 70 2 30 30 2Z" fill="#b9d3b0" stroke="#7da679" stroke-width="1.2"/>
      <path d="M30 10V92M30 40L18 28M30 40L42 28M30 62L16 48M30 62L44 48" fill="none" stroke="#7da679" stroke-width="1" stroke-linecap="round"/>
    </symbol>
  </svg>

  
  <section id="cover" class="cover" aria-label="Sampul undangan">
    <div class="hiasan kiri-atas" aria-hidden="true">
      <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
      <svg class="besar"><use href="#mawar"/></svg>
      <svg class="kecil"><use href="#mawar"/></svg>
    </div>
    <div class="hiasan kanan-atas" aria-hidden="true">
      <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
      <svg class="besar"><use href="#mawar"/></svg>
      <svg class="kecil"><use href="#mawar"/></svg>
    </div>
    <div class="hiasan kiri-bawah" aria-hidden="true">
      <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
      <svg class="besar"><use href="#mawar"/></svg>
      <svg class="kecil"><use href="#mawar"/></svg>
    </div>
    <div class="hiasan kanan-bawah" aria-hidden="true">
      <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
      <svg class="besar"><use href="#mawar"/></svg>
      <svg class="kecil"><use href="#mawar"/></svg>
    </div>

    <div class="cover-bingkai" aria-hidden="true"></div>

    <div class="cover-isi">
      <p class="cover-sub">Undangan Pernikahan</p>
      <h1 class="names">{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</h1>
      <p class="cover-date">{{ $u->tanggal_acara->translatedFormat('j F Y') }}</p>
      <div class="guest-box">
        <small>Kepada Yth.</small>
        <strong id="guestName">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong>
      </div>
      <div>
        <button id="openBtn" type="button" class="btn btn-rose btn-lg">Buka undangan</button>
      </div>
    </div>
  </section>

  <main>
    
    <header class="hero" id="home">
      <div class="hiasan kanan-atas" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>
      <div class="hiasan kiri-atas" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>
      <div class="hiasan kiri-bawah" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>
      <div class="hiasan kanan-bawah" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>

      <div class="container text-center">
        <div class="arch-wrap">
          <figure class="arch">
            @if($u->foto_sampul)<img src="{{ route('undangan.media',[$u,'foto_sampul']) }}" alt="{{ $u->pasangan() }}">@else<div class="arch-placeholder" aria-hidden="true"><svg><use href="#mawar"/></svg><span class="inisial-besar">{{ \Illuminate\Support\Str::substr($u->nama_pria,0,1) }} &amp; {{ \Illuminate\Support\Str::substr($u->nama_wanita,0,1) }}</span></div>@endif
          </figure>
          <svg class="pita atas" aria-hidden="true"><use href="#mawar"/></svg>
          <svg class="pita kiri" aria-hidden="true"><use href="#mawar"/></svg>
          <svg class="pita kanan" aria-hidden="true"><use href="#mawar"/></svg>
        </div>
        <p class="lead-text">Dengan penuh sukacita, kami mengundang Anda ke hari pernikahan kami</p>
        <h2 class="names">{{ $u->nama_pria }} <span>&amp;</span> {{ $u->nama_wanita }}</h2>
      </div>
    </header>

    
    <section class="section section-kutipan" id="kutipan">
      <div class="container text-center">
        <svg class="ikon-mawar" aria-hidden="true"><use href="#mawar"/></svg>
        <blockquote class="kutipan">
          <p>{{ $u->kutipan ?: 'Dua jalan yang berbeda dipertemukan, lalu kami memilih melangkah ke satu arah yang sama.' }}</p>
        </blockquote>
      </div>
    </section>

    
    <section class="section bg-blush" id="mempelai">
      <div class="container text-center">
        <div class="pembatas" aria-hidden="true"><span></span><svg class="dk kiri"><use href="#daun"/></svg><svg class="dm"><use href="#mawar"/></svg><svg class="dk kanan"><use href="#daun"/></svg><span></span></div>
        <h2 class="section-title">Mempelai</h2>
        <div class="row gy-5 justify-content-center align-items-center">
          <div class="col-md-5">
            @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" style="width:130px;height:130px;object-fit:cover;border-radius:50%;border:4px solid #fff;box-shadow:0 8px 20px rgba(142,38,70,.2);margin:0 auto 1rem">@endif
            <h3 class="person">{{ $u->nama_pria }}</h3>
            @if($u->ortu_pria)<p class="parents">{{ $u->ortu_pria }}</p>@endif
          </div>
          <div class="col-md-2 amp" aria-hidden="true">&amp;</div>
          <div class="col-md-5">
            @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" style="width:130px;height:130px;object-fit:cover;border-radius:50%;border:4px solid #fff;box-shadow:0 8px 20px rgba(142,38,70,.2);margin:0 auto 1rem">@endif
            <h3 class="person">{{ $u->nama_wanita }}</h3>
            @if($u->ortu_wanita)<p class="parents">{{ $u->ortu_wanita }}</p>@endif
          </div>
        </div>
      </div>
    </section>

    
    <section class="section" id="acara">
      <div class="hiasan mini kanan-atas" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>
      <div class="hiasan mini kiri-bawah" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>

      <div class="container text-center">
        <div class="pembatas" aria-hidden="true"><span></span><svg class="dk kiri"><use href="#daun"/></svg><svg class="dm"><use href="#mawar"/></svg><svg class="dk kanan"><use href="#daun"/></svg><span></span></div>
        <h2 class="section-title">Waktu dan tempat</h2>
        <div class="event mx-auto">
          <svg class="event-mawar" aria-hidden="true"><use href="#mawar"/></svg>
          <p class="day">{{ $u->tanggal_acara->translatedFormat('l') }}</p>
          <p class="date-big">{{ $u->tanggal_acara->format('j') }}</p>
          <p class="month">{{ $u->tanggal_acara->translatedFormat('F Y') }}</p>
          <hr>

          
          <div class="row g-3 justify-content-center">
            <div class="col-sm-6">
              <div class="jadwal-item">
                <h3 class="jadwal-judul">{{ $u->judul_acara }}</h3>
                <p class="time">{{ $jam($u->jam_mulai) }} – {{ $u->jam_selesai ? $jam($u->jam_selesai) : 'selesai' }} WIB</p>
                <a class="btn btn-outline-rose btn-sm" href="{{ $kalender }}" target="_blank" rel="noopener">Simpan ke kalender</a>
              </div>
            </div>
            @foreach($u->acara as $a)
            <div class="col-sm-6">
              <div class="jadwal-item">
                <h3 class="jadwal-judul">{{ $a->nama_acara }}</h3>
                <p class="time">{{ $a->tanggal->translatedFormat('l, j F Y') }}<br>{{ $jam($a->jam_mulai) }}{{ $a->jam_selesai ? ' – ' . $jam($a->jam_selesai) : '' }} WIB</p>
                @if($a->lokasi)<p class="time">{{ $a->lokasi }}{{ $a->alamat ? ', ' . $a->alamat : '' }}</p>@endif
                @if($a->link_maps)<a class="btn btn-outline-rose btn-sm" href="{{ $a->link_maps }}" target="_blank" rel="noopener">Lihat Lokasi</a>@endif
              </div>
            </div>
            @endforeach
          </div>

          <p class="tempat-label">Bertempat di</p>
          <p class="venue">{{ $u->nama_tempat }}</p>
          <p class="place">{{ $u->alamat_tempat }}</p>
          @if($mapsOk)<a class="btn btn-rose" href="{{ $u->link_maps }}" target="_blank" rel="noopener">Buka Google Maps</a>@endif
        </div>
      </div>
    </section>

    
    
    <section class="section" id="hitung-mundur">
      <div class="container text-center">
        <div class="pembatas" aria-hidden="true"><span></span><svg class="dk kiri"><use href="#daun"/></svg><svg class="dm"><use href="#mawar"/></svg><svg class="dk kanan"><use href="#daun"/></svg><span></span></div>
        <h2 class="section-title">Menuju hari bahagia</h2>
        <div class="hitung-baris" data-hitung="{{ $mulai->toIso8601String() }}">
          <div class="hitung-kotak"><b data-h>00</b><span>Hari</span></div>
          <div class="hitung-kotak"><b data-j>00</b><span>Jam</span></div>
          <div class="hitung-kotak"><b data-m>00</b><span>Menit</span></div>
          <div class="hitung-kotak"><b data-d>00</b><span>Detik</span></div>
        </div>
      </div>
    </section>

    @if($u->galeri->isNotEmpty())
    <section class="section bg-blush" id="galeri">
      <div class="container text-center">
        <div class="pembatas" aria-hidden="true"><span></span><svg class="dk kiri"><use href="#daun"/></svg><svg class="dm"><use href="#mawar"/></svg><svg class="dk kanan"><use href="#daun"/></svg><span></span></div>
        <h2 class="section-title">Galeri</h2>
        <div class="nesa-galeri">
          @foreach($u->galeri as $f)
          <figure><img src="{{ route('undangan.foto', [$u, $f]) }}" loading="lazy" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}"></figure>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    @if($u->rekening->isNotEmpty())
    <section class="section" id="amplop">
      <div class="container text-center">
        <div class="pembatas" aria-hidden="true"><span></span><svg class="dk kiri"><use href="#daun"/></svg><svg class="dm"><use href="#mawar"/></svg><svg class="dk kanan"><use href="#daun"/></svg><span></span></div>
        <h2 class="section-title">Amplop digital</h2>
        <p>Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
        @foreach($u->rekening as $r)
        <article class="kartu-rekening">
          <small>{{ $r->nama_bank }}</small>
          <strong>{{ $r->nomor_rekening }}</strong>
          <span>a.n. {{ $r->atas_nama }}</span><br>
          <button type="button" class="btn btn-outline-rose btn-sm mt-2" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin</button>
        </article>
        @endforeach
        @if($bisaIsi)
        <details class="konfirmasi-amplop">
          <summary>Sudah kirim? Konfirmasi di sini</summary>
          <form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
            @csrf @include('partials.hp')
            <div class="mb-3"><label class="form-label" for="amplopRekening">Ke rekening</label>
              <select class="form-select" id="amplopRekening" name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label" for="amplopNominal">Nominal (Rp)</label>
              <input type="number" class="form-control" id="amplopNominal" name="nominal" min="1000" step="1000" required></div>
            <div class="mb-3"><label class="form-label" for="amplopPesan">Pesan (opsional)</label>
              <input class="form-control" id="amplopPesan" name="pesan" maxlength="255"></div>
            <button class="btn btn-rose w-100">Kirim konfirmasi</button>
            <p class="form-pesan" data-pesan role="alert"></p>
          </form>
        </details>
        @endif
      </div>
    </section>
    @endif

    <section class="section bg-blush" id="ucapan">
      <div class="hiasan mini kiri-atas" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>
      <div class="hiasan mini kanan-bawah" aria-hidden="true">
        <div class="daun-grup"><svg class="d1"><use href="#daun"/></svg><svg class="d2"><use href="#daun"/></svg><svg class="d3"><use href="#daun"/></svg></div>
        <svg class="besar"><use href="#mawar"/></svg>
        <svg class="kecil"><use href="#mawar"/></svg>
      </div>

      <div class="container">
        <div class="pembatas" aria-hidden="true"><span></span><svg class="dk kiri"><use href="#daun"/></svg><svg class="dm"><use href="#mawar"/></svg><svg class="dk kanan"><use href="#daun"/></svg><span></span></div>
        <h2 class="section-title text-center">Konfirmasi dan ucapan</h2>
        <div class="row g-5 justify-content-center">
          <div class="col-lg-5">
            <form id="wishForm" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
              @csrf @include('partials.hp')
              <div class="mb-3">
                <label for="wName" class="form-label">Nama</label>
                <input type="text" class="form-control" id="wName" maxlength="40" value="{{ $tamu?->nama_tamu ?? '' }}" readonly>
                <div class="invalid-feedback">Tulis nama Anda.</div>
              </div>
              <div class="mb-3">
                <label for="wStatus" class="form-label">Kehadiran</label>
                <select class="form-select" id="wStatus" name="status_kehadiran" required>
                  @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)
                  <option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>
                  @endforeach
                </select>
                <div class="invalid-feedback">Pilih status kehadiran.</div>
              </div>
              <div class="mb-3">
                <label for="wMsg" class="form-label">Ucapan dan doa</label>
                <textarea class="form-control" id="wMsg" name="isi_ucapan" rows="3" maxlength="350">{{ old('isi_ucapan') }}</textarea>
                <div class="invalid-feedback">Tulis ucapan singkat.</div>
              </div>
              <div class="mb-3">
                <label for="wJumlah" class="form-label">Jumlah orang</label>
                <input type="number" class="form-control" id="wJumlah" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required>
              </div>
              <button type="submit" class="btn btn-rose w-100" @disabled(!$bisaIsi)>Kirim ucapan</button>
              <p class="form-pesan" data-pesan role="alert"></p>
            </form>
          </div>
          <div class="col-lg-6">
            <h3 class="h5 mb-3">Ucapan dari tamu <span class="badge text-bg-light" id="wCount">{{ $u->ucapan->count() }}</span></h3>
            <div id="wishList" class="wish-list">
              @foreach($u->ucapan as $c)
              <div class="wish"><b>{{ $c->nama_pengirim }}</b><span class="tag">{{ $c->tanggal_kirim->diffForHumans() }}</span><p>{{ $c->isi_ucapan }}</p></div>
              @endforeach
            </div>
            @if($u->ucapan->isEmpty())<p class="empty" id="wEmpty">Belum ada ucapan. Jadilah yang pertama.</p>@endif
          </div>
        </div>
      </div>
    </section>

    <footer class="footer text-center">
      <div class="pembatas" aria-hidden="true"><span></span><svg class="dk kiri"><use href="#daun"/></svg><svg class="dm"><use href="#mawar"/></svg><svg class="dk kanan"><use href="#daun"/></svg><span></span></div>
      <svg class="ikon-mawar detak" aria-hidden="true"><use href="#mawar"/></svg>
      <p class="mb-1">Merupakan kehormatan bagi kami apabila Anda berkenan hadir dan memberikan doa restu.</p>
      <p class="names small-names">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</p>
    </footer>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
 <script src="{{ $aset('script.js') }}"></script>
  <script>
  (function(){var el=document.querySelector('[data-hitung]');if(!el)return;var t=new Date(el.dataset.hitung).getTime();
  function pad(n){return String(n).padStart(2,'0')}
  function tick(){var d=Math.max(0,t-Date.now());el.querySelector('[data-h]').textContent=pad(Math.floor(d/86400000));el.querySelector('[data-j]').textContent=pad(Math.floor(d/3600000)%24);el.querySelector('[data-m]').textContent=pad(Math.floor(d/60000)%60);el.querySelector('[data-d]').textContent=pad(Math.floor(d/1000)%60)}
  tick();setInterval(tick,1000);
  var audio=document.getElementById('musikNesa'),btn=document.getElementById('musikNesaBtn'),open=document.getElementById('openBtn');
  if(audio&&btn&&open){open.addEventListener('click',function(){btn.hidden=false;audio.play().catch(function(){})});
  btn.addEventListener('click',function(){if(audio.paused)audio.play().catch(function(){});else audio.pause()});}})();
  </script>
</body>
</html>
