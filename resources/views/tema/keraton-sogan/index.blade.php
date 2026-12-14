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
    $aset = fn ($f) => asset('desain/keraton-sogan/asli/' . $f);
    $inisialP = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_pria, 0, 1));
    $inisialW = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_wanita, 0, 1));
    $jamAcara = substr($u->jam_mulai, 0, 5) . ($u->jam_selesai ? ' – ' . substr($u->jam_selesai, 0, 5) : ' – selesai') . ' WIB';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#2a140a">
<title>{{ $u->pasangan() }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ $aset('undangan.css') }}?v=20261213-asli">
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="nesa-k" content="{{ $kunciSesi }}">
<link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
<script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
<script>window.NESA_TANGGAL = @json($mulai->toIso8601String());</script>
<style>
.bilah-contoh{position:fixed;inset:0 0 auto;z-index:100000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(20,32,24,.92);color:#fff;font-size:.84rem;backdrop-filter:blur(8px);font-family:system-ui,sans-serif;text-align:left}
.bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
.bilah-contoh .bc-nama{opacity:.75}
.bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#24432f;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
.bilah-contoh del{color:#b1392f;font-weight:500}
.bilah-draft{background:#8a5a16}
@media(max-width:480px){.bilah-contoh .bc-nama{display:none}}
.nesa-toast{position:fixed;left:50%;top:56px;z-index:100001;transform:translateX(-50%);background:#24432f;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;font-family:system-ui,sans-serif;text-align:center}
.nesa-toast-galat{background:#9d2c22}
.hp{position:absolute!important;left:-10000px;width:1px;height:1px;overflow:hidden}
</style>
</head>
<body>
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


<div id="wayang">
  <div class="border-top"></div>
  <section id="hero">
    <svg class="gunungan" viewBox="0 0 100 130" aria-hidden="true">
      <path d="M50 2C58 26 86 42 81 88C79 114 62 126 50 126C38 126 21 114 19 88C14 42 42 26 50 2Z" fill="#d9a441"/>
      <path d="M50 22C55 40 72 50 69 84C67 100 58 110 50 110C42 110 33 100 31 84C28 50 45 40 50 22Z" fill="none" stroke="#2a140a" stroke-width="2.5"/>
      <path d="M50 44V104M50 60C42 64 38 72 40 82M50 60C58 64 62 72 60 82" stroke="#2a140a" stroke-width="2" fill="none"/>
      <circle cx="50" cy="38" r="3" fill="#2a140a"/>
    </svg>
    <p class="eyebrow">The wedding of</p>
    <h1>{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
    <p class="date">{{ strtoupper($u->tanggal_acara->translatedFormat('l · j F Y')) }}</p>
    <p class="guest" id="guestLine">Kepada Yth. {{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</p>
    <div class="scroll" aria-hidden="true">⌄</div>
  </section>
  <section class="reveal">
    <p class="quote">{{ $u->kutipan ?: '“Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup agar kamu merasa tenteram kepadanya.”' }}</p>
    <div class="names">
      <div class="who">
        <p class="eyebrow">Mempelai pria</p>
        <h3 class="script">{{ $u->nama_pria }}</h3>
        @if($u->ortu_pria)<p>{{ $u->ortu_pria }}</p>@endif
      </div>
      <div class="amp">&amp;</div>
      <div class="who">
        <p class="eyebrow">Mempelai wanita</p>
        <h3 class="script">{{ $u->nama_wanita }}</h3>
        @if($u->ortu_wanita)<p>{{ $u->ortu_wanita }}</p>@endif
      </div>
    </div>
  </section>
</div>
<div id="photo-bg">
  <section class="reveal">
    <h2>Kedua Mempelai</h2>
    <div class="couple">
      <div class="person">
        <div class="ph">@if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}">@else<span class="inisial">{{ $inisialP }}</span>@endif</div>
        <h3>{{ $u->nama_pria }}</h3>
      </div>
      <div class="person">
        <div class="ph">@if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}">@else<span class="inisial">{{ $inisialW }}</span>@endif</div>
        <h3>{{ $u->nama_wanita }}</h3>
      </div>
    </div>
  </section>
<section class="reveal">
    <h2>Menuju Hari Bahagia</h2>
    <div class="count">
      <div><b id="cd-d">0</b><span>Hari</span></div>
      <div><b id="cd-h">0</b><span>Jam</span></div>
      <div><b id="cd-m">0</b><span>Menit</span></div>
      <div><b id="cd-s">0</b><span>Detik</span></div>
    </div>
    <a class="btn" target="_blank" rel="noopener" href="{{ $kalender }}">📅 Simpan Tanggal</a>
  </section>
  <section class="reveal">
    <h2>Jadwal Acara</h2>
    <div class="events">
      <div class="card">
        <p class="eyebrow">Acara utama</p>
        <h3 class="script">{{ $u->judul_acara }}</h3>
        <p>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}<br>Pukul {{ $jamAcara }}</p>
      </div>
      @foreach($u->acara as $a)
      <div class="card">
        <p class="eyebrow">Acara tambahan</p>
        <h3 class="script">{{ $a->nama_acara }}</h3>
        <p>{{ $a->tanggal->translatedFormat('l, j F Y') }}<br>Pukul {{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' – '.substr($a->jam_selesai,0,5) : ' – selesai' }} WIB</p>
        <p><b>{{ $a->lokasi }}</b><br>{{ $a->alamat }}</p>
        @if($a->link_maps)<a class="btn" target="_blank" rel="noopener" href="{{ $a->link_maps }}">📍 Buka di Google Maps</a>@endif
      </div>
      @endforeach
    </div>
  </section>
  <section class="reveal">
    <h2>Denah Lokasi</h2>
    <div class="card map">
      <iframe title="Peta lokasi acara" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://www.google.com/maps?q={{ urlencode($u->nama_tempat . ' ' . $u->alamat_tempat) }}&output=embed"></iframe>
      <p><b>{{ $u->nama_tempat }}</b><br>{{ $u->alamat_tempat }}</p>
      @if($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http','https'], true))<a class="btn" target="_blank" rel="noopener" href="{{ $u->link_maps }}">📍 Buka di Google Maps</a>@endif
    </div>
  </section>
  @if($u->galeri->isNotEmpty())
  <section class="reveal">
    <h2>Galeri</h2>
    <div class="galeri-grid">
      @foreach($u->galeri as $f)<img src="{{ route('undangan.foto', [$u, $f]) }}" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}" loading="lazy">@endforeach
    </div>
  </section>
  @endif
  <section class="reveal">
    <h2>RSVP &amp; Ucapan</h2>
    <div class="card box">
      <form id="rsvp" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
        @csrf @include('partials.hp')
        <label for="name">Nama</label>
        <input id="name" value="{{ $tamu?->nama_tamu }}" readonly>
        <label for="status">Kehadiran</label>
        <select id="status" name="status_kehadiran" required>
          @foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach
        </select>
        <label for="jumlah">Jumlah orang</label>
        <input id="jumlah" type="number" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required>
        <label for="msg">Ucapan &amp; doa</label>
        <textarea id="msg" name="isi_ucapan" rows="3" maxlength="350">{{ old('isi_ucapan') }}</textarea>
        <button class="btn" type="submit" @disabled(!$bisaIsi)>{{ $bisaIsi ? 'Kirim Ucapan' : 'Contoh — tidak dikirim' }}</button>
        <p data-pesan role="alert"></p>
      </form>
      <div id="wishes">
        @forelse($u->ucapan as $c)
        <div class="wish"><b>{{ $c->nama_pengirim }}</b> <small>· {{ $c->tanggal_kirim->diffForHumans() }}</small><p>{{ $c->isi_ucapan }}</p></div>
        @empty
        <p style="margin-top:14px">Belum ada ucapan. Jadilah yang pertama!</p>
        @endforelse
      </div>
    </div>
  </section>
@if($u->rekening->isNotEmpty())
  <section class="reveal">
    <h2>Amplop Digital</h2>
    <p>Doa restu Anda merupakan karunia terindah bagi kami. Namun jika ingin memberikan tanda kasih, dapat melalui:</p>
    @foreach($u->rekening as $r)
    <div class="card box">
      <h3 class="script" style="font-size:2.5rem">{{ $r->nama_bank }}</h3>
      <p class="rek-nomor">{{ $r->nomor_rekening }}</p>
      <p>a.n. {{ $r->atas_nama }}</p>
      <button type="button" class="btn" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin No. Rekening</button>
    </div>
    @endforeach
    <div class="card box">@if($bisaIsi)
<details style="margin-top:24px;text-align:left">
<summary style="cursor:pointer;text-align:center">Sudah kirim? Konfirmasi di sini</summary>
<form method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman style="margin-top:16px">
@csrf @include('partials.hp')
<label class="">Ke rekening</label>
<select name="id_rekening" class="" required>@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select>
<label class="">Nominal (Rp)</label>
<input type="number" name="nominal" min="1000" step="1000" class="" required>
<label class="">Pesan (opsional)</label>
<input name="pesan" maxlength="255" class="">
<button class="btn" type="submit">Kirim konfirmasi</button>
<p data-pesan role="alert"></p>
</form>
</details>
@endif</div>
  </section>
  @endif
  <footer>
    <p>Merupakan suatu kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.</p>
    <h2>{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h2>
    <p style="font-size:.9rem"><a href="{{ route('beranda') }}" target="_blank" rel="noopener" style="color:inherit">Dibuat dengan NESATECH</a></p>
  </footer>
</div>

<div id="toast" role="status"></div>
<button id="music" title="Musik" aria-label="Putar atau jeda musik">🎵</button>
@if($u->musik)<audio id="bgm" loop preload="none" src="{{ route('undangan.media',[$u,'musik']) }}"></audio>@else<div id="yt-player" style="position:fixed;left:-9999px;width:1px;height:1px"></div>@endif
<script>
const $ = id => document.getElementById(id);

const bgmPembeli = document.getElementById('bgm');
if (bgmPembeli) {
  $('music').addEventListener('click', e => { e.stopPropagation(); bgmPembeli.paused ? bgmPembeli.play().catch(()=>{}) : bgmPembeli.pause(); });
  ['click','touchend','keydown'].forEach(ev => addEventListener(ev, () => bgmPembeli.play().catch(()=>{}), { once: true }));
}
const VIDEO_ID = 'vNhPgGRJdzk';
let player, ready = false, unlocked = false, paused = false;

if (!bgmPembeli) {
const tag = document.createElement('script');
tag.src = 'https://www.youtube.com/iframe_api';
document.head.appendChild(tag);

function onYouTubeIframeAPIReady() {
  player = new YT.Player('yt-player', {
    width: '1', height: '1', videoId: VIDEO_ID,
    playerVars: { loop: 1, playlist: VIDEO_ID, controls: 0 },
    events: {
      onReady: () => {
        ready = true;
        if (unlocked) { player.unMute(); player.setVolume(100); }
        else player.mute();            // mulai senyap dulu (diizinkan browser)
        player.playVideo();
      }
    }
  });
}

const unlock = () => {
  if (paused) return;
  unlocked = true;
  if (ready) { player.unMute(); player.setVolume(100); player.playVideo(); }
};
['click', 'touchend', 'keydown'].forEach(ev => addEventListener(ev, unlock, { once: true }));

$('music').addEventListener('click', e => {
  e.stopPropagation();
  if (!ready) { unlocked = true; return; }
  const playing = player.getPlayerState() === 1 && !player.isMuted();
  if (playing) { paused = true; player.pauseVideo(); }
  else { paused = false; unlocked = true; player.unMute(); player.setVolume(100); player.playVideo(); }
});

}
const io = new IntersectionObserver(
  es => es.forEach(e => e.isIntersecting && e.target.classList.add('show')), { threshold: .12 });
document.querySelectorAll('.reveal').forEach(el => io.observe(el));


const targetCd = new Date(window.NESA_TANGGAL || '2026-11-21T07:00:00+07:00').getTime();
function tickCd(){ const d = Math.max(0, targetCd - Date.now());
  $('cd-d').textContent = Math.floor(d/864e5); $('cd-h').textContent = Math.floor(d%864e5/36e5);
  $('cd-m').textContent = Math.floor(d%36e5/6e4); $('cd-s').textContent = Math.floor(d%6e4/1e3); }
tickCd(); setInterval(tickCd, 1000);
</script>
</body>
</html>
