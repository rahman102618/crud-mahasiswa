<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\AsistenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\GaleriController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\KlaimController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SandiController;
use App\Http\Controllers\UndanganController;
use Illuminate\Support\Facades\Route;

/*
| Middleware web Aman = signature semua mutasi web, kecuali webhook Midtrans.
| Daftar lengkap endpoint: README.md bagian "Endpoint".
*/

// ── Publik ───────────────────────────────────────────────────────────────
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::view('/kebijakan-privasi', 'publik.privasi')->name('privasi');
Route::get('/ulasan/{review}/foto', [BerandaController::class, 'avatar'])->name('review.avatar');
Route::get('/tema', [BerandaController::class, 'katalog'])->name('tema.index');
Route::get('/tema/{template}', [UndanganController::class, 'contoh'])->name('tema.contoh');

Route::get('/undangan/{undangan}', [UndanganController::class, 'tampil'])->name('undangan.tampil');
Route::get('/undangan/{undangan}/media/{jenis}', [MediaController::class, 'show'])->whereIn('jenis', ['musik','foto_sampul','foto_pria','foto_wanita'])->name('undangan.media');
Route::get('/undangan/{undangan}/foto/{foto}', [GaleriController::class, 'show'])->name('undangan.foto');
Route::post('/undangan/{undangan}/rsvp/{kode}', [UndanganController::class, 'rsvp'])->middleware(['throttle:12,1,rsvp'])->name('undangan.rsvp');
Route::post('/undangan/{undangan}/amplop/{kode}', [UndanganController::class, 'amplop'])->middleware(['throttle:6,1,amplop'])->name('undangan.amplop');

Route::post('/asisten', [AsistenController::class, 'tanya'])->middleware(['throttle:10,1,asisten'])->name('asisten');
Route::post('/midtrans/notifikasi', [PembayaranController::class, 'notifikasi'])->name('midtrans.notifikasi');

// ── Tamu (belum login) ───────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->middleware(['throttle:6,1,masuk'])->name('masuk');
    Route::get('/daftar', [AuthController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftar'])->middleware(['throttle:5,1,daftar'])->name('daftar.proses');
    Route::get('/lupa-sandi', [SandiController::class, 'formLupa'])->name('sandi.lupa');
    Route::post('/lupa-sandi', [SandiController::class, 'kirim'])->middleware(['throttle:4,1,lupa-sandi'])->name('sandi.kirim');
    Route::get('/lupa-sandi/terkirim', [SandiController::class, 'terkirim'])->name('sandi.terkirim');
    Route::get('/lupa-sandi/gagal', [SandiController::class, 'gagal'])->name('sandi.gagal');
    Route::get('/reset-sandi/{token}', [SandiController::class, 'formReset'])->name('password.reset');
    Route::post('/reset-sandi', [SandiController::class, 'reset'])->middleware(['throttle:6,1,reset-sandi'])->name('sandi.reset');
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:10,1,google')->name('google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:10,1,google-callback')->name('google.callback');
    Route::get('/auth/google/lengkapi', [GoogleController::class, 'lengkapi'])->name('google.lengkapi');
    Route::post('/auth/google/lengkapi', [GoogleController::class, 'lengkapiSimpan'])->middleware('throttle:10,1,google-lengkapi')->name('google.lengkapi.simpan');
});

// ── Sudah login ──────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');
    Route::get('/email/verifikasi/{id}/{hash}', [AkunController::class, 'verifikasi'])->middleware(['signed', 'throttle:6,1,verifikasi-link'])->name('verification.verify');
    Route::get('/pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'bukti'])->name('pembayaran.bukti');

    Route::get('/verifikasi-email', [OtpController::class, 'form'])->name('otp.form');
    Route::post('/verifikasi-email', [OtpController::class, 'verifikasi'])->middleware('throttle:10,1,otp')->name('otp.verifikasi');
    Route::post('/verifikasi-email/kirim', [OtpController::class, 'kirim'])->middleware('throttle:5,10,otp-kirim')->name('otp.kirim');

    // ── Pelanggan ────────────────────────────────────────────────────────
    Route::middleware('customer')->group(function () {
        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::get('/akun/pengaturan', [AkunController::class, 'pengaturan'])->name('akun.pengaturan');
        Route::get('/akun/foto-profil', [AkunController::class, 'avatar'])->name('akun.avatar');
        Route::post('/akun/foto-profil', [AkunController::class, 'avatarSimpan'])->middleware('throttle:6,1,avatar')->name('akun.avatar.simpan');
        Route::delete('/akun/foto-profil', [AkunController::class, 'avatarHapus'])->name('akun.avatar.hapus');
        Route::put('/akun/profil', [AkunController::class, 'profil'])->name('akun.profil');
        Route::put('/akun/sandi', [AkunController::class, 'sandi'])->middleware(['throttle:6,1,akun-sandi'])->name('akun.sandi');
        Route::post('/akun/verifikasi-email', [AkunController::class, 'kirimVerifikasi'])->middleware('throttle:3,1,akun-verifikasi')->name('akun.verifikasi');

        Route::post('/pesan/{template}', [PesananController::class, 'buat'])->middleware(['throttle:10,1,pesan'])->name('pesanan.buat');
        Route::post('/klaim-gratis', [KlaimController::class, 'klaim'])->middleware(['throttle:5,1,klaim'])->name('klaim');

        Route::prefix('/akun/pesanan/{pesanan}')->group(function () {
            Route::get('/', [PesananController::class, 'show'])->name('pesanan.show');
            Route::post('/batal', [PesananController::class, 'batal'])->middleware('throttle:6,1,pesanan-batal')->name('pesanan.batal');
            Route::post('/bukti', [PembayaranController::class, 'store'])->middleware('throttle:6,1,bukti')->name('pembayaran.store');
            Route::post('/midtrans', [PembayaranController::class, 'midtransToken'])->middleware('throttle:6,1,midtrans-token')->name('pembayaran.midtrans');
            Route::post('/midtrans/cek', [PembayaranController::class, 'midtransCek'])->middleware('throttle:30,1,midtrans-cek')->name('pembayaran.midtrans.cek');
            Route::post('/review', [ReviewController::class, 'store'])->middleware('throttle:6,1,review')->name('review.store');
            Route::delete('/review', [ReviewController::class, 'destroy'])->middleware('throttle:6,1,review-hapus')->name('review.hapus');
        });

        Route::prefix('/akun/undangan/{pesanan}')->name('editor')->group(function () {
            Route::get('/', [EditorController::class, 'edit']);
            Route::put('/', [EditorController::class, 'simpan'])->name('.simpan');
            Route::post('/acara', [EditorController::class, 'acaraTambah'])->middleware('throttle:10,1,acara')->name('.acara');
            Route::delete('/acara/{acara}', [EditorController::class, 'acaraHapus'])->name('.acara.hapus');
            Route::put('/publikasi', [EditorController::class, 'publikasi'])->name('.publikasi');
            Route::get('/portal', [PortalController::class, 'index'])->name('.portal');
            Route::post('/portal/tamu', [PortalController::class, 'tambah'])->middleware('throttle:12,1,portal-tamu')->name('.portal.tambah');
            Route::put('/portal/pesan', [PortalController::class, 'pesan'])->name('.portal.pesan');
            Route::put('/portal/tamu/{tamu}', [PortalController::class, 'status'])->name('.portal.status');
            Route::get('/portal/export', [PortalController::class, 'export'])->name('.portal.export');
            Route::post('/media/{jenis}', [MediaController::class, 'store'])->whereIn('jenis', ['musik','foto_sampul','foto_pria','foto_wanita'])->middleware('throttle:10,1,media')->name('.media');
            Route::delete('/media/{jenis}', [MediaController::class, 'destroy'])->whereIn('jenis', ['musik','foto_sampul','foto_pria','foto_wanita'])->name('.media.hapus');
            Route::get('/pratinjau', [EditorController::class, 'pratinjau'])->name('.pratinjau');
            Route::post('/foto', [GaleriController::class, 'store'])->middleware('throttle:12,1,galeri')->name('.foto');
            Route::delete('/foto/{foto}', [GaleriController::class, 'destroy'])->name('.foto.hapus');
            Route::post('/tamu', [EditorController::class, 'tamuTambah'])->middleware('throttle:30,1,tamu')->name('.tamu');
            Route::delete('/tamu/{tamu}', [EditorController::class, 'tamuHapus'])->name('.tamu.hapus');
            Route::post('/rekening', [EditorController::class, 'rekeningTambah'])->name('.rekening');
            Route::delete('/rekening/{rekening}', [EditorController::class, 'rekeningHapus'])->name('.rekening.hapus');
        });
    });
});

require __DIR__ . '/admin.php';
