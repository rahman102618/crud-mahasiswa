<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema database undangan_digital (NESATECH).
 * 16 tabel aplikasi + password_reset_tokens.
 * Kolom bertanda [AES] disimpan terenkripsi AES-256-GCM (lihat App\Support\Kripto).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Akun pelanggan & admin
        Schema::create('pengguna', function (Blueprint $t) {
            $t->increments('id_pengguna');
            $t->string('nama', 100);
            $t->string('email', 100)->unique('uq_pengguna_email');
            $t->string('password', 255);                 // bcrypt
            $t->text('no_hp')->nullable();               // [AES]
            $t->enum('role', ['admin', 'customer'])->default('customer');
            $t->string('google_id', 64)->nullable()->unique('uq_pengguna_google');
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('login_terakhir')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->index('role', 'idx_pengguna_role');
        });

        // 2. Kategori tema
        Schema::create('kategori', function (Blueprint $t) {
            $t->increments('id_kategori');
            $t->string('nama_kategori', 50)->unique('uq_kategori_nama');
            $t->string('deskripsi', 255)->nullable();
        });

        // 3. Tema undangan (aktif / segera hadir / draft)
        Schema::create('template', function (Blueprint $t) {
            $t->increments('id_template');
            $t->unsignedInteger('id_kategori');
            $t->string('nama_template', 100);
            $t->string('slug', 100)->unique('uq_template_slug');
            $t->string('tema', 30)->default('selaras');  // folder desain
            $t->enum('gaya', ['modern', 'elegan', 'romantis'])->default('modern');
            $t->enum('warna', ['sage', 'navy', 'blush', 'beige'])->default('sage');
            $t->unsignedInteger('harga');                // harga normal
            $t->unsignedTinyInteger('diskon_persen')->default(37);
            $t->string('foto_url', 255)->nullable();
            $t->text('deskripsi')->nullable();
            $t->enum('status', ['aktif', 'segera', 'draft'])->default('draft');
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->timestamps();
            $t->index(['status', 'urutan'], 'idx_template_status');
            $t->foreign('id_kategori', 'fk_template_kategori')->references('id_kategori')->on('kategori')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        // 4. Pesanan (harga dikunci saat pesan)
        Schema::create('pesanan', function (Blueprint $t) {
            $t->increments('id_pesanan');
            $t->string('kode_pesanan', 24)->unique('uq_pesanan_kode');
            $t->unsignedInteger('id_pengguna');
            $t->unsignedInteger('id_template');
            $t->unsignedInteger('harga_normal');
            $t->unsignedTinyInteger('diskon_persen')->default(0);
            $t->unsignedInteger('total_harga');
            $t->enum('sumber', ['reguler', 'klaim_unesa'])->default('reguler');
            $t->enum('status', ['pending', 'lunas', 'dibatalkan'])->default('pending');
            $t->string('catatan', 255)->nullable();
            $t->timestamps();
            $t->index('status', 'idx_pesanan_status');
            $t->foreign('id_pengguna', 'fk_pesanan_pengguna')->references('id_pengguna')->on('pengguna')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_template', 'fk_pesanan_template')->references('id_template')->on('template')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        // 5. Pembayaran (bukti manual atau Midtrans)
        Schema::create('pembayaran', function (Blueprint $t) {
            $t->increments('id_pembayaran');
            $t->unsignedInteger('id_pesanan');
            $t->string('metode', 20);                    // transfer_bank | qris | midtrans
            $t->unsignedInteger('jumlah');
            $t->dateTime('tanggal_bayar');
            $t->enum('status', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
            $t->string('bukti', 255)->nullable();
            $t->unsignedInteger('diverifikasi_oleh')->nullable();
            $t->timestamp('diverifikasi_pada')->nullable();
            $t->string('midtrans_order_id', 100)->nullable()->unique('uq_pembayaran_midtrans');
            $t->string('midtrans_transaction_id', 100)->nullable();
            $t->string('midtrans_status', 30)->nullable();
            $t->index(['id_pesanan', 'status'], 'idx_pembayaran_pesanan');
            $t->foreign('id_pesanan', 'fk_pembayaran_pesanan')->references('id_pesanan')->on('pesanan')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('diverifikasi_oleh', 'fk_pembayaran_admin')->references('id_pengguna')->on('pengguna')
                ->cascadeOnUpdate()->nullOnDelete();
        });

        // 6. Undangan (1 pesanan = 1 undangan)
        Schema::create('undangan', function (Blueprint $t) {
            $t->increments('id_undangan');
            $t->unsignedInteger('id_pesanan')->unique('uq_undangan_pesanan');
            $t->string('slug', 100)->unique('uq_undangan_slug');
            $t->string('judul_acara', 150);
            $t->string('nama_pria', 100);
            $t->string('nama_wanita', 100);
            $t->string('ortu_pria', 150)->nullable();
            $t->string('ortu_wanita', 150)->nullable();
            $t->string('kutipan', 255)->nullable();
            $t->date('tanggal_acara');
            $t->time('jam_mulai');
            $t->time('jam_selesai')->nullable();
            $t->string('nama_tempat', 150);
            $t->string('alamat_tempat', 255);
            $t->string('link_maps', 255)->nullable();
            $t->boolean('terbit')->default(false);
            $t->timestamps();
            $t->foreign('id_pesanan', 'fk_undangan_pesanan')->references('id_pesanan')->on('pesanan')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        // 7. Tamu (tautan pribadi per tamu)
        Schema::create('tamu', function (Blueprint $t) {
            $t->increments('id_tamu');
            $t->unsignedInteger('id_undangan');
            $t->string('nama_tamu', 100);
            $t->text('no_hp')->nullable();               // [AES]
            $t->string('kode_akses', 64)->unique('uq_tamu_kode');
            $t->timestamp('dibuka_pada')->nullable();
            $t->index('id_undangan', 'idx_tamu_undangan');
            $t->foreign('id_undangan', 'fk_tamu_undangan')->references('id_undangan')->on('undangan')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        // 8. RSVP (1 tamu = 1 konfirmasi)
        Schema::create('rsvp', function (Blueprint $t) {
            $t->increments('id_rsvp');
            $t->unsignedInteger('id_tamu')->unique('uq_rsvp_tamu');
            $t->enum('status_kehadiran', ['hadir', 'tidak_hadir', 'ragu']);
            $t->unsignedTinyInteger('jumlah_orang')->default(1);
            $t->dateTime('tanggal_konfirmasi');
            $t->foreign('id_tamu', 'fk_rsvp_tamu')->references('id_tamu')->on('tamu')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        // 9. Ucapan & doa
        Schema::create('ucapan', function (Blueprint $t) {
            $t->increments('id_ucapan');
            $t->unsignedInteger('id_undangan');
            $t->unsignedInteger('id_tamu')->nullable();
            $t->string('nama_pengirim', 100);
            $t->text('isi_ucapan');
            $t->dateTime('tanggal_kirim');
            $t->index('id_undangan', 'idx_ucapan_undangan');
            $t->foreign('id_undangan', 'fk_ucapan_undangan')->references('id_undangan')->on('undangan')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_tamu', 'fk_ucapan_tamu')->references('id_tamu')->on('tamu')
                ->cascadeOnUpdate()->nullOnDelete();
        });

        // 10. Rekening amplop digital milik mempelai
        Schema::create('rekening', function (Blueprint $t) {
            $t->increments('id_rekening');
            $t->unsignedInteger('id_undangan');
            $t->string('nama_bank', 50);
            $t->text('nomor_rekening');                  // [AES]
            $t->string('atas_nama', 100);
            $t->index('id_undangan', 'idx_rekening_undangan');
            $t->foreign('id_undangan', 'fk_rekening_undangan')->references('id_undangan')->on('undangan')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        // 11. Konfirmasi amplop digital dari tamu
        Schema::create('amplop_digital', function (Blueprint $t) {
            $t->increments('id_amplop');
            $t->unsignedInteger('id_rekening');
            $t->unsignedInteger('id_tamu')->nullable();
            $t->string('nama_pengirim', 100);
            $t->unsignedInteger('nominal');
            $t->string('pesan', 255)->nullable();
            $t->dateTime('tanggal_kirim');
            $t->index('id_rekening', 'idx_amplop_rekening');
            $t->foreign('id_rekening', 'fk_amplop_rekening')->references('id_rekening')->on('rekening')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_tamu', 'fk_amplop_tamu')->references('id_tamu')->on('tamu')
                ->cascadeOnUpdate()->nullOnDelete();
        });

        // 12. Galeri foto
        Schema::create('galeri', function (Blueprint $t) {
            $t->increments('id_galeri');
            $t->unsignedInteger('id_undangan');
            $t->string('url_foto', 255);
            $t->string('keterangan', 150)->nullable();
            $t->unsignedTinyInteger('urutan')->default(1);
            $t->index(['id_undangan', 'urutan'], 'idx_galeri_undangan');
            $t->foreign('id_undangan', 'fk_galeri_undangan')->references('id_undangan')->on('undangan')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        // 13. Review pelanggan
        Schema::create('review', function (Blueprint $t) {
            $t->increments('id_review');
            $t->unsignedInteger('id_pesanan')->unique('uq_review_pesanan');
            $t->unsignedTinyInteger('rating');
            $t->string('komentar', 350);
            $t->boolean('tampil')->default(true);
            $t->timestamps();
            $t->foreign('id_pesanan', 'fk_review_pesanan')->references('id_pesanan')->on('pesanan')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        // 14. Klaim undangan gratis mahasiswa UNESA (1 akun = 1 klaim)
        Schema::create('klaim_gratis', function (Blueprint $t) {
            $t->increments('id_klaim');
            $t->unsignedInteger('id_pengguna')->unique('uq_klaim_pengguna');
            $t->unsignedInteger('id_pesanan')->unique('uq_klaim_pesanan');
            $t->string('email', 100);
            $t->enum('metode_verifikasi', ['google', 'email']);
            $t->dateTime('diklaim_pada');
            $t->foreign('id_pengguna', 'fk_klaim_pengguna')->references('id_pengguna')->on('pengguna')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_pesanan', 'fk_klaim_pesanan')->references('id_pesanan')->on('pesanan')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        // 15. Pengaturan situs (key-value, diubah dari admin)
        Schema::create('pengaturan', function (Blueprint $t) {
            $t->string('kunci', 50)->primary();
            $t->text('nilai')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        // 16. Jejak login (keamanan)
        Schema::create('log_login', function (Blueprint $t) {
            $t->increments('id_log');
            $t->unsignedInteger('id_pengguna')->nullable();
            $t->string('email', 100);
            $t->boolean('berhasil');
            $t->enum('metode', ['sandi', 'google']);
            $t->string('ip', 45);
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index('created_at', 'idx_log_waktu');
            $t->foreign('id_pengguna', 'fk_log_pengguna')->references('id_pengguna')->on('pengguna')
                ->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['password_reset_tokens', 'log_login', 'pengaturan', 'klaim_gratis', 'review', 'galeri', 'amplop_digital',
            'rekening', 'ucapan', 'rsvp', 'tamu', 'undangan', 'pembayaran', 'pesanan', 'template', 'kategori', 'pengguna'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
