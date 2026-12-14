# NESATECH | Revisi 2 — pertahankan desain asli

## Pemulihan desain awal
- Menggunakan kembali markup, warna, ukuran, background, layout, dan CSS asli dari DOC-20261206-WA0030(2).zip. Perubahan pada fitur yang diminta tetap dibawa dari revisi sebelumnya.
- Hero asli: latar gradien, logo daun berputar, animasi teks bertahap, mockup HP mengambang, kartu mengambang, dan tilt desktop dipulihkan. Tilt dibatasi satu pembaruan per frame. Efek blur/shadow dikurangi tanpa menghapus gerak.
- Pita berjalan, ulasan dan FAQ, panel hijau UNESA dengan pola titik, panel login asli, serta CTA hijau dengan daun bergerak dipulihkan. Bagian fitur panjang dan empat langkah tidak dikembalikan sesuai permintaan.
- Selaras menggunakan kembali bunga, CSS animasi, dan daun jatuh dari tema NESATECH awal; foto dan musik tambahan tetap tersedia. Katalog memakai thumbnail statis dari render cover dengan data contoh, bukan iframe berat.

## Yang diubah
- Beranda lebih ringkas: headline rotasi Mudah/Cepat/Murah, badge tanpa data tamu fiktif, katalog, promo UNESA singkat, CTA WhatsApp, footer lokasi pengembangan UNESA Ketintang dan tautan Maps.
- Katalog gambar statis tanpa iframe, 4 kolom desktop/2 mobile, filter kategori berdasarkan database, Coming Soon seukuran kartu aktif. Harga dan diskon dari model Template.
- Login/register tanpa informasi teknis berlebihan, title browser tanpa suffix brand. Logo Google asli dari proyek awal dipertahankan; konfigurasi Google dibutuhkan untuk mengaktifkannya.
- OTP email pada registrasi biasa, kode 6 digit, hash dengan secret aplikasi, berlaku 5 menit, cooldown 60 detik dan maksimal 5 percobaan. Akun customer lama yang belum terverifikasi juga perlu verifikasi. Admin tidak perlu OTP ini. SMTP lama tidak diubah.
- Foto profil customer, penggantian/hapus foto; foto sampul/mempelai, galeri, MP3, acara tambahan, publikasi terpisah.
- Portal Customer dengan template pesan, daftar tamu massal, pratinjau, salin, WhatsApp, status terkirim manual, status pembukaan/RSVP, pencarian/filter dan ekspor CSV. Tautan publik hanya aktif jika undangan terbit dan lunas. Website tidak dapat memastikan WhatsApp benar-benar dikirim.
- Alur editor dan portal mengadaptasi konsep FASTERTECH V31; desain/animasi tema NESATECH asli dipulihkan. Bukan port penuh engine Python V31. Tidak ada akun/data pribadi dari FASTERTECH yang ikut disalin.
- Midtrans tetap berfungsi sesuai konfigurasi asal, tombol Bayar Sekarang. Metode pembayaran dan pembayaran manual tidak dirombak.
- Migration tambahan `2026_12_07_010000_tambah_fitur_nesatech` dan `2026_12_07_020000_tambah_jadwal_acara` (tabel acara). Tidak menghapus data lama. SQL snapshot asal hanya referensi versi awal; gunakan migration, bukan impor SQL.
- Admin reset password melalui CLI tanpa menuliskan password di argumen atau riwayat command.

## Update di Windows
Ikuti MULAI_DI_SINI.txt. Skrip mempertahankan database, `.env`, vendor, folder storage. Backup disimpan di `%LOCALAPPDATA%\NESATECH_Backup` dan berisi data pribadi/kredensial: simpan sendiri. Jangan upload backup.
Jika DB bukan `nesatech_db` lokal dengan root tanpa password, gunakan backup dan migration manual setelah mengecek DB. Untuk instalasi baru (bukan upgrade), buat database kosong baru dan isi `.env` dari `.env.example`, `composer install`, `php artisan key:generate`, `php artisan migrate --seed`. Jangan mengganti kunci pada database yang sudah berisi data terenkripsi. Jangan jalankan seeder demo untuk produksi.

## Pengujian
Pratinjau HTML statis yang menggunakan CSS proyek diuji melalui Chromium pada viewport 1440 dan 390 piksel: CTA hijau, empat/dua kolom katalog sama lebar, tidak ada overflow horizontal. Ini bukan pengujian aplikasi Laravel secara utuh. Pemeriksaan statis `php -l` untuk seluruh kode PHP non-Blade dan `node --check` untuk JavaScript utama telah dilakukan. ZIP sumber tidak menyertakan vendor dan Composer tidak tersedia di lingkungan pembuatan, sehingga PHPUnit, compile Blade, migrasi MySQL, tampilan browser, SMTP, login Google, dan Midtrans **belum dijalankan end-to-end**. Skrip Windows akan mencoba compile Blade dan migration di mesin lokal. Tidak ada klaim bahwa website telah siap produksi tanpa pengujian lokal.

Checklist setelah update:
1. `php artisan migrate:status` menampilkan tiga migration Ran. Buka beranda dan katalog pada desktop/mobile.
2. Daftar dengan email yang dapat menerima pesan; cek OTP di inbox/spam. Verifikasi, coba kode salah, ulangi kirim setelah 60 detik. Untuk mailer log, OTP hanya untuk pengujian dan berada dalam log lokal. Gunakan SMTP sungguhan untuk pemakaian nyata.
3. Login admin lama. Jika perlu, reset melalui CLI. Periksa data pesanan/pembayaran tetap ada.
4. Masuk customer terverifikasi, upload/ganti/hapus foto profil. Pada pesanan lunas, isi mempelai dan acara, simpan, tambah acara/foto/MP3, terbitkan. Buka pratinjau dan tekan Buka Undangan agar musik diputar (autoplay bergantung browser).
5. Portal Customer: tambah nama tamu, ubah pesan, simpan, salin, bagikan, tandai terkirim, buka tautan tamu dan cek RSVP. Alamat localhost hanya bisa diakses dari komputer sendiri; untuk tamu nyata, gunakan hosting/domain HTTPS dan APP_URL yang sesuai.
6. Uji pembayaran Midtrans sandbox dan login Google apabila kredensial asli tersedia. Jangan gunakan kredensial produksi untuk demo kelas.
7. Jalankan `php artisan test` dengan konfigurasi pengujian SQLite `:memory:` pada phpunit.xml, bukan database produksi. Test ditambah untuk OTP dan portal. Pastikan ekstensi sqlite/GD yang dibutuhkan test tersedia.

## Catatan keamanan dan batas upload
Gunakan HTTPS untuk deployment, APP_DEBUG=false, secret yang unik, dan kontrol akses. Enkripsi browser/HMAC warisan tidak menggantikan HTTPS. Password disimpan dengan bcrypt. Existing akun Google yang tidak punya password dapat menggunakan reset password email untuk membuat password, bukan melewati validasi sandi lama. Untuk upload MP3 hingga 10 MB, pastikan `upload_max_filesize` >= 12M dan `post_max_size` >= 16M pada php.ini aktif. File profil/media disimpan melalui disk private dengan controller akses, tidak perlu storage:link. Jangan mengunggah file musik tanpa hak penggunaan. Tidak ada kredensial pribadi yang disertakan.

## Revisi 3
- Baseline Revisi 2; pertahankan CTA hijau, katalog, editor, OTP dan tema undangan. Hero diubah sesuai referensi gelombang dengan palet hijau/emas.
- Promo UNESA terlihat untuk semua; klaim hanya akun kampus terverifikasi dan satu kali, tema aktif dapat dipilih.
- Masa aktif satu tahun dari publikasi pertama. Undangan lama yang sudah terbit menggunakan created_at karena waktu pertama terbit tidak tersedia.
- Tautan publik tidak dibatasi jumlah tamu; angka admin menunjukkan tamu terdaftar dan yang membuka tautan personal, bukan total kunjungan.
- Avatar navbar, ulasan aktual dan tanggal rating; avatar review berasal dari foto akun pemilik review terbit untuk pesanan lunas.
- Perbaikan upload: batas PHP melalui JALANKAN_WINDOWS.ps1, penyimpanan privat, validasi file, redirect tab, fallback avatar; penyebab error di PC belum dikonfirmasi.
- QRIS/bank/GoPay menggunakan pilihan kanal Snap; hanya aktif dengan konfigurasi Midtrans dan kanal merchant yang aktif. Manual tetap mengikuti pengaturan.
- Animasi reveal ulang saat elemen keluar layar, khusus publik/customer; admin tidak ikut.
- Uji PHP syntax dan JS syntax, bukan uji runtime Laravel karena vendor tidak disertakan. Pengujian SMTP, upload, payment sandbox, dan mobile masih diperlukan.

## Revisi 4 — request signature
- Seluruh mutasi web ditandatangani melalui JavaScript dan diverifikasi middleware Aman, termasuk upload dan admin.
- Sign adalah HMAC-SHA256 dengan timestamp, metode efektif, URI termasuk query, nonce sekali pakai. Alias X-Nesa-Signature konsisten. Kunci acak per sesi; CSRF tetap wajib.
- Navigasi GET, media, dan callback Google tidak memerlukan header ini. Webhook Midtrans tetap memakai signature provider.
- Signature ini bukan pengganti HTTPS, bukan tanda tangan body penuh, dan tidak mencegah pengguna yang mengendalikan browser menandatangani request miliknya.
- Tidak ada migration baru dan tidak ada perubahan desain/animasi. Setelah update, Ctrl+F5 dan login ulang jika diperlukan.
- Uji lokal: php artisan test (SQLite in-memory sesuai phpunit.xml), serta login, OTP, upload, admin, webhook sandbox. Jangan memakai DB produksi untuk testing.

## Revisi 5 — hero dan timer OTP saja
- Baseline Revisi 4. Hero dengan latar cream/sage, tipografi proporsional, mockup dari gambar pengguna (margin transparan dirapikan), tombol katalog dan UNESA, satu keterangan diskon. Kartu mengambang hero dihilangkan agar lebih natural; animasi mockup, tilt, logo latar, reveal ulang, dan rotasi teks dipertahankan. Bagian lain tidak didesain ulang.
- Tombol Kirim ulang kode dinonaktifkan selama sisa 60 detik sejak otp_dikirim di server, termasuk saat refresh. Countdown memakai waktu lokal relatif. Pemeriksaan cooldown backend, kedaluwarsa 5 menit, signature, dan SMTP tidak diubah.
- Tidak ada migration baru. Gunakan prosedur update yang sama.

## Revisi 9
- Hero kembali ke judul Kabar bahagia, cukup satu tautan; navbar tanpa UNESA Spesial. Klaim tetap ada di hero dan section.
- Animasi masuk bertahap, replay ketika keluar dan masuk viewport; tidak diterapkan ke admin.
- Portal Customer tersedia untuk pesanan lunas meskipun undangan belum diisi; akses pemilik tetap diverifikasi.
- Halaman admin 403 untuk customer memberikan tombol ganti akun tanpa melemahkan role. Tujuan admin yang tertinggal dibersihkan saat login customer.
- Cek skema admin melalui `php artisan nesatech:cek-admin`; migration yang sudah ada tetap dijalankan oleh skrip update. Tidak ada migration baru.
- OTP, signature, SMTP, database dan aset undangan dipertahankan.
- Penyebab error admin lokal belum diketahui karena tidak ada pesan error; jika 500 masih terjadi, periksa log Laravel.

## Revisi 10
- Hero: Manfaatkan diskon (persentase dari database), entrance berurutan lebih tegas.
- Public/customer saja; dua frame sebelum transisi, visual dari kanan-bawah, reset jauh di luar viewport.
- Checkout satu daftar: kanal Snap jika aktif, fallback manual jika belum aktif. Tidak mengubah verifikasi webhook atau aturan lunas.
- Logo lokal: skrip Windows mengunduh SVG dari https://github.com/hafidznoor/idn-finlogos (versi CDN 2.5.0). Jika gagal, teks merek tetap tampil; merek milik pemilik masing-masing. File SVG asli belum bisa diunduh di lingkungan penyusunan ZIP.
- Migration 040000 menambah kolom aktif_sampai bila hilang; backfill hanya undangan terbit yang belum punya tanggal. Startup memeriksa skema.
- Tidak menghapus database, akun, pesanan atau konfigurasi .env. Uji Laravel/MySQL dan Midtrans di mesin lokal.


## Revisi 11
- Navbar bulat putih konsisten di beranda, katalog, akun, dan autentikasi (layout admin tidak diubah).
- Login/register: jarak judul ke Google dan formulir diperlebar; ilustrasi WebP dari pengguna pada sisi kiri desktop.
- Ringkasan akun: nama dan email saja, tanpa badge Google/Terverifikasi/UNESA; verifikasi tetap berjalan.
- Ulasan: maksimal 3 terbaru berdasarkan waktu pembaruan, tetap hanya yang ditampilkan dan dari pesanan lunas.
- Animasi CSS lebih lambat; observer replay yang sudah ada dipertahankan; reduced motion tetap dihormati.
- Kebijakan Privasi NESATECH berbahasa Indonesia dan link di footer/checkout, Midtrans hanya saat pembayaran online tersedia. Draf kebijakan harus disesuaikan oleh pengelola dengan praktik dan ketentuan yang sebenarnya sebelum produksi (termasuk masa simpan/penghapusan, identitas pengelola dan kontak).
- Tidak mengubah OTP, middleware, alur pembayaran, data atau migration. Jalankan UPDATE_WINDOWS.ps1 agar migration sebelumnya diterapkan dan skema admin diperiksa.

## Revisi 12
- Kebijakan Privasi dipindah dari Jelajahi ke bawah form masuk/daftar; tautan privasi pembayaran tetap ada.
- Lupa sandi dan cek email menggunakan ilustrasi WebP lokal dari pengguna. Broker Laravel memeriksa email, menyimpan hash token, membatasi kirim ulang, dan menolak token kedaluwarsa/terpakai. Tautan baru membungkus email+token dengan enkripsi Laravel dan format base64url; tidak meminta email di form reset. APP_URL harus sesuai alamat server, gunakan HTTPS di produksi. Link localhost hanya dapat dibuka di komputer server. Untuk menghindari enumerasi akun, respons pada alamat tidak terdaftar sama dengan permintaan normal. Kesalahan SMTP ditampilkan tanpa mencatat link reset.
- Ulasan tetap maksimal tiga dari database, disandingkan dengan fitur yang sudah tersedia. FAQ memakai accordion yang lebih jelas.
- Analisis rekaman 3,37 detik: judul masuk dari atas, tombol dan mockup masuk dari bawah, fade bertahap; animasi public/customer tetap replay saat masuk viewport, tanpa mengubah animasi admin.
- Tidak ada migration baru atau perubahan database. Tidak ada perubahan .env, OTP, pembayaran, tema SÉLARAS, dan portal customer.
- PHP CLI lint (82 file) dan JavaScript syntax berhasil. Ditambahkan dua feature test reset sandi (belum dijalankan; vendor/Composer tidak tersedia). Pratinjau Chromium tidak dapat dijalankan karena navigasi lokal diblokir lingkungan; perlu uji langsung pada Windows.

## Revisi 14
- Halaman hasil reset dengan gambar di atas, email sesuai sesi, status aktual broker dan endpoint gagal. Tidak menampilkan token reset.
- Permintaan akun tidak terdaftar dibedakan sesuai permintaan; ini memungkinkan enumerasi akun (throttle IP tetap aktif). Untuk produksi disarankan respons generik.
- Ilustrasi ubah sandi dan hasil email memakai aset WebP pengguna.
- Customer dapat membatalkan pesanan pending miliknya tanpa pembayaran menunggu/diterima; riwayat tetap ada. Reservasi Midtrans dikunci terhadap pembatalan.
- Hapus keterangan domain/batas klaim pada admin, tanpa mengubah aturan klaim.
- Tidak ada migration baru. Feature test ditambahkan; perlu dijalankan di lingkungan dengan vendor.
