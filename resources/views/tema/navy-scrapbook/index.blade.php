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
    $namaTamu = $tamu?->nama_tamu ?? 'Tamu Undangan';
    $inisialPria = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_pria, 0, 1));
    $inisialWanita = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_wanita, 0, 1));
    $jamAcara = substr($u->jam_mulai, 0, 5) . ($u->jam_selesai ? ' – ' . substr($u->jam_selesai, 0, 5) : ' – selesai') . ' WIB';
    $petaUrl = ($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true))
        ? $u->link_maps
        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode($u->nama_tempat . ', ' . $u->alamat_tempat);
@endphp
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#14233f" />
    <title>{{ $u->pasangan() }} — Our Wedding Scrapbook</title>
    <link rel="icon" href="{{ asset('desain/navy-scrapbook/asli/assets/favicon.svg') }}" type="image/svg+xml" />
    <link
      rel="preload"
      href="{{ asset('desain/navy-scrapbook/asli/assets/fonts/cormorant-latin.woff2') }}"
      as="font"
      type="font/woff2"
      crossorigin
    />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('desain/navy-scrapbook/asli/css/style.css') }}?v=20261213" />
    <link rel="stylesheet" href="{{ asset('desain/navy-scrapbook/asli/css/scrapbook.css') }}?v=20261213" />
    
  <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <style>
.bilah-contoh{position:fixed;inset:0 0 auto;z-index:9999;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(20,32,24,.92);color:#fff;font-size:.84rem;font-family:system-ui,sans-serif;backdrop-filter:blur(8px)}
.bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
.bilah-contoh .bc-nama{opacity:.75}
.bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#24432f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
.bilah-contoh del{color:#b1392f;font-weight:500}
.bilah-draft{background:#8a5a16}
.bilah-contoh .ikon{width:1.1em;height:1.1em;flex:none}
@@media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
.hp{position:absolute!important;left:-10000px;width:1px;height:1px;overflow:hidden}
.nesa-toast{position:fixed;left:50%;top:56px;z-index:10000;transform:translateX(-50%);background:#24432f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;font-family:system-ui,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
.nesa-toast-galat{background:#9d2c22}
</style>
<style>
.nesa-amplop{margin-top:28px;max-width:560px}
.nesa-amplop label{display:block;margin-bottom:14px;font-size:.92rem}
.nesa-amplop input,.nesa-amplop select{display:block;width:100%;margin-top:5px;padding:10px 12px;border:1px solid rgba(20,35,63,.3);border-radius:10px;background:#fff}
.nesa-amplop button{padding:11px 22px;border:0;border-radius:999px;background:#14233f;color:#fff;font-weight:600;cursor:pointer}
</style>
<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-salin]');if(!b)return;navigator.clipboard&&navigator.clipboard.writeText(b.dataset.salin);b.textContent='Tersalin';setTimeout(function(){b.textContent='Salin nomor'},2000)});</script>
<script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
</head>
  <body class="mode-{{ $mode }} {{ $mini ? 'mini' : '' }}">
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
    <div class="nesa-toast {{ $errors->any() ? 'nesa-toast-galat' : '' }}" role="status">{{ session('pesan_sukses') ?? $errors->first() }}</div>
@endif

    <a class="skip-link" href="#main">Langsung ke isi undangan</a>
    <header class="site-header">
      <nav
        class="container page-width navbar navbar-expand"
        aria-label="Navigasi utama"
      >
        <a class="brand" href="#home" aria-label="{{ $u->pasangan() }}, beranda"
          >{{ strtolower($inisialWanita) }}<span>&amp;</span>{{ strtolower($inisialPria) }}<span class="brand-dot">.</span></a
        >
        <div class="nav-links">
          <a href="#couple">Mempelai</a><a href="#story">Cerita kita</a
          ><a href="#event">Hari bahagia</a><a href="#gallery">Galeri</a>
        </div>
        <a class="btn btn-navy nav-rsvp" href="#rsvp"
          >Konfirmasi hadir <span aria-hidden="true">↗</span></a
        >
      </nav>
    </header>

    <main id="main">
      <section
        class="hero container page-width"
        id="home"
        aria-labelledby="hero-title"
      >
        <div class="issue-meta">
          <span>VOL. 01 / OUR WEDDING SCRAPBOOK</span
          ><span>MADE OF LITTLE MOMENTS & A LOT OF LOVE</span
          ><span>{{ $u->tanggal_acara->format('d.m.Y') }} / {{ strtoupper($u->nama_tempat) }}</span>
        </div>
        <div class="hero-grid">
          <div class="hero-copy">
            <p class="eyebrow">
              <span class="tiny-star" aria-hidden="true">✳</span> A LOVE STORY,
              BOUND TOGETHER.
            </p>
            <div class="masthead">
              <p class="masthead-label">THE WEDDING OF</p>
            <h1 id="hero-title" style="font-size: clamp(42px, 6vw, 88px); line-height: 0.95; letter-spacing: -2px;">
              {{ $u->nama_wanita }}<br />
              <span>&amp;</span><br />
              {{ $u->nama_pria }}
            </h1>
              <span class="masthead-heart" aria-hidden="true">♡</span>
            </div>
            <p class="hero-tagline">a story that turned into <em>forever.</em></p>
            <p class="hero-intro">
              Dari sebuah pertemuan tak terduga,<br />menuju pilihan untuk tetap bersama.
            </p>
            <div class="hero-date">
              <span class="date-day">{{ $u->tanggal_acara->format('d') }}</span
              ><span>{{ strtoupper($u->tanggal_acara->translatedFormat('l')) }}<br /><strong>{{ strtoupper($u->tanggal_acara->translatedFormat('F Y')) }}</strong></span
              ><span class="date-line" aria-hidden="true"></span
              <span>{{ strtoupper($u->nama_tempat) }}</span>
            </div>
            <div class="guest-note">
              <span>DEAR OUR BELOVED GUEST,</span>
              <p id="guest-name">{{ $namaTamu }}</p>
            </div>
            <a class="btn btn-navy open-invitation" href="#letter"
              >Buka undangan <span aria-hidden="true">↗</span></a
            >
            <p class="small-note">A little love letter, sealed by fate.</p>
          </div>
          <div class="hero-art">
            <div
              class="photo photo-1 hero-photo" @if($u->foto_sampul) style="background-image:url('{{ route('undangan.media', [$u, 'foto_sampul']) }}')" @endif
              role="img"
              aria-label="Foto {{ $u->pasangan() }}"
            >
              <span class="photo-caption">a little moment.</span>
            </div>
            <div
              class="love-stamp"
              aria-label="Save the date, {{ $u->tanggal_acara->translatedFormat('j F Y') }}"
            >
              <span>SAVE THE DATE</span><strong>{{ $u->tanggal_acara->format('d.m') }}</strong
              ><span>WITH LOVE, {{ $inisialWanita }} &amp; {{ $inisialPria }}</span>
            </div>
            <figure class="polaroid hero-polaroid">
              <div
                class="photo photo-3" @if($u->galeri->isNotEmpty()) style="background-image:url('{{ route('undangan.foto', [$u, $u->galeri->first()]) }}')" @endif
                role="img"
                aria-label="Foto {{ $u->pasangan() }}"
              ></div>
              <figcaption>where we want to be. ♡</figcaption>
            </figure>
            @php
              $awalBulan = $u->tanggal_acara->copy()->startOfMonth();
              $geser = ($awalBulan->dayOfWeekIso - 1);
              $jmlHari = $u->tanggal_acara->daysInMonth;
            @endphp
            <div
              class="calendar-note"
              aria-label="Kalender {{ $u->tanggal_acara->translatedFormat('F Y') }}. Tanggal pernikahan: {{ $u->tanggal_acara->translatedFormat('l, j F') }}."
            >
              <span class="binder-clip" aria-hidden="true"></span>
              <p>{{ $u->tanggal_acara->translatedFormat('F') }} <span>{{ $u->tanggal_acara->format('Y') }}</span></p>
              <div class="calendar-grid" aria-hidden="true">
                <b>S</b><b>S</b><b>R</b><b>K</b><b>J</b><b>S</b><b>M</b>
                @for($i = 0; $i < $geser; $i++)<span></span>@endfor
                @for($d = 1; $d <= $jmlHari; $d++)
                  @if($d === (int) $u->tanggal_acara->format('j'))<span class="calendar-heart">{{ $d }}</span>@else<span>{{ $d }}</span>@endif
                @endfor
              </div>
              <span class="calendar-caption">a day to remember. ♡</span>
            </div>
            <span class="art-scribble" aria-hidden="true"
              >A STORY WRITTEN IN LOVE. ↗</span
            >
          </div>
          <div class="book-binding" aria-hidden="true">
            <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i
            ><i></i><i></i><i></i>
          </div>
        </div>
        <div class="hero-bottom">
          <span>ONE DAY. ONE PROMISE. A LIFETIME OF US.</span
          ><a href="#letter"
            >SCROLL TO OUR STORY <span aria-hidden="true">↓</span></a
          ><span>EXCLUSIVELY YOURS, ALWAYS.</span>
        </div>
      </section>

      <div class="love-ribbon" aria-hidden="true">
        <span>TOGETHER IS A BEAUTIFUL PLACE TO BE</span><span>✳</span
        ><span>THE START OF SOMETHING FOREVER</span><span>✳</span
        ><span>TOGETHER IS A BEAUTIFUL PLACE TO BE</span>
      </div>

      <section
        class="letter-section section-space"
        id="letter"
        aria-labelledby="letter-title"
      >
        <div class="container page-width">
          <div class="section-index">
            <span>01 / A NOTE WORTH KEEPING</span
            ><span>STRAIGHT FROM THE HEART</span>
          </div>
          <div class="letter-paper reveal">
            <span class="paper-tape" aria-hidden="true"></span
            ><span class="letter-heart" aria-hidden="true">♡</span>
            <p class="eyebrow">A LOVE LETTER SEALED BY FATE</p>
            <h2 id="letter-title">
              Takdir punya caranya sendiri<br />untuk membawa kita <em>pulang.</em>
            </h2>
            <p>Hari ini bukan hanya tentang sebuah hari pernikahan,</p>
            <p>
              tetapi tentang dua orang yang memilih untuk berjalan bersama, menulis cerita mereka sendiri, dan saling menjaga di setiap langkah.
            </p>
            <p class="handwritten">With all our love, {{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</p>
          </div>
          <blockquote class="verse">
            {{ $u->kutipan ?: '“Pada akhirnya, rumah adalah tempat di mana kita merasa dipilih dan diterima.”' }}<cite>· · ·</cite>
          </blockquote>
        </div>
      </section>

      <section
        class="couple-section section-space"
        id="couple"
        aria-labelledby="couple-title"
      >
        <div class="container page-width">
          <div class="section-index">
            <span>02 / THE TWO OF US</span><span>TWO SOULS, ONE STORY</span>
          </div>
          <div class="section-heading">
            <p class="eyebrow">MEET THE MAIN COUPLE</p>
            <h2 id="couple-title">Dua Insan. <em>Satu Hati.</em></h2>
          </div>
          <div class="couple-spread reveal">
            <div class="couple-person">
              <span class="person-label">THE BRIDE</span>
              <h3>{{ $u->nama_wanita }}</h3>
              <p>
                {{ $u->ortu_wanita ?: 'Mempelai wanita' }}<br /><strong>Independent · Warm · Thoughtful</strong>
              </p>
              <p class="person-note">
                Perempuan yang mandiri, punya banyak mimpi, dan selalu berusaha memberikan yang terbaik untuk orang-orang yang ia sayangi. Hari ini, ia memilih untuk memulai perjalanan baru bersama seseorang yang dicintainya.
              </p>
              <span class="handwritten">“Aku tidak mencari sesuatu yang sempurna, aku hanya ingin seseorang yang mau tumbuh bersamaku.”</span>
            </div>
            <figure class="couple-portrait polaroid">
              <div
                class="photo photo-2" @if($u->foto_sampul) style="background-image:url('{{ route('undangan.media', [$u, 'foto_sampul']) }}')" @endif
                role="img"
                aria-label="Foto {{ $u->pasangan() }}"
              ></div>
              <figcaption>a little moment before forever. ♡</figcaption>
            </figure>
            <div class="couple-person">
              <span class="person-label">THE GROOM</span>
              <h3>{{ $u->nama_pria }}</h3>
              <p>
                {{ $u->ortu_pria ?: 'Mempelai pria' }}<br /><strong>Calm · Caring · Reliable</strong>
              </p>
              <p class="person-note">
                Seseorang yang mungkin tidak selalu banyak bicara, tetapi selalu berusaha hadir ketika dibutuhkan. Di balik kesehariannya, ia menemukan seseorang yang ingin ia jadikan teman berjalan untuk waktu yang panjang.
              </p>
              <span class="handwritten">“Tidak harus selalu sempurna, tetapi diri kamu adalah wanita pilihanku yang paling sempurna.”</span>
            </div>
          </div>
        </div>
      </section>

      <section
        class="story-section section-space"
        id="story"
        aria-labelledby="story-title"
      >
        <div class="container page-width">
          <div class="section-index">
            <span>03 / HOW OUR STORY GREW</span
            ><span>A STORY THAT CHANGED EVERYTHING</span>
          </div>
          <div class="story-layout">
            <div class="story-title">
              <p class="eyebrow">A DEAL WITH DESTINY</p>
              <h2 id="story-title">How it all <em>BEGAN.</em></h2>
              <p>
                Dari dua kehidupan yang berbeda,<br />menjadi satu perjalanan yang sama.
              </p>
              <span class="story-doodle" aria-hidden="true"
                >two lives, <br/>
                one beautiful journey. ♡</span
              >
            </div>
            <div class="story-chapters">
              <article class="chapter reveal">
                <span class="chapter-number">01</span>
                <div>
                  <p class="eyebrow">THE FIRST HELLO</p>
                  <h3>A meeting written in fate.</h3>
                  <p>
                    Semua cerita besar selalu dimulai dari sebuah pertemuan sederhana.
                  </p>
                </div>
              </article>
              <article class="chapter reveal">
                <span class="chapter-number">02</span>
                <div>
                  <p class="eyebrow">GETTING TO KNOW EACH OTHER</p>
                  <h3>Little things, big moments.</h3>
                  <p>
                    Dari percakapan kecil hingga hari-hari yang perlahan terasa semakin berarti.
                  </p>
                </div>
              </article>
              <article class="chapter reveal">
                <span class="chapter-number">03</span>
                <div>
                  <p class="eyebrow">CHOOSING FOREVER</p>
                  <h3>A new chapter.</h3>
                  <p>
                    Di antara banyak pilihan hidup, mereka menyadari bahwa cinta adalah keputusan untuk tetap tinggal. Takdir mungkin mempertemukan mereka, tetapi mereka memilih untuk tetap bersama.
                  </p>
                </div>
              </article>
            </div>
          </div>
        </div>
      </section>

      <section
        class="playlist-section section-space"
        aria-labelledby="playlist-title"
      >
        <div class="container page-width playlist-layout">
          <div class="playlist-art">
            <div
              class="photo photo-4" @if($u->galeri->count() > 1) style="background-image:url('{{ route('undangan.foto', [$u, $u->galeri[1]]) }}')" @endif
              role="img"
              aria-label="Sampul musik {{ $u->pasangan() }}"
            ></div>
            <span class="playlist-sticker" aria-hidden="true"
              >on<br /><em>repeat.</em></span
            >
          </div>
          <div class="playlist-copy">
            <p class="eyebrow">THE SOUNDTRACK TO OUR LITTLE STORY</p>
            <h2 id="playlist-title">Love, <em>on repeat.</em></h2>
            <p>
              Untuk halaman-halaman yang sudah kita tulis,<br />dan semua cerita
              yang belum dimulai.
            </p>
            <div class="track-player">
              <div class="track-heading">
                <span
                  ><strong>A little forever</strong
                  ><small>INSTRUMENTAL ORIGINAL · {{ strtoupper($u->nama_wanita) }} &amp; {{ strtoupper($u->nama_pria) }}</small></span
                ><span aria-hidden="true">♡</span>
              </div>
              <progress
                id="music-progress"
                max="1"
                value="0"
                aria-label="Kemajuan musik"
              ></progress>
              <div class="track-times">
                <span id="track-current">0:00</span
                ><span id="track-duration">0:27</span>
              </div>
              <button
                class="playlist-toggle"
                id="playlist-toggle"
                data-music-toggle
                type="button"
                aria-label="Putar musik instrumental"
                aria-pressed="false"
              >
                <span id="playlist-icon" aria-hidden="true">▶</span
                ><span id="playlist-label">Putar cerita kita</span>
              </button>
            </div>
            <span class="handwritten">our favourite feeling, in a melody.</span>
          </div>
        </div>
      </section>

      <section
        class="event-section section-space"
        id="event"
        aria-labelledby="event-title"
      >
        <div class="container page-width">
          <div class="section-index">
            <span>04 / THE DAY WE SAY I DO</span
            ><span>PLEASE SAVE OUR DATE</span>
          </div>
          <div class="event-heading">
            <div>
              <p class="eyebrow">YOU'RE ON OUR GUEST LIST</p>
              <h2 id="event-title">A date with <em>forever.</em></h2>
            </div>
            <div class="event-date-mark">
              <span>{{ strtoupper($u->tanggal_acara->translatedFormat('l')) }}</span><strong>{{ $u->tanggal_acara->format('d . m . y') }}</strong
              ><span>{{ strtoupper($u->nama_tempat) }}</span>
            </div>
          </div>
          <div
            class="countdown"
            id="countdown"
            role="timer"
            aria-label="Hitung mundur menuju {{ $u->judul_acara }} {{ $u->tanggal_acara->translatedFormat('j F Y') }} pukul {{ substr($u->jam_mulai, 0, 5) }} WIB"
          >
            <div><strong id="days">00</strong><span>HARI</span></div>
            <span class="countdown-separator" aria-hidden="true">:</span>
            <div><strong id="hours">00</strong><span>JAM</span></div>
            <span class="countdown-separator" aria-hidden="true">:</span>
            <div><strong id="minutes">00</strong><span>MENIT</span></div>
            <span class="countdown-separator" aria-hidden="true">:</span>
            <div><strong id="seconds">00</strong><span>DETIK</span></div>
          </div>
          <p class="countdown-status" id="countdown-status">
            Menghitung hari menuju awal yang baru.
          </p>
          <div class="row g-0 event-tickets reveal">
            <article class="col-md-6 event-ticket">
              <span class="ticket-label">ADMIT WITH LOVE / 01</span>
              <h3>{{ $u->judul_acara }}</h3>
              <p class="event-time">{{ $jamAcara }}</p>
              <p>
                Momen ketika satu janji menjadi<br />awal perjalanan seumur
                hidup.
              </p>
              <div class="ticket-bottom">
                <span>{{ strtoupper($u->tanggal_acara->translatedFormat('l, j F Y')) }}</span
                ><span aria-hidden="true">♡</span>
              </div>
            </article>
            @foreach($u->acara as $a)
            <article class="col-md-6 event-ticket">
              <span class="ticket-label">ADMIT WITH LOVE / {{ str_pad($loop->iteration + 1, 2, '0', STR_PAD_LEFT) }}</span>
              <h3>{{ $a->nama_acara }}</h3>
              <p class="event-time">{{ substr($a->jam_mulai, 0, 5) }}{{ $a->jam_selesai ? ' – ' . substr($a->jam_selesai, 0, 5) : ' – selesai' }} WIB</p>
              <p>{{ $a->lokasi }}<br />{{ $a->alamat }}</p>
              <div class="ticket-bottom">
                <span>{{ strtoupper($a->tanggal->translatedFormat('l, j F Y')) }}</span
                ><span aria-hidden="true">♡</span>
              </div>
            </article>
            @endforeach
          </div>
          <div class="venue-row">
            <div>
              <p class="eyebrow">THE MEETING PLACE</p>
              <h3>{{ $u->nama_tempat }}</h3>
              <p>
                {{ $u->alamat_tempat }}<br /><span
                  class="venue-disclaimer"
                  >Klik untuk melihat lokasi di Maps.</span
                >
              </p>
            </div>
            <div class="venue-actions">
              <a
                class="btn btn-outline-cream"
                href="{{ $petaUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                >Lihat area di Maps <span aria-hidden="true">↗</span></a
              ><button class="btn btn-cream" id="save-date" type="button">
                Simpan tanggal <span aria-hidden="true">↓</span>
              </button>
              <p id="calendar-status" class="small-note" role="status"></p>
            </div>
          </div>
          <div class="dresscode">
            <span aria-hidden="true">✳</span>
            <p>
              <strong>A LITTLE DRESS NOTE</strong><br />Nuansa navy, cream, atau champagne. Elegan dan timeless, seperti cerita kami.
            </p>
            <span
              class="swatches"
              aria-label="Warna navy, cream, dan champagne"
              ><i></i><i></i><i></i
            ></span>
          </div>
        </div>
      </section>

      <section
        class="gallery-section section-space"
        id="gallery"
        aria-labelledby="gallery-title"
      >
        <div class="container page-width">
          <div class="section-index">
            <span>05 / LITTLE MOMENTS, BIG FEELINGS</span
            ><span>OUR FAVOURITE KEEPSAKES</span>
          </div>
          <div class="gallery-heading">
            <div>
              <p class="eyebrow">COLLECTING MOMENTS, NOT THINGS</p>
              <h2 id="gallery-title">Hugs, kisses <em>& keepsakes.</em></h2>
            </div>
            <p>
              Momen-momen {{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}.<br />Ketuk foto untuk melihat
              lebih dekat.
            </p>
          </div>
          <div class="gallery-grid reveal">
            @php $captions = ['the first hello', 'the way you look at me', 'against all odds', 'beyond forever']; @endphp
            @for($i = 0; $i < 4; $i++)
            <button
              class="polaroid gallery-photo"
              type="button"
              data-photo="{{ $i + 1 }}"
              data-caption="{{ ucfirst($captions[$i]) }}."
              aria-label="Perbesar foto {{ $i + 1 }}"
            >
              @if($i % 2 === 0)<span class="paper-tape" aria-hidden="true"></span>@endif
              <span class="photo photo-{{ $i + 1 }}" @if($u->galeri->isNotEmpty()) style="background-image:url('{{ route('undangan.foto', [$u, $u->galeri[$i % $u->galeri->count()]]) }}')" @endif></span
              ><span class="polaroid-caption">0{{ $i + 1 }} / {{ $captions[$i] }}</span>
            </button>
            @endfor
          </div>
          <div class="gallery-footnote">
            <span class="handwritten">a few of our favourite things.</span
            ><span>TAKEN WITH LOVE. KEPT FOREVER.</span>
          </div>
        </div>
      </section>

      
      <section class="wishes-section section-space" id="gift" aria-labelledby="gift-title">
        <div class="container page-width">
          <div class="section-index">
            <span>06 / A LITTLE GIFT</span><span>WITH GRATITUDE, ALWAYS</span>
          </div>
          <div class="wishes-heading">
            <div>
              <p class="eyebrow">YOUR PRESENCE IS THE BEST GIFT</p>
              <h2 id="gift-title">A little <em>gift.</em></h2>
            </div>
          </div>
          <p class="wishes-status">Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
          <div class="row g-4">
            @forelse($u->rekening as $r)
            <div class="col-md-6 col-lg-4">
              <article class="wish-card">
                <span class="wish-quote" aria-hidden="true">♡</span>
                <blockquote>{{ $r->nomor_rekening }}</blockquote>
                <p class="wish-author">{{ strtoupper($r->nama_bank) }} · a.n. {{ $r->atas_nama }}</p>
                <button type="button" class="btn btn-navy" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin nomor</button>
              </article>
            </div>
            @empty
            <div class="col-md-6 col-lg-4"><article class="wish-card"><blockquote>Kehadiranmu adalah hadiah terindah.</blockquote></article></div>
            @endforelse
          </div>
          @if($bisaIsi)
                    <form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman class="nesa-amplop">
                        @csrf @include('partials.hp')
                        <label>Konfirmasi tanda kasih
                            <select name="id_rekening" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select>
                        </label>
                        <label>Nominal (Rp)<input type="number" name="nominal" min="1000" step="1000" required></label>
                        <label>Pesan (opsional)<input name="pesan" maxlength="255"></label>
                        <button type="submit">Kirim konfirmasi</button>
                        <p data-pesan role="alert"></p>
                    </form>
                    @endif
        </div>
      </section>

      <section
        class="rsvp-section section-space"
        id="rsvp"
        aria-labelledby="rsvp-title"
      >
        <div class="container page-width">
          <div class="section-index">
            <span>06 / YOUR SEAT IS WAITING</span
            ><span>WE SAVED YOU A LITTLE SPACE</span>
          </div>
          <div class="row g-5 rsvp-layout">
            <div class="col-lg-5 rsvp-copy">
              <p class="eyebrow">THE BEST PART? YOU BEING THERE.</p>
              <h2 id="rsvp-title">
                See you <br />on our <br /><em>happy day?</em>
              </h2>
              <p>
                Kehadiranmu akan melengkapi cerita ini.<br />Kabari kami, ya.
                Kami menunggumu.
              </p>
              <p class="rsvp-deadline">
                MOHON KONFIRMASI SEBELUM<br /><strong>{{ strtoupper($u->tanggal_acara->copy()->subDays(7)->translatedFormat('j F Y')) }}</strong>
              </p>
              <span class="rsvp-doodle" aria-hidden="true"
                >with love, always. ♡</span
              >
            </div>
            <div class="col-lg-7">
              <form id="rsvp-form" class="rsvp-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
                @csrf @include('partials.hp')
                <p class="form-heading">
                  <span>YOUR REPLY, PLEASE</span
                  ><span aria-hidden="true">↗</span>
                </p>
                <div class="mb-4">
                  <label class="form-label" for="name"
                    >Nama lengkap <span aria-hidden="true">*</span></label
                  ><input
                    class="form-control"
                    id="name"
                    value="{{ $namaTamu }}"
                    autocomplete="name"
                    readonly
                  />
                </div>
                <div class="row g-3 mb-4">
                  <div class="col-sm-8">
                    <label class="form-label" for="attendance"
                      >Apakah kamu akan hadir?
                      <span aria-hidden="true">*</span></label
                    ><select
                      class="form-select"
                      id="attendance"
                      name="status_kehadiran"
                      required
                    >
                      <option value="hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'hadir')>Ya, sampai jumpa di sana!</option>
                      <option value="ragu" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'ragu')>Masih perlu memastikan</option>
                      <option value="tidak_hadir" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran) === 'tidak_hadir')>Maaf, belum bisa hadir</option>
                    </select>
                  </div>
                  <div class="col-sm-4">
                    <label class="form-label" for="guest-count"
                      >Jumlah tamu <span aria-hidden="true">*</span></label
                    ><select
                      class="form-select"
                      id="guest-count"
                      name="jumlah_orang"
                      required
                    >
                      @for($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) == $i)>{{ $i }} orang</option>@endfor
                    </select>
                  </div>
                </div>
                <div class="mb-3">
                  <div class="message-label">
                    <label class="form-label" for="message"
                      >Sepatah doa &amp; cerita manis</label
                    ><span id="message-count">0 / 350</span>
                  </div>
                  <textarea
                    class="form-control"
                    id="message"
                    name="isi_ucapan"
                    rows="4"
                    maxlength="350"
                    placeholder="Titipkan sedikit kebahagiaan untuk kami…"
                  >{{ old('isi_ucapan') }}</textarea>
                </div>
                <button class="btn btn-navy submit-rsvp" type="submit" @disabled(!$bisaIsi)>
                  <span id="submit-label">{{ $bisaIsi ? 'Kirim konfirmasi & ucapan' : 'Contoh — tidak dikirim' }}</span
                  ><span aria-hidden="true">↗</span>
                </button>
                <p class="form-privacy">
                  Konfirmasi dan ucapanmu tersimpan untuk mempelai.
                </p>
                <p
                  class="form-status"
                  id="form-status"
                  role="status"
                  aria-live="polite"
                  data-pesan
                ></p>
              </form>
            </div>
          </div>
        </div>
      </section>


      <section class="attendance-section section-space" id="attendance-list-section" aria-labelledby="attendance-list-title">
        <div class="container page-width">
          <div class="section-index">
            <span>07 / THE GUEST LIST</span><span>EVERY RSVP, SAVED WITH CARE</span>
          </div>
          <div class="wishes-heading">
            <div>
              <p class="eyebrow">THE LATEST REPLIES</p>
              <h2 id="attendance-list-title">Our little <em>guest list.</em></h2>
            </div>
            <button class="text-button" id="refresh-attendees" type="button">Muat ulang daftar <span aria-hidden="true">↻</span></button>
          </div>
          <p class="wishes-status" id="attendees-status" role="status">{{ $u->ucapan->isEmpty() ? 'Belum ada konfirmasi yang dibagikan. RSVP pertama akan muncul di sini. ♡' : '' }}</p>
          <div class="row g-4" id="attendance-list">
            @foreach($u->ucapan as $c)
            <div class="col-sm-6 col-lg-4">
              <article class="attendance-card">
                <h3 class="attendance-name">{{ $c->nama_pengirim }}</h3>
                <div class="attendance-meta"><span class="attendance-badge">Ucapan terkirim</span><time>{{ $c->tanggal_kirim->translatedFormat('j M Y') }}</time></div>
              </article>
            </div>
            @endforeach
          </div>
          <p class="wishes-note">Daftar ini diperbarui setiap tamu mengirim konfirmasi dan ucapan.</p>
        </div>
      </section>

      <section
        class="wishes-section section-space"
        aria-labelledby="wishes-title"
      >
        <div class="container page-width">
          <div class="wishes-heading">
            <div>
              <p class="eyebrow">WORDS WE'LL KEEP FOREVER</p>
              <h2 id="wishes-title">A little book <em>of love.</em></h2>
            </div>
            <button class="text-button" id="refresh-wishes" type="button">
              Muat ulang ucapan <span aria-hidden="true">↻</span>
            </button>
          </div>
          <p class="wishes-status" id="wishes-status" role="status">{{ $u->ucapan->isEmpty() ? 'Buku ucapan masih kosong. Tinggalkan doa melalui formulir di atas. ♡' : '' }}</p>
          <div class="row g-4" id="wishes-list">
            @foreach($u->ucapan->take(12) as $c)
            <div class="col-md-6 col-lg-4">
              <article class="wish-card">
                <span class="wish-quote" aria-hidden="true">“</span>
                <blockquote>{{ $c->isi_ucapan }}</blockquote>
                <p class="wish-author">{{ $c->nama_pengirim }}</p>
                <time>{{ $c->tanggal_kirim->translatedFormat('j F Y') }}</time>
              </article>
            </div>
            @endforeach
          </div>
          <p class="wishes-note">
            Menampilkan hingga 12 ucapan publik terbaru.
          </p>
        </div>
      </section>

      <section class="secret-section">
        <div class="container page-width text-center">
          <p class="eyebrow">P.S. THERE'S ONE MORE THING</p>
          <button
            id="open-letter"
            class="envelope-button"
            type="button"
            aria-label="Buka surat kecil dari {{ $u->pasangan() }}"
          >
            <span class="envelope" aria-hidden="true"><span>{{ strtolower($inisialWanita) }}&amp;{{ strtolower($inisialPria) }}</span></span
            ><span class="handwritten">a little note for you ↗</span>
          </button>
        </div>
      </section>

      <footer class="site-footer">
        <div class="container page-width">
          <p class="eyebrow">AND SO, OUR FOREVER BEGINS.</p>
          <h2>
            {{ $u->nama_wanita }} <em>&amp;</em> {{ $u->nama_pria }}<span class="footer-heart" aria-hidden="true"
              >♡</span
            >
          </h2>
          <p><p>Terima kasih telah menjadi bagian dari hari istimewa kami.</p>Kami tunggu kehadiran Anda.</p>
          <div class="footer-bottom">
            <span>MADE WITH LOVE, FOR LOVE. ♡</span
            ><span>{{ strtoupper($u->tanggal_acara->translatedFormat('j F Y')) }} · {{ strtoupper($u->nama_tempat) }}</span
            ><a href="#home">KEMBALI KE ATAS ↑</a>
          </div>
        </div>
      </footer>
    </main>

    <button
      class="music-control"
      id="music-toggle"
      data-music-toggle
      type="button"
      aria-label="Putar musik instrumental"
      aria-pressed="false"
    >
      <span class="music-icon" aria-hidden="true">♫</span
      ><span id="music-label">Putar musik</span
      ><span class="music-bars" aria-hidden="true"><i></i><i></i><i></i></span>
    </button>
    <audio
      id="background-music"
      src="{{ $u->musik ? route('undangan.media', [$u, 'musik']) : asset('desain/navy-scrapbook/asli/assets/audio/bgm_wedding_invitation.mp3') }}"
      loop
      preload="none"
    ></audio>
    <dialog
      id="photo-dialog"
      class="photo-dialog"
      aria-label="Foto galeri diperbesar"
    >
      <button class="dialog-close" type="button" aria-label="Tutup foto">
        ×
      </button>
      <div
        id="dialog-photo"
        class="photo photo-1"
        role="img"
        aria-label="Foto pasangan"
      ></div>
      <p id="dialog-caption"></p>
      <div class="dialog-navigation">
        <button
          class="text-button"
          id="previous-photo"
          type="button"
          aria-label="Foto sebelumnya"
        >
          ← Sebelumnya</button
        ><span id="photo-counter">01 / 04</span
        ><button
          class="text-button"
          id="next-photo"
          type="button"
          aria-label="Foto berikutnya"
        >
          Selanjutnya →
        </button>
      </div>
    </dialog>
    <dialog
      id="letter-dialog"
      class="letter-dialog"
      aria-labelledby="secret-letter-title"
    >
      <button class="dialog-close" type="button" aria-label="Tutup surat">
        ×
      </button>
      <p class="eyebrow">A NOTE FROM THE TWO OF US</p>
      <h2 id="secret-letter-title">Dear you, <em>thank you.</em></h2>
      <p>
        Awalnya, kita mungkin dipertemukan oleh takdir. Namun, yang membuat cerita berarti adalah keputusan untuk tetap tinggal.
      </p>
      <p>
        Terima kasih sudah menjadi bagian dari bab baru dalam cerita ini. Semoga kamu selalu menemukan seseorang yang terasa seperti rumah.
      </p>
      <p>Sampai bertemu di bab baru kami.</p>
      <p class="handwritten">With love, {{ $u->nama_wanita }} &amp; {{ $u->nama_pria }} ♡</p>
    </dialog>
    <noscript
      ><div class="noscript-note">
        Aktifkan JavaScript untuk mengirim RSVP, membuka galeri, dan menggunakan
        hitung mundur. Detail acara tetap dapat dibaca.
      </div></noscript
    >
  @php $nesaTema = [
    'pria' => $u->nama_pria, 'wanita' => $u->nama_wanita,
    'target' => $mulai->toIso8601String(), 'selesai' => $selesai->toIso8601String(),
    'venue' => $u->nama_tempat . ', ' . $u->alamat_tempat,
];
@endphp
<script>window.NESA_TEMA = {!! json_encode($nesaTema) !!};</script>
<script src="{{ asset('desain/navy-scrapbook/asli/js/app.js') }}?v=20261213" type="module"></script>
</body>
</html>
