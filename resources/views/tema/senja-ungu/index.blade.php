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
    $aset = fn ($f) => asset('desain/senja-ungu/asli/' . $f);
    $inisialP = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_pria, 0, 1));
    $inisialW = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama_wanita, 0, 1));
    $jamAcara = substr($u->jam_mulai, 0, 5) . ($u->jam_selesai ? ' – ' . substr($u->jam_selesai, 0, 5) : ' – selesai') . ' WIB';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $u->pasangan() }}</title>
<link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Cormorant+Garamond:wght@400;600&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
<style>
:root{
  --gold:#f3c77a; --rose:#ffb8a1; --dark:#2a1b2e; --text:#fff7ee;
  --glass:rgba(42,27,46,.55);
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{
  font-family:'Montserrat',sans-serif; color:var(--text); text-align:center;
  /* Background gradasi senja (bukan putih polos) */
  background:linear-gradient(180deg,#2a1b2e 0%,#5b2c5e 25%,#d4627a 55%,#f59e5b 80%,#f3c77a 100%);
  background-attachment:fixed;
}
body.locked{overflow:hidden}
h1,h2,.script{font-family:'Great Vibes',cursive;font-weight:400;color:var(--gold)}
h2{font-size:3rem;margin-bottom:.5rem}
p,.serif{font-family:'Cormorant Garamond',serif;font-size:1.25rem;line-height:1.7}
section{padding:80px 20px;max-width:900px;margin:auto;position:relative;z-index:2}
.card{background:var(--glass);backdrop-filter:blur(8px);border:1px solid rgba(243,199,122,.4);
  border-radius:20px;padding:30px 24px;margin:20px auto;max-width:520px}

/* ===== COVER ===== */
#cover{
  position:fixed;inset:0;z-index:100;display:flex;flex-direction:column;align-items:center;justify-content:center;
  background:linear-gradient(rgba(42,27,46,.65),rgba(42,27,46,.85)),url('{{ $aset('img/wanita.jpg') }}') center/cover;
  transition:transform 1s ease,opacity 1s ease;padding:20px;
}
#cover.open{transform:translateY(-100%);opacity:0}
#cover .small{letter-spacing:6px;font-size:.8rem;text-transform:uppercase}
#cover h1{font-size:4.5rem;margin:10px 0}
#guest{font-size:1.6rem;color:var(--gold);font-family:'Cormorant Garamond',serif;font-weight:600}
.btn{display:inline-block;margin-top:24px;padding:12px 32px;border:none;border-radius:50px;cursor:pointer;
  background:linear-gradient(135deg,var(--gold),var(--rose));color:var(--dark);font-weight:600;
  font-family:'Montserrat';letter-spacing:1px;transition:transform .3s,box-shadow .3s;text-decoration:none}
.btn:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(243,199,122,.5)}

/* ===== HERO ===== */
#hero{min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center;max-width:none;
  background:linear-gradient(rgba(42,27,46,.5),rgba(42,27,46,.8)),url('{{ $aset('img/pria.jpg') }}') center/cover fixed}
#hero h1{font-size:5rem;line-height:1.1}
#hero .date{letter-spacing:4px;margin-top:20px;font-size:1rem}

/* ===== MEMPELAI ===== */
.couple{display:flex;flex-wrap:wrap;gap:30px;justify-content:center;align-items:center}
.person{flex:1 1 250px;max-width:300px}
.person img{width:100%;aspect-ratio:3/4;object-fit:cover;border-radius:150px 150px 20px 20px;
  border:4px solid var(--gold);box-shadow:0 10px 30px rgba(0,0,0,.4)}
.person h3{font-family:'Great Vibes';font-size:2.4rem;color:var(--gold);font-weight:400;margin-top:14px}
.and{font-family:'Great Vibes';font-size:4rem;color:var(--gold)}

/* ===== COUNTDOWN ===== */
.count{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:20px}
.count div{background:var(--glass);border:1px solid var(--gold);border-radius:14px;width:80px;padding:14px 0}
.count b{display:block;font-size:1.9rem;color:var(--gold)}
.count span{font-size:.7rem;letter-spacing:2px;text-transform:uppercase}

/* ===== FORM ===== */
form{display:flex;flex-direction:column;gap:12px}
input,select,textarea{padding:12px;border-radius:10px;border:1px solid var(--gold);background:rgba(255,255,255,.12);
  color:var(--text);font-family:inherit;font-size:1rem}
input::placeholder,textarea::placeholder{color:#e8d5c4}
option{color:#000}
#wishes .wish{background:rgba(255,255,255,.1);border-radius:12px;padding:10px 14px;margin-top:10px;text-align:left}
.wish b{color:var(--gold)}

footer{padding:40px 20px 80px;background:rgba(42,27,46,.6)}

/* ===== PETALS (animasi kelopak) ===== */
.petal{position:fixed;top:-20px;width:12px;height:12px;background:var(--rose);border-radius:150% 0 150% 0;
  opacity:.7;z-index:1;pointer-events:none;animation:fall linear infinite}
@keyframes fall{to{transform:translateY(110vh) rotate(540deg)}}

/* ===== Animasi scroll ===== */
.reveal{opacity:0;transform:translateY(40px);transition:all 1s ease}
.reveal.show{opacity:1;transform:none}

#music{position:fixed;right:16px;bottom:16px;z-index:50;width:46px;height:46px;border-radius:50%;
  border:none;background:var(--gold);font-size:1.3rem;cursor:pointer}
@media(max-width:480px){#hero h1{font-size:3.6rem}#cover h1{font-size:3.4rem}}
/* NESATECH: placeholder netral + section fitur gaya tema asli */
.person .inisial{width:100%;aspect-ratio:3/4;display:flex;align-items:center;justify-content:center;border-radius:150px 150px 20px 20px;border:4px solid var(--gold);box-shadow:0 10px 30px rgba(0,0,0,.4);background:var(--glass);font-family:'Great Vibes',cursive;font-size:6rem;color:var(--gold)}
.galeri-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-top:24px}
.galeri-grid img{width:100%;height:220px;object-fit:cover;border-radius:16px;border:2px solid rgba(243,199,122,.6)}
.rek-nomor{font-size:1.5rem;font-weight:600;color:var(--gold);letter-spacing:1px}
</style>
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="nesa-k" content="{{ $kunciSesi }}">
<link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
<script src="{{ asset('js/nesa.js') }}?v=20261214-9" defer></script>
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
<body class="locked">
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


<!-- COVER -->
<div id="cover"@if($u->foto_sampul) style="background-image:linear-gradient(rgba(42,27,46,.65),rgba(42,27,46,.85)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}')"@endif>
  <p class="small">The Wedding Of</p>
  <h1>{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
  <p>Kepada Yth. Bapak/Ibu/Saudara/i</p>
  <p id="guest">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</p>
  <button class="btn" id="openBtn">Buka Undangan 💌</button>
</div>

<!-- HERO -->
<section id="hero"@if($u->foto_sampul) style="background-image:linear-gradient(rgba(42,27,46,.5),rgba(42,27,46,.8)),url('{{ route('undangan.media',[$u,'foto_sampul']) }}')"@endif>
  <p class="small" style="letter-spacing:6px">WE ARE GETTING MARRIED</p>
  <h1>{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h1>
  <p class="date">{{ strtoupper($u->tanggal_acara->translatedFormat('l · j F Y')) }}</p>
</section>

<!-- MEMPELAI -->
<section class="reveal">
  <h2>Mempelai</h2>
  <p>{{ $u->kutipan ?: '"Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup agar kamu merasa tenteram kepadanya."' }}</p>
  <br>
  <div class="couple">
    <div class="person">
      @if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}">@else<div class="inisial">{{ $inisialP }}</div>@endif
      <h3>{{ $u->nama_pria }}</h3>
      @if($u->ortu_pria)<p>{{ $u->ortu_pria }}</p>@endif
    </div>
    <div class="and">&</div>
    <div class="person">
      @if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}">@else<div class="inisial">{{ $inisialW }}</div>@endif
      <h3>{{ $u->nama_wanita }}</h3>
      @if($u->ortu_wanita)<p>{{ $u->ortu_wanita }}</p>@endif
    </div>
  </div>
</section>

<!-- COUNTDOWN -->
<section class="reveal">
  <h2>Menuju Hari Bahagia</h2>
  <div class="count">
    <div><b id="d">0</b><span>Hari</span></div>
    <div><b id="h">0</b><span>Jam</span></div>
    <div><b id="m">0</b><span>Menit</span></div>
    <div><b id="s">0</b><span>Detik</span></div>
  </div>
</section>

<!-- ACARA -->
<section class="reveal">
  <h2>Detail Acara</h2>
  <div class="card">
    <h3 class="script" style="font-size:2.2rem">{{ $u->judul_acara }}</h3>
    <p>{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}<br>Pukul {{ $jamAcara }}</p>
  </div>
  @foreach($u->acara as $a)
  <div class="card">
    <h3 class="script" style="font-size:2.2rem">{{ $a->nama_acara }}</h3>
    <p>{{ $a->tanggal->translatedFormat('l, j F Y') }}<br>Pukul {{ substr($a->jam_mulai,0,5) }}{{ $a->jam_selesai ? ' – '.substr($a->jam_selesai,0,5) : ' – selesai' }} WIB</p>
    <p><b>Lokasi:</b><br>{{ $a->lokasi }}<br>{{ $a->alamat }}</p>
    @if($a->link_maps)<a class="btn" target="_blank" rel="noopener" href="{{ $a->link_maps }}">📍 Lihat Peta</a>@endif
  </div>
  @endforeach
  <div class="card">
    <p><b>Lokasi:</b><br>{{ $u->nama_tempat }}<br>{{ $u->alamat_tempat }}</p>
    @if($u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http','https'], true))<a class="btn" target="_blank" rel="noopener" href="{{ $u->link_maps }}">📍 Lihat Peta</a>@endif
    <a class="btn" target="_blank" rel="noopener" href="{{ $kalender }}">📅 Simpan Tanggal</a>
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

<!-- RSVP -->
<section class="reveal">
  <h2>RSVP & Ucapan</h2>
  <div class="card">
    <form id="rsvp" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
      @csrf @include('partials.hp')
      <input id="name" value="{{ $tamu?->nama_tamu }}" placeholder="Nama Anda" readonly>
      <select id="status" name="status_kehadiran" required>@foreach(\App\Models\Rsvp::LABEL as $nilai => $label)<option value="{{ $nilai }}" @selected(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === $nilai)>{{ $label }}</option>@endforeach</select>
      <input type="number" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" placeholder="Jumlah orang" required>
      <textarea id="msg" name="isi_ucapan" rows="3" maxlength="350" placeholder="Tulis ucapan & doa...">{{ old('isi_ucapan') }}</textarea>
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
  <div class="card">
    <h3 class="script" style="font-size:2.2rem">{{ $r->nama_bank }}</h3>
    <p class="rek-nomor">{{ $r->nomor_rekening }}</p>
    <p>a.n. {{ $r->atas_nama }}</p>
    <button type="button" class="btn" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin No. Rekening</button>
  </div>
  @endforeach
  <div class="card">@if($bisaIsi)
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
  <h2 style="margin-top:20px">{{ $u->nama_pria }} &amp; {{ $u->nama_wanita }}</h2>
  <p style="font-size:.9rem"><a href="{{ route('beranda') }}" target="_blank" rel="noopener" style="color:inherit">Dibuat dengan NESATECH</a></p>
</footer>

<button id="music" title="Musik">🎵</button>
<!-- Opsional: taruh file musik di folder 'img' lalu ganti nama file di bawah -->
<audio id="bgm" loop preload="none" src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('img/audio-musik.mpeg') }}"></audio>

<script>

// 2. Buka undangan
document.getElementById('openBtn').addEventListener('click', () => {
  document.getElementById('cover').classList.add('open');
  document.body.classList.remove('locked');
  document.getElementById('bgm').play().catch(() => {});
});

// 3. Tombol musik
const bgm = document.getElementById('bgm');
document.getElementById('music').addEventListener('click', () => bgm.paused ? bgm.play() : bgm.pause());

// 4. Countdown
const target = new Date(window.NESA_TANGGAL || '2026-12-20T08:00:00+07:00').getTime();
function tick() {
  let diff = Math.max(0, target - Date.now());
  const set = (id, v) => document.getElementById(id).textContent = v;
  set('d', Math.floor(diff / 864e5));
  set('h', Math.floor(diff % 864e5 / 36e5));
  set('m', Math.floor(diff % 36e5 / 6e4));
  set('s', Math.floor(diff % 6e4 / 1e3));
}
tick(); setInterval(tick, 1000);

// 5. Kelopak jatuh
for (let i = 0; i < 18; i++) {
  const p = document.createElement('div');
  p.className = 'petal';
  p.style.left = Math.random() * 100 + 'vw';
  p.style.animationDuration = 8 + Math.random() * 10 + 's';
  p.style.animationDelay = -Math.random() * 15 + 's';
  p.style.transform = 'scale(' + (0.6 + Math.random()) + ')';
  document.body.appendChild(p);
}

// 6. Animasi muncul saat scroll
const io = new IntersectionObserver(es => es.forEach(e => e.isIntersecting && e.target.classList.add('show')), {threshold: .15});
document.querySelectorAll('.reveal').forEach(el => io.observe(el));


</script>
</body>
</html>