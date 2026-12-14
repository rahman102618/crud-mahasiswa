<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Template;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    public function show(Request $request, Pesanan $pesanan, MidtransService $midtrans)
    {
        $this->milik($request, $pesanan);
        // Webhook bisa telat/tidak sampai: cek ulang ke Midtrans.
        if ($pesanan->status === 'pending') {
            $midtrans->sinkronStatus($pesanan);
            $pesanan->refresh();
        }
        // Sudah lunas: langsung ke menu mengisi undangan, bukan form bayar.
        if ($pesanan->status === 'lunas' && !$request->boolean('detail')) {
            return to_route('editor', $pesanan)
                ->with('pesan_sukses', 'Pembayaran diterima. Silakan isi undanganmu.');
        }
        $pesanan->load(['template', 'pembayaran', 'review', 'undangan']);

        return view('akun.pesanan', compact('pesanan'));
    }

    public function buat(Request $request, Template $template)
    {
        abort_unless($template->status === 'aktif', 404);

        $ada = $request->user()->pesanan()->where('id_template', $template->getKey())->where('status', 'pending')->first();
        if ($ada) {
            return to_route('pesanan.show', $ada)->with('pesan_sukses', 'Pesanan ini masih menunggu pembayaran.');
        }

        $pesanan = Pesanan::create([
            'kode_pesanan' => Pesanan::kodeBaru(),
            'id_pengguna' => $request->user()->getKey(),
            'id_template' => $template->getKey(),
            'harga_normal' => $template->harga,
            'diskon_persen' => $template->diskon_persen,
            'total_harga' => $template->hargaAkhir(),
            'status' => 'pending',
        ]);

        return to_route('pesanan.show', $pesanan)->with('pesan_sukses', "Pesanan {$pesanan->kode_pesanan} dibuat.");
    }

    public function batal(Request $request, Pesanan $pesanan)
    {
        $this->milik($request, $pesanan);
        $berhasil = DB::transaction(function () use ($request, $pesanan) {
            $terkunci = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
            $this->milik($request, $terkunci);
            if (!$terkunci->bisaDibatalkan()) return false;
            $terkunci->update(['status' => 'dibatalkan']);
            return true;
        });
        if (!$berhasil) return back()->with('pesan_error', 'Pesanan tidak dapat dibatalkan.');
        return to_route('akun.index')->with('pesan_sukses', 'Pesanan dibatalkan.');
    }

    public static function milik(Request $request, Pesanan $pesanan): void
    {
        abort_unless($request->user()->getKey() == $pesanan->id_pengguna, 404);
    }
}
