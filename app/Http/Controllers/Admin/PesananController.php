<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->only(['status', 'sumber', 'cari']);
        $pesanan = Pesanan::with(['pengguna', 'template'])
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['sumber'] ?? null, fn ($q, $v) => $q->where('sumber', $v))
            ->when($f['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('kode_pesanan', 'like', "%{$v}%")
                ->orWhereHas('pengguna', fn ($p) => $p->where('nama', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%"))))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.pesanan.index', compact('pesanan', 'f'));
    }

    public function show(Pesanan $pesanan)
    {
        $pesanan->load(['pengguna', 'template.kategori', 'pembayaran.verifikator', 'undangan.tamu.rsvp', 'undangan.ucapan', 'klaim', 'review']);

        return view('admin.pesanan.show', compact('pesanan'));
    }

    public function batal(Pesanan $pesanan)
    {
        DB::transaction(function () use ($pesanan) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
            abort_unless($pesanan->status === 'pending' && !$pesanan->pembayaran()->whereIn('status', ['menunggu', 'diterima'])->exists(), 409);
            $pesanan->update(['status' => 'dibatalkan']);
        });

        return back()->with('pesan_sukses', 'Pesanan dibatalkan.');
    }
}
