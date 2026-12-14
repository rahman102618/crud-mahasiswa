<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PembayaranController extends Controller
{
    public function store(Request $request, Pesanan $pesanan)
    {
        PesananController::milik($request, $pesanan);
        $metode = array_keys(array_filter([
            'qris' => config('nesatech.qris'),
            'transfer_bank' => Pengaturan::nilai('transfer'),
        ]));
        $data = $request->validate([
            'metode' => ['required', Rule::in($metode)],
            'bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $path = $request->file('bukti')->store('bukti-pembayaran', 'local') ?: throw new RuntimeException('Bukti gagal disimpan.');
        try {
            DB::transaction(function () use ($pesanan, $data, $path) {
                $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
                if ($pesanan->status !== 'pending' || $pesanan->pembayaran()->whereIn('status', ['menunggu', 'diterima'])->exists()) {
                    throw ValidationException::withMessages(['bukti' => 'Pesanan sudah dibayar atau sedang diperiksa.']);
                }
                $pesanan->pembayaran()->create([
                    'metode' => $data['metode'],
                    'jumlah' => $pesanan->total_harga,
                    'tanggal_bayar' => now(),
                    'status' => 'menunggu',
                    'bukti' => $path,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('pesan_sukses', 'Bukti terkirim. Admin akan memeriksa.');
    }

    public function bukti(Request $request, Pembayaran $pembayaran)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->getKey() == $pembayaran->pesanan->id_pengguna, 404);
        abort_unless($pembayaran->bukti && Storage::disk('local')->exists($pembayaran->bukti), 404);

        return Storage::disk('local')->response($pembayaran->bukti, null, ['Cache-Control' => 'private, no-store']);
    }

    public function midtransToken(Request $request, Pesanan $pesanan, MidtransService $midtrans)
    {
        PesananController::milik($request, $pesanan);
        abort_unless($pesanan->status === 'pending', 409);
        if ($pesanan->pembayaran()->where('status', 'menunggu')->where('metode', '!=', 'midtrans')->exists()) {
            return response()->json(['message' => 'Pesanan sedang diperiksa.'], 409);
        }
        if (!$midtrans->configured()) {
            return response()->json(['message' => 'Midtrans belum aktif.'], 503);
        }
        $hasil = $midtrans->buatTokenUntukPesanan($pesanan);
        if (!$hasil) {
            return response()->json(['message' => 'Gagal membuat token pembayaran.'], 503);
        }
        [$bayar, $token] = $hasil;

        return response()->json([
            'token' => $token,
            'client_key' => config('midtrans.client_key'),
            'snap_url' => config('midtrans.snap_url'),
            'order_id' => $bayar->midtrans_order_id,
        ]);
    }

    /** Cek status ke Midtrans setelah Snap selesai; arahkan ke editor bila lunas. */
    public function midtransCek(Request $request, Pesanan $pesanan, MidtransService $midtrans)
    {
        PesananController::milik($request, $pesanan);
        $status = $midtrans->sinkronStatus($pesanan);

        return response()->json([
            'status' => $status,
            'redirect' => $status === 'lunas'
                ? route('editor', $pesanan)
                : route('pesanan.show', $pesanan),
        ]);
    }

    public function notifikasi(Request $request, MidtransService $midtrans)
    {
        $data = $request->json()->all();
        if (!is_array($data) || $data === []) {
            return response()->json(['message' => 'Body kosong.'], 400);
        }
        $ok = $midtrans->handleNotification($data);

        return response()->json(['received' => $ok], $ok ? 200 : 400);
    }
}
