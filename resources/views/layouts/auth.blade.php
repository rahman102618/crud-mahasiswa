@extends('layouts.situs')
@section('kelas-body', 'hal-auth')
@section('isi')
<section class="auth">
    @php
        // Panel kiri: isi utama berbeda sesuai fungsi tiap halaman
        // (bukan sekadar beda gambar) — kolase tema hanya pendukung kecil di bawah.
        $varian = match (true) {
            request()->routeIs('daftar') => [
                'jenis' => 'daftar',
                'tema' => ['sakura-pink', 'awan-biru', 'sage-garden'],
                'judul' => 'Mulai buat undanganmu',
                'teks' => 'Satu akun untuk semua kebutuhan undangan digitalmu.',
            ],
            request()->routeIs('google.lengkapi') => [
                'jenis' => 'lengkapi',
                'tema' => ['keraton-sogan', 'lentera-senja', 'maroon-royale'],
                'judul' => 'Halo!',
                'teks' => 'Satu langkah lagi — lengkapi nomor WhatsApp-mu dan akunmu siap dipakai.',
            ],
            request()->routeIs('sandi.lupa') => [
                'jenis' => 'lupa',
                'tema' => ['senja-ungu', 'navy-scrapbook', 'winter-floral'],
                'judul' => 'Akunmu tetap aman',
                'teks' => 'Lupa kata sandi itu wajar. Tautan reset hanya dikirim ke email pemilik akun.',
            ],
            request()->routeIs('password.reset') && !View::hasSection('auth-varian') => [
                'jenis' => 'reset',
                'tema' => ['emerald-forest', 'golden-ivory', 'burgundy-silk'],
                'judul' => 'Satu sandi baru, akunmu aman lagi.',
                'teks' => 'Pilih kata sandi yang kuat dan hanya kamu yang tahu.',
            ],
            request()->routeIs('sandi.terkirim', 'otp.form') => [
                'jenis' => 'otp',
                'tema' => ['rose-gold-minimal', 'sakura-beige', 'sakinah-sage'],
                'judul' => 'Cek emailmu',
                'teks' => 'Kode verifikasi 6 angka sudah meluncur ke kotak masukmu.',
            ],
            View::hasSection('auth-varian') && trim(View::getSection('auth-varian')) === 'kedaluwarsa' => [
                'jenis' => 'kedaluwarsa',
                'tema' => ['retro-cinema', 'senja-ungu', 'navy-scrapbook'],
                'judul' => 'Tautannya sudah kedaluwarsa',
                'teks' => 'Demi keamanan, tautan reset hanya berlaku sebentar. Minta tautan baru saja — sebentar kok.',
            ],
            View::hasSection('auth-varian') && trim(View::getSection('auth-varian')) === 'admin' => [
                'jenis' => 'admin',
                'tema' => ['champagne-noir', 'maroon-royale', 'keraton-sogan'],
                'judul' => 'Sepertinya kamu salah alamat',
                'teks' => 'Halaman ini khusus pengelola NESATECH. Kamu bisa kembali ke beranda atau masuk sebagai pelanggan.',
            ],
            default => [ // masuk
                'jenis' => 'masuk',
                'tema' => ['enchanted-garden', 'selaras', 'wayang-emas'],
                'judul' => 'Selamat datang kembali',
                'teks' => 'Undanganmu menunggu. Lanjutkan dari tempat terakhir kamu berhenti.',
            ],
        };
        $jumlahTema = max(count(config('nesatech.tema', [])) - 1, 0); // tanpa Daf & Dyy (segera hadir)
        $namaGoogle = trim((string) (session('google_daftar.nama') ?? ''));
        $namaSapa = $namaGoogle !== '' ? explode(' ', $namaGoogle)[0] : '';
        if ($varian['jenis'] === 'lengkapi' && $namaSapa !== '') {
            $varian['judul'] = 'Halo, ' . $namaSapa . '!';
        }
    @endphp
    <aside class="auth-sisi" aria-hidden="true">
        <img class="auth-watermark" src="{{ asset("img/logo@2x.png") }}" alt="" aria-hidden="true">
        <img class="auth-logo" src="{{ asset('img/logo@2x.png') }}" alt="">
        <div class="auth-sisi-teks">
            <p class="label-kecil">NESATECH</p>
            <p class="auth-kutip">{{ $varian['judul'] }}</p>
            <p class="auth-sisi-sub">{{ $varian['teks'] }}</p>
        </div>

        <div class="auth-isi-panel">
            @switch($varian['jenis'])
                @case('masuk')
                    {{-- Sapaan + statistik jujur dari katalog/fitur situs --}}
                    <div class="auth-stat">
                        <div><strong>{{ $jumlahTema }}</strong><span>tema undangan</span></div>
                        <div><strong>6</strong><span>fitur tamu: RSVP, ucapan, amplop, musik, peta, hitung mundur</span></div>
                        <div><strong>&infin;</strong><span>edit kapan saja</span></div>
                    </div>
                @break

                @case('daftar')
                    {{-- Langkah 1-2-3 --}}
                    <ol class="auth-langkah auth-langkah-besar">
                        <li><b>1</b><span><strong>Pilih tema</strong><small>{{ $jumlahTema }} desain siap pakai, tinggal sesuaikan</small></span></li>
                        <li><b>2</b><span><strong>Isi data mempelai</strong><small>Foto, jadwal acara, dan lokasi</small></span></li>
                        <li><b>3</b><span><strong>Bagikan tautan</strong><small>Tamu RSVP langsung dari undangan</small></span></li>
                    </ol>
                @break

                @case('lengkapi')
                    {{-- Sambutan personal --}}
                    <div class="auth-sapa">
                        <span class="auth-sapa-avatar">{{ $namaSapa !== '' ? mb_strtoupper(mb_substr($namaSapa, 0, 1)) : 'N' }}</span>
                        <div><strong>Akun Google terhubung</strong><small>Tinggal nomor WhatsApp, lalu selesai.</small></div>
                        <span class="auth-sapa-cek">@ikon('cek')</span>
                    </div>
                    <p class="auth-catatan">@ikon('wa') Nomor WhatsApp dipakai untuk info pesanan dan bantuan admin — bukan untuk spam.</p>
                @break

                @case('lupa')
                    {{-- Penenang keamanan --}}
                    <div class="auth-simbol auth-simbol-besar">@ikon('perisai')</div>
                    <ul class="auth-cek">
                        <li>@ikon('cek') Undangan dan pesananmu tidak berubah</li>
                        <li>@ikon('cek') Tautan reset hanya ke email pemilik akun</li>
                        <li>@ikon('cek') Tautan berlaku sebentar dan sekali pakai</li>
                    </ul>
                @break

                @case('reset')
                    {{-- Gembok emas besar --}}
                    <div class="auth-simbol auth-simbol-besar auth-simbol-emas">@ikon('kunci')</div>
                    <p class="auth-catatan">@ikon('perisai') Buat sandi yang hanya kamu yang tahu — jangan pakai tanggal lahir ya.</p>
                @break

                @case('otp')
                    {{-- Amplop besar + kode melayang --}}
                    <div class="auth-amplop">
                        <span class="auth-amplop-ikon">@ikon('surat')</span>
                        <span class="auth-kode-chip" style="--i:0">•</span>
                        <span class="auth-kode-chip" style="--i:1">•</span>
                        <span class="auth-kode-chip" style="--i:2">•</span>
                        <span class="auth-kode-chip" style="--i:3">•</span>
                        <span class="auth-kode-chip" style="--i:4">•</span>
                        <span class="auth-kode-chip" style="--i:5">•</span>
                    </div>
                    <p class="auth-catatan">@ikon('jam') Kode berlaku 5 menit. Belum terlihat? Periksa folder spam/promosi.</p>
                @break

                @case('kedaluwarsa')
                    {{-- Tautan patah --}}
                    <div class="auth-tautan-patah" aria-hidden="true">
                        <span class="auth-rantai kiri">@ikon('tautan')</span>
                        <span class="auth-rantai kanan">@ikon('tautan')</span>
                    </div>
                    <ol class="auth-langkah">
                        <li><b>1</b><span>Kembali ke halaman <strong>Lupa sandi</strong></span></li>
                        <li><b>2</b><span>Masukkan emailmu lagi</span></li>
                        <li><b>3</b><span>Tautan baru kami kirim — segera dipakai ya</span></li>
                    </ol>
                @break

                @case('admin')
                    {{-- Sopan mengarahkan --}}
                    <div class="auth-simbol auth-simbol-besar">@ikon('daun')</div>
                    <ul class="auth-cek">
                        <li>@ikon('hati') Beranda NESATECH terbuka untuk semua</li>
                        <li>@ikon('user') Pelanggan masuk lewat halaman Masuk</li>
                    </ul>
                @break
            @endswitch
        </div>

        <div class="auth-bawah">
            <p class="auth-chip">© {{ date("Y") }} NESATECH — Undangan Digital</p>
        </div>
    </aside>
    <div class="auth-utama">
        <div class="auth-kartu">
            @yield('form')
        </div>
    </div>
</section>
@endsection
