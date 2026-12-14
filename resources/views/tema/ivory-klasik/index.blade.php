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
    $aset = fn ($f) => asset('desain/ivory-klasik/asli/' . $f);
    $jam = fn ($j) => str_replace(':', '.', substr((string) $j, 0, 5));
    $mapsOk = $u->link_maps && in_array(parse_url($u->link_maps, PHP_URL_SCHEME), ['http', 'https'], true);
@endphp
<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>{{ $u->pasangan() }}</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
	<link href="{{ $aset('style.css') }}" rel="stylesheet">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nesa-k" content="{{ $kunciSesi }}">
    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <script src="{{ asset('js/nesa.js') }}?v=20261207-9" defer></script>
    <script>window.NESA_TANGGAL = '{{ $mulai->toIso8601String() }}';</script>
    <style>
    .bilah-contoh{position:fixed;inset:0 0 auto;z-index:3000;display:flex;align-items:center;gap:12px;justify-content:space-between;padding:8px clamp(10px,3vw,22px);background:rgba(143,111,39,.92);color:#fff;font-size:.84rem;font-family:system-ui,sans-serif;backdrop-filter:blur(8px)}
    .bilah-contoh a,.bilah-contoh button{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none}
    .bilah-contoh .bc-nama{opacity:.75}
    .bilah-contoh button,.bilah-contoh .bc-pesan{border:0;background:#fff;color:#8f6f27;padding:7px 14px;border-radius:999px;font-weight:700;cursor:pointer;white-space:nowrap}
    .bilah-contoh del{color:#b1392f;font-weight:500}
    .bilah-contoh .ikon{width:1.1em;height:1.1em;flex:none}
    .bilah-draft{background:#8a5a16}
    @@media (max-width:480px){.bilah-contoh .bc-nama{display:none}}
    .toast-nesa{position:fixed;left:50%;top:56px;transform:translateX(-50%);z-index:3100;background:#8f6f27;color:#fff;padding:12px 18px;border-radius:12px;font-size:.92rem;font-family:system-ui,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.18);max-width:92vw;text-align:center}
    .toast-nesa.toast-galat{background:#9d2c22}
    .hp{position:absolute !important;left:-10000px;width:1px;height:1px;overflow:hidden}
    
    .foto-placeholder{aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at 50% 40%,#fff8e8,var(--placeholder) 75%);font-size:3rem;color:var(--gold)}
    .foto-placeholder .inisial-besar{font-family:'Great Vibes',cursive;font-size:4rem;color:var(--gold-dark)}
    .nesa-galeri{display:grid;grid-template-columns:repeat(2,1fr);gap:.8rem;max-width:720px;margin:0 auto}
    .nesa-galeri figure{margin:0;overflow:hidden;border-radius:8px;border:1px solid var(--border)}
    .nesa-galeri img{width:100%;height:100%;aspect-ratio:1;object-fit:cover;display:block}
    .kartu-rekening{max-width:420px;margin:0 auto 1rem}
    .kartu-rekening strong{display:block;font-size:1.5rem;color:var(--gold-dark);margin:.3rem 0}
    .konfirmasi-amplop{max-width:560px;margin:1.5rem auto 0;text-align:left}
    .konfirmasi-amplop summary{cursor:pointer;text-align:center;color:var(--gold-dark);font-weight:500;margin-bottom:1rem}
    .aksi-acara{display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap;margin-top:2.25rem}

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

	<audio id="bgMusic" src="{{ $u->musik ? route('undangan.media',[$u,'musik']) : $aset('musik.mp3') }}" loop preload="none"></audio>
	<button id="btnMusic" class="btn-music d-none" type="button" aria-label="Putar/Jeda musik">🎵</button>
	<section id="cover" class="cover">
		<span class="star" style="--x:8%;--y:9%;--s:1.5rem;--d:0s" aria-hidden="true">✦</span>
		<span class="star" style="--x:86%;--y:7%;--s:1.1rem;--d:.6s;--c:#8f6f27" aria-hidden="true">✧</span>
		<span class="star" style="--x:22%;--y:22%;--s:.9rem;--d:1.2s;--c:#8f6f27" aria-hidden="true">★</span>
		<span class="star" style="--x:76%;--y:20%;--s:1.7rem;--d:.3s" aria-hidden="true">✦</span>
		<span class="star" style="--x:5%;--y:46%;--s:1.2rem;--d:1.5s;--c:#8f6f27" aria-hidden="true">✧</span>
		<span class="star" style="--x:92%;--y:44%;--s:1.4rem;--d:.9s" aria-hidden="true">✦</span>
		<span class="star" style="--x:13%;--y:74%;--s:1.6rem;--d:.4s;--c:#8f6f27" aria-hidden="true">✦</span>
		<span class="star" style="--x:84%;--y:72%;--s:1.1rem;--d:1.8s" aria-hidden="true">✧</span>
		<span class="star" style="--x:30%;--y:91%;--s:1.2rem;--d:1.1s" aria-hidden="true">✦</span>
		<span class="star" style="--x:68%;--y:90%;--s:1.6rem;--d:.7s;--c:#8f6f27" aria-hidden="true">✦</span>
		<div class="cover-frame">
			<div class="crest" aria-hidden="true">✦</div>
			<p class="eyebrow">The Wedding Of</p>
			<h1 class="script names">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h1>
			<p class="cover-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
			<div id="coverGuest" class="cover-guest">
			<p>Kepada Yth.</p>
			<strong id="guestName">{{ $tamu?->nama_tamu ?? 'Tamu Undangan' }}</strong>
		</div>
			<button id="btnOpen" type="button" class="btn btn-gold">Buka Undangan</button>
		</div>
	</section>

	<header id="pembuka" class="pembuka">
		<span class="star" style="--x:10%;--y:14%;--s:1.4rem;--d:0s" aria-hidden="true">✦</span>
		<span class="star" style="--x:88%;--y:18%;--s:1rem;--d:.8s" aria-hidden="true">✧</span>
		<span class="star" style="--x:18%;--y:78%;--s:1.1rem;--d:1.4s" aria-hidden="true">✧</span>
		<span class="star" style="--x:80%;--y:76%;--s:1.6rem;--d:.4s" aria-hidden="true">✦</span>
		<span class="star" style="--x:50%;--y:8%;--s:.9rem;--d:1.1s" aria-hidden="true">★</span>
		<span class="star" style="--x:46%;--y:90%;--s:1rem;--d:1.7s" aria-hidden="true">✦</span>
		<div class="pembuka-inner reveal">
			<p class="eyebrow">Kami Mengundang Anda</p>
			<h1 class="script names">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h1>
			<p class="pembuka-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
		</div>
	</header>

	<section id="mempelai" class="section-pad">
		<div class="container reveal">
			<p class="quote">
				{{ $u->kutipan ?: '“Dialah yang menciptakan kamu dari diri yang satu, dan darinya Dia menciptakan pasangannya, agar dia merasa senang kepadanya.”' }}
				@if(!$u->kutipan)<span class="quote-source">(QS. Al-A'raf: 189)</span>@endif
			</p>
			<h2 class="script section-title">Mempelai</h2>
			<figure class="foto-mempelai">
				@if($u->foto_sampul)<img src="{{ route('undangan.media',[$u,'foto_sampul']) }}" alt="{{ $u->pasangan() }}">@else<div class="foto-placeholder" aria-hidden="true"><span class="inisial-besar">{{ \Illuminate\Support\Str::substr($u->nama_pria,0,1) }} &amp; {{ \Illuminate\Support\Str::substr($u->nama_wanita,0,1) }}</span></div>@endif
			</figure>
			<div class="couple">
				<div>
					@if($u->foto_pria)<img src="{{ route('undangan.media',[$u,'foto_pria']) }}" alt="{{ $u->nama_pria }}" style="width:130px;height:130px;object-fit:cover;border-radius:50%;border:3px solid var(--gold-light);margin:0 auto 1rem">@endif
				<h3 class="script nama-mempelai">{{ $u->nama_pria }}</h3>
					@if($u->ortu_pria)<p class="parents">{{ $u->ortu_pria }}</p>@endif
				</div>
				<div>
					@if($u->foto_wanita)<img src="{{ route('undangan.media',[$u,'foto_wanita']) }}" alt="{{ $u->nama_wanita }}" style="width:130px;height:130px;object-fit:cover;border-radius:50%;border:3px solid var(--gold-light);margin:0 auto 1rem">@endif
				<h3 class="script nama-mempelai">{{ $u->nama_wanita }}</h3>
					@if($u->ortu_wanita)<p class="parents">{{ $u->ortu_wanita }}</p>@endif
				</div>
			</div>
		</div>
	</section>

	<section id="countdown" class="section-pad countdown-section">
		<div class="container reveal">
			<h2 class="script section-title">Menuju Hari Bahagia</h2>
			<div class="countdown-row">
				<div class="count-box">
					<span class="count-num" id="cdDays">00</span>
					<span class="count-label">Hari</span>
				</div>
				<div class="count-box">
					<span class="count-num" id="cdHours">00</span>
					<span class="count-label">Jam</span>
				</div>
				<div class="count-box">
					<span class="count-num" id="cdMins">00</span>
					<span class="count-label">Menit</span>
				</div>
				<div class="count-box">
					<span class="count-num" id="cdSecs">00</span>
					<span class="count-label">Detik</span>
				</div>
			</div>
		</div>
	</section>

	<section id="acara" class="section-pad">
		<div class="container reveal">
			<h2 class="script section-title">Detail Acara</h2>
			<div class="event-grid">
			<div class="card-acara">
				<h4 class="script card-title-script">{{ $u->judul_acara }}</h4>
				<p class="event-date">{{ $u->tanggal_acara->translatedFormat('l, j F Y') }}</p>
				<p class="event-time">Pukul {{ $jam($u->jam_mulai) }} WIB - {{ $u->jam_selesai ? $jam($u->jam_selesai) . ' WIB' : 'selesai' }}</p>
				<p>{{ $u->nama_tempat }}<br>{{ $u->alamat_tempat }}</p>
			</div>
			@foreach($u->acara as $a)
			<div class="card-acara">
				<h4 class="script card-title-script">{{ $a->nama_acara }}</h4>
				<p class="event-date">{{ $a->tanggal->translatedFormat('l, j F Y') }}</p>
				<p class="event-time">Pukul {{ $jam($a->jam_mulai) }} WIB{{ $a->jam_selesai ? ' - ' . $jam($a->jam_selesai) . ' WIB' : '' }}</p>
				<p>{{ $a->lokasi }}<br>{{ $a->alamat }}</p>
				@if($a->link_maps)<p><a href="{{ $a->link_maps }}" target="_blank" rel="noopener">Lihat Lokasi</a></p>@endif
			</div>
			@endforeach
		</div>
		<div class="aksi-acara">
			@if($mapsOk)<a href="{{ $u->link_maps }}" target="_blank" rel="noopener" class="btn btn-gold">📍 Buka Google Maps</a>@endif
			<a href="{{ $kalender }}" target="_blank" rel="noopener" class="btn btn-gold">Simpan Tanggal</a>
		</div>
		</div>
	</section>

	<section id="kehadiran" class="section-pad">
		<div class="container reveal">
			<h2 class="script section-title">Konfirmasi &amp; Doa</h2>
			<p class="section-lead">
				Mohon konfirmasi kehadiran Anda dan sampaikan ucapan serta doa untuk kedua mempelai.
			</p>
			<form id="kehadiranForm" class="kehadiran-form" method="post" @if($bisaIsi) action="{{ route('undangan.rsvp', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman @else onsubmit="return false" @endif>
				@csrf @include('partials.hp')
				<div class="field">
					<label for="kehadiranName">Nama Tamu</label>
					<input type="text" id="kehadiranName" maxlength="50" placeholder="Tulis nama Anda" autocomplete="name" value="{{ $tamu?->nama_tamu ?? '' }}" readonly>
				</div>
				<div class="field">
					<span class="field-label" id="statusLabel">Konfirmasi Kehadiran</span>
					<div class="attend" role="radiogroup" aria-labelledby="statusLabel">
						<div class="attend-option">
							<input type="radio" name="status_kehadiran" id="statusHadir" value="hadir" required @checked(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'hadir')>
							<label for="statusHadir">Hadir</label>
						</div>
						<div class="attend-option">
							<input type="radio" name="status_kehadiran" id="statusTidak" value="tidak_hadir" required @checked(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'tidak_hadir')>
							<label for="statusTidak">Tidak Hadir</label>
					</div>
					<div class="attend-option">
						<input type="radio" name="status_kehadiran" id="statusRagu" value="ragu" required @checked(old('status_kehadiran', $tamu?->rsvp?->status_kehadiran ?? 'hadir') === 'ragu')>
						<label for="statusRagu">Belum Pasti</label>
					</div>
					</div>
				</div>
				<div class="field">
					<label for="kehadiranMessage">Ucapan &amp; Doa</label>
					<textarea id="kehadiranMessage" name="isi_ucapan" rows="4" maxlength="350" placeholder="Tulis ucapan dan doa untuk kedua mempelai">{{ old('isi_ucapan') }}</textarea>
				</div>
				<div class="field">
					<label for="kehadiranJumlah">Jumlah Orang</label>
					<input type="number" id="kehadiranJumlah" name="jumlah_orang" min="1" max="5" value="{{ old('jumlah_orang', max(1, $tamu?->rsvp?->jumlah_orang ?? 1)) }}" required style="width:100%;padding:.7rem .9rem;border:1px solid var(--border);border-radius:4px;font-family:inherit">
				</div>
				<button type="submit" class="btn btn-gold" @disabled(!$bisaIsi)>Kirim Ucapan &amp; Doa</button>
				<p id="kehadiranNote" class="form-note" role="status" data-pesan></p>
			</form>
			<div class="kehadiran-stats">
				<span class="stat"><strong id="statHadir">{{ $u->ucapan->count() }}</strong> Ucapan</span>
							</div>
			<div id="wishList" class="wish-list" aria-live="polite">
				@forelse($u->ucapan as $c)
				<div class="wish"><div class="wish-head"><span class="wish-name">{{ $c->nama_pengirim }}</span><span class="wish-time">{{ $c->tanggal_kirim->diffForHumans() }}</span></div><p class="wish-text">{{ $c->isi_ucapan }}</p></div>
				@empty
				<p class="wish-empty">Belum ada ucapan. Jadilah yang pertama!</p>
				@endforelse
			</div>
		</div>
	</section>
	
	
	@if($u->galeri->isNotEmpty())
	<section id="galeri" class="section-pad">
		<div class="container reveal">
			<h2 class="script section-title">Galeri</h2>
			<div class="nesa-galeri">
				@foreach($u->galeri as $f)
				<figure><img src="{{ route('undangan.foto', [$u, $f]) }}" loading="lazy" alt="{{ $f->keterangan ?: 'Foto ' . $u->pasangan() }}"></figure>
				@endforeach
			</div>
		</div>
	</section>
	@endif

	@if($u->rekening->isNotEmpty())
	<section id="amplop" class="section-pad">
		<div class="container reveal">
			<h2 class="script section-title">Amplop Digital</h2>
			<p class="section-lead">Doa restu Anda sudah cukup. Bila ingin memberi tanda kasih, bisa melalui:</p>
			@foreach($u->rekening as $r)
			<div class="card-acara kartu-rekening">
				<small>{{ $r->nama_bank }}</small>
				<strong>{{ $r->nomor_rekening }}</strong>
				<p>a.n. {{ $r->atas_nama }}</p>
				<button type="button" class="btn btn-gold" data-salin="{{ preg_replace('/\D/', '', $r->nomor_rekening) }}">Salin</button>
			</div>
			@endforeach
			@if($bisaIsi)
			<details class="konfirmasi-amplop">
				<summary>Sudah kirim? Konfirmasi di sini</summary>
				<form class="kehadiran-form" method="post" action="{{ route('undangan.amplop', ['undangan' => $u, 'kode' => $tamu->kode_akses]) }}" data-aman>
					@csrf @include('partials.hp')
					<div class="field"><label for="amplopRekening">Ke Rekening</label>
						<select id="amplopRekening" name="id_rekening" required style="width:100%;padding:.7rem .9rem;border:1px solid var(--border);border-radius:4px;font-family:inherit">@foreach($u->rekening as $r)<option value="{{ $r->id_rekening }}">{{ $r->nama_bank }} · {{ $r->atas_nama }}</option>@endforeach</select></div>
					<div class="field"><label for="amplopNominal">Nominal (Rp)</label>
						<input type="number" id="amplopNominal" name="nominal" min="1000" step="1000" required style="width:100%;padding:.7rem .9rem;border:1px solid var(--border);border-radius:4px;font-family:inherit"></div>
					<div class="field"><label for="amplopPesan">Pesan (opsional)</label>
						<input type="text" id="amplopPesan" name="pesan" maxlength="255"></div>
					<button type="submit" class="btn btn-gold">Kirim Konfirmasi</button>
					<p class="form-note" data-pesan role="alert"></p>
				</form>
			</details>
			@endif
		</div>
	</section>
	@endif

	<footer class="site-footer">
		<div class="container">
			<p>Merupakan suatu kehormatan bagi kami atas kehadiran Anda.</p>
			<h3 class="script">{{ $u->nama_wanita }} &amp; {{ $u->nama_pria }}</h3>
			<small>&copy; 2026 Undangan Digital</small>
		</div>
	</footer>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
	<script src="{{ $aset('script.js') }}"></script>
</body>
</html>