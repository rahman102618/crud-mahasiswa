<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

// ── Admin: /admin/* (login + role admin) ─────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pesanan', [Admin\PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{pesanan}', [Admin\PesananController::class, 'show'])->name('pesanan.show');
    Route::patch('/pesanan/{pesanan}/batal', [Admin\PesananController::class, 'batal'])->name('pesanan.batal');

    Route::get('/pembayaran', [Admin\PembayaranController::class, 'index'])->name('pembayaran.index');
    Route::patch('/pembayaran/{pembayaran}', [Admin\PembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');

    Route::resource('tema', Admin\TemaController::class)->except('show')->parameters(['tema' => 'tema']);

    Route::get('/undangan', [Admin\UndanganController::class, 'index'])->name('undangan.index');
    Route::get('/review', [Admin\ReviewController::class, 'index'])->name('review.index');
    Route::patch('/review/{review}', [Admin\ReviewController::class, 'moderasi'])->name('review.moderasi');

    Route::get('/pengguna', [Admin\PenggunaController::class, 'index'])->name('pengguna.index');
    Route::get('/pengguna/{pengguna}/edit', [Admin\PenggunaController::class, 'edit'])->name('pengguna.edit');
    Route::put('/pengguna/{pengguna}', [Admin\PenggunaController::class, 'update'])->name('pengguna.update');
    Route::delete('/pengguna/{pengguna}', [Admin\PenggunaController::class, 'destroy'])->name('pengguna.destroy');

    Route::get('/klaim', [Admin\KlaimController::class, 'index'])->name('klaim.index');
    Route::get('/keamanan', [Admin\KeamananController::class, 'index'])->name('keamanan.index');
    Route::get('/laporan', [Admin\LaporanController::class, 'index'])->name('laporan');

    Route::get('/pengaturan', [Admin\PengaturanController::class, 'index'])->name('pengaturan');
    Route::put('/pengaturan/situs', [Admin\PengaturanController::class, 'situs'])->name('pengaturan.situs');
    Route::put('/pengaturan/profil', [Admin\PengaturanController::class, 'profil'])->name('pengaturan.profil');
    Route::put('/pengaturan/sandi', [Admin\PengaturanController::class, 'sandi'])->middleware(['throttle:6,1,admin-sandi'])->name('pengaturan.sandi');
});
