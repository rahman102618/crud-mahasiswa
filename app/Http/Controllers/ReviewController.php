<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Pesanan $pesanan)
    {
        PesananController::milik($request, $pesanan);
        abort_unless($pesanan->status === 'lunas', 403, 'Ulasan hanya untuk pesanan yang sudah lunas.');
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['required', 'string', 'max:350'],
        ], [
            'rating.required' => 'Pilih rating bintang dulu.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'komentar.required' => 'Tulis komentarmu dulu.',
            'komentar.max' => 'Komentar maksimal 350 karakter.',
        ]);
        $data['komentar'] = trim($data['komentar']);
        $sudahAda = $pesanan->review()->exists();
        $pesanan->review()->updateOrCreate(['id_pesanan' => $pesanan->getKey()], $data);

        return back()->with('pesan_sukses', $sudahAda
            ? 'Ulasan diperbarui. Terima kasih!'
            : 'Terima kasih! Ulasanmu tampil di beranda NESATECH.');
    }

    public function destroy(Request $request, Pesanan $pesanan)
    {
        PesananController::milik($request, $pesanan);
        $pesanan->review()->delete();

        return back()->with('pesan_sukses', 'Ulasan dihapus.');
    }
}
