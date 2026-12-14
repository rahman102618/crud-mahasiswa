<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $pembayaran = Pembayaran::with('pesanan.pengguna', 'pesanan.template', 'verifikator')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest('tanggal_bayar')->paginate(15)->withQueryString();

        return view('admin.pembayaran', compact('pembayaran', 'status'));
    }

    public function verifikasi(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate(['status' => ['required', 'in:diterima,ditolak']]);
        DB::transaction(function () use ($request, $pembayaran, $data) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pembayaran->id_pesanan);
            $pembayaran = $pesanan->pembayaran()->lockForUpdate()->findOrFail($pembayaran->getKey());
            abort_unless($pesanan->status === 'pending' && $pembayaran->status === 'menunggu' && $pembayaran->bukti, 409);
            $pembayaran->update($data + ['diverifikasi_oleh' => $request->user()->getKey(), 'diverifikasi_pada' => now()]);
            if ($data['status'] === 'diterima') {
                $pesanan->update(['status' => 'lunas']);
            }
        });

        return back()->with('pesan_sukses', $data['status'] === 'diterima' ? 'Pembayaran disetujui.' : 'Pembayaran ditolak.');
    }
}
