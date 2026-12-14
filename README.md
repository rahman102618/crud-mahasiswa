> **Revisi terbaru:** untuk update proyek Windows yang sudah berjalan, ikuti `MULAI_DI_SINI.txt` dan `CATATAN_REVISI.md`. Jangan impor SQL lama atau menggunakan migrate:fresh.

# NESATECH · Undangan Pernikahan Digital

Laravel 13 · Blade · CSS & JS murni · SQLite (presentasi) atau MySQL/XAMPP.

## Menjalankan

Butuh PHP 8.3+, Composer 2, ekstensi `pdo_sqlite`/`pdo_mysql`, `openssl`.

```bash
composer setup                                  # install, .env, APP_KEY, migrate --seed
php artisan nesatech:admin admin@nesatech.test  # buat admin (sandi min. 12, huruf + angka)
php artisan db:seed --class=DemoSeeder          # opsional: data contoh untuk dashboard
php artisan serve --host=127.0.0.1 --port=8000
```

Buka **http://127.0.0.1:8000** (bukan IP LAN: enkripsi browser/WebCrypto hanya aktif di `https://` atau `127.0.0.1`).
Tautan verifikasi email & reset sandi tercatat di `storage/logs/laravel.log` (`MAIL_MAILER=log`).

**MySQL/XAMPP:** buat database `nesatech_db`, isi `DB_CONNECTION=mysql` dan kredensial di `.env`, lalu `php artisan migrate --seed` hanya pada database baru. Untuk database lama jalankan `php artisan migrate` tanpa fresh. Skema SQL lengkap ada di `database/undangan_digital.sql`.

**Uji otomatis:** `php artisan test` (7 skenario: keamanan, klaim UNESA, pesan → bayar → undangan → RSVP).

## Keamanan

| Lapisan | Implementasi |
| --- | --- |
| Kunci induk | `NESATECH_KEY` (.env), tidak pernah dikirim ke browser |
| Hash sandi | bcrypt 12 rounds (cast `hashed` di model `Pengguna`) |
| AES-256-GCM (kirim) | Field sandi dienkripsi di browser (`public/js/nesa.js`) dengan kunci acak 256 bit per sesi; server menolak sandi polos |
| AES-256-GCM (simpan) | `pengguna.no_hp`, `tamu.no_hp`, `rekening.nomor_rekening` (cast `App\Casts\Aes`) |
| Signature header | `Sign`, `X-Nesa-Waktu`, `X-Nesa-Nonce`, `X-Nesa-Signature` (alias) = HMAC-SHA256(`waktu\|METHOD\|/path\|nonce`); berlaku 300 dtk, nonce sekali pakai |
| Anti-bot | honeypot `nesa_hp`, rate limit per route, log login (`log_login`) |
| Lainnya | CSRF, sesi terenkripsi, header `X-Frame-Options`/`nosniff`, file upload privat |

Middleware: `app/Http/Middleware/Aman.php`. Kriptografi: `app/Support/Kripto.php`.

## Klaim gratis UNESA

Akun berakhiran `@mhs.unesa.ac.id` (daftar biasa atau Google) bisa klaim 1 undangan tema aktif gratis.
Syarat: email terverifikasi (Google otomatis; daftar biasa lewat tautan email). Dicatat di tabel `klaim_gratis` (unik per pengguna).

## Endpoint

| Method | URL | Keterangan | Akses |
| --- | --- | --- | --- |
| GET | `/` | Beranda | publik |
| GET | `/tema` · `/tema/{slug}` | Katalog · contoh tema | publik |
| GET | `/undangan/{slug}?tamu={kode}` | Undangan untuk tamu | publik |
| POST | `/undangan/{slug}/rsvp/{kode}` | RSVP + ucapan | aman |
| POST | `/undangan/{slug}/amplop/{kode}` | Konfirmasi amplop | aman |
| POST | `/asisten` | Tanya asisten AI | aman |
| POST | `/midtrans/notifikasi` | Webhook Midtrans | server |
| GET/POST | `/masuk` · `/daftar` | Masuk · daftar | tamu, aman |
| GET/POST | `/lupa-sandi` · `/reset-sandi/{token}` · `/reset-sandi` | Reset sandi | tamu, aman |
| GET | `/lupa-sandi/terkirim` · `/lupa-sandi/gagal` | Hasil permintaan reset | tamu, sesi |
| GET | `/auth/google` | Login Google | tamu |
| POST | `/keluar` | Keluar | login |
| GET | `/akun` · `/akun/pengaturan` | Ringkasan · pengaturan | pelanggan |
| PUT | `/akun/profil` · `/akun/sandi` | Ubah profil · sandi | pelanggan, aman |
| POST | `/pesan/{slug}` | Buat pesanan | pelanggan, aman |
| POST | `/klaim-gratis` | Klaim UNESA | pelanggan, aman |
| GET | `/akun/pesanan/{kode}` | Detail & bayar | pelanggan |
| POST | `/akun/pesanan/{kode}/bukti` · `/midtrans` · `/review` | Bukti · Snap · ulasan | pelanggan |
| POST | `/akun/pesanan/{kode}/batal` | Batalkan pesanan belum dibayar | pelanggan, pemilik |
| GET/PUT | `/akun/undangan/{kode}` | Editor undangan | pelanggan |
| POST/DELETE | `/akun/undangan/{kode}/tamu` · `/rekening` · `/foto` | Kelola isi | pelanggan |
| GET | `/admin` | Dashboard | admin |
| GET/PATCH | `/admin/pesanan` · `/admin/pembayaran` | Pesanan · verifikasi | admin |
| CRUD | `/admin/tema` | Tema (aktif / segera / draft) | admin |
| GET | `/admin/undangan` · `/review` · `/pengguna` · `/klaim` · `/keamanan` · `/laporan` | Data | admin |
| GET/PUT | `/admin/pengaturan` | Situs, promo, profil, sandi | admin |

Semua mutasi web wajib Sign + nonce + waktu, CSRF, serta otorisasi route. GET/HEAD/OPTIONS tidak memerlukan Sign; webhook Midtrans menggunakan verifikasi provider. HMAC mengikat metode dan URI, bukan seluruh isi body. Kunci sesi tersedia pada browser; ini bukan perlindungan dari pengguna yang mengendalikan browser dan tidak menggantikan HTTPS.

## Database (16 tabel)

`pengguna`, `kategori`, `template`, `pesanan`, `pembayaran`, `undangan`, `tamu`, `rsvp`, `ucapan`, `rekening`, `amplop_digital`, `galeri`, `review`, `klaim_gratis`, `pengaturan`, `log_login` (+ `password_reset_tokens`).
Migrasi: `database/migrations/2026_12_07_000000_buat_skema_nesatech.php`.

## Integrasi opsional (.env)

- Google: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, redirect `APP_URL/auth/google/callback`.
- Asisten AI: `GEMINI_API_KEY` (tanpa key, asisten menjawab dari data toko).
- Midtrans: `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, webhook `APP_URL/midtrans/notifikasi`.
- Email: isi SMTP lalu `MAIL_MAILER=smtp`.

Lihat `STRUKTUR.md` untuk peta folder dan cara menambah tema.
