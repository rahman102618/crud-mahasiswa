# Struktur NESATECH

```
app/
  Casts/Aes.php                 kolom terenkripsi AES-256-GCM
  Support/Kripto.php            AES, kunci sesi, signature HMAC
  Support/Ikon.php              ikon SVG (@ikon('wa'))
  Http/Middleware/Aman.php      signature + honeypot + dekripsi sandi
  Http/Controllers/             publik, akun pelanggan, editor, klaim, asisten
  Http/Controllers/Admin/       dashboard & manajemen
  Models/                       satu model per tabel
database/migrations/            skema 16 tabel
database/seeders/               DatabaseSeeder (data awal), DemoSeeder (contoh)
resources/views/
  layouts/                      situs, auth, akun, admin
  publik/ auth/ akun/ admin/    halaman
  tema/selaras/index.blade.php  desain undangan
public/
  css/situs.css  css/admin.css  js/nesa.js
  desain/selaras/               gaya.css, undangan.js, bunga*.webp
  img/                          logo, hero, UNESA, FREE
```

## Mengaktifkan tema "Segera hadir"

1. Salin `resources/views/tema/selaras/` dan `public/desain/selaras/` menjadi folder baru, misal `langit/`.
2. Ganti `desain/selaras` di Blade baru menjadi `desain/langit`, ubah warna di `gaya.css`.
3. Tambah `'langit' => 'Langit'` pada `tema` di `config/nesatech.php`.
4. Admin → Tema → ubah Langit: folder desain `langit`, status **Aktif**.


Revisi: `OtpController`, `PortalController`, `MediaController`, model `Acara`, migration tambahan fitur + acara, view `auth/otp` dan `akun/portal`.
