<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KlaimGratis;
use App\Models\LogLogin;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Rsvp;
use App\Models\Tamu;
use App\Models\Undangan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = Carbon::today();
        $awal = $hariIni->copy()->subDays(29);

        // Pendapatan harian 30 hari (pembayaran diterima)
        $harian = Pembayaran::where('status', 'diterima')
            ->where(DB::raw('COALESCE(diverifikasi_pada, tanggal_bayar)'), '>=', $awal)
            ->selectRaw('DATE(COALESCE(diverifikasi_pada, tanggal_bayar)) AS tgl, SUM(jumlah) AS total, COUNT(*) AS jml')
            ->groupByRaw('DATE(COALESCE(diverifikasi_pada, tanggal_bayar))')
            ->get()->keyBy('tgl');
        $grafik = collect(range(0, 29))->map(function ($i) use ($awal, $harian) {
            $tgl = $awal->copy()->addDays($i);

            return ['tgl' => $tgl, 'total' => (int) ($harian[$tgl->toDateString()]->total ?? 0)];
        });

        $pesananPerHari = Pesanan::where('created_at', '>=', $hariIni->copy()->subDays(13))
            ->selectRaw('DATE(created_at) AS tgl, COUNT(*) AS jml')->groupByRaw('DATE(created_at)')->pluck('jml', 'tgl');
        $sparkPesanan = collect(range(13, 0))->map(fn ($i) => (int) ($pesananPerHari[$hariIni->copy()->subDays($i)->toDateString()] ?? 0));

        $kpi = [
            'pendapatan' => (int) Pembayaran::where('status', 'diterima')->sum('jumlah'),
            'pendapatan30' => $grafik->sum('total'),
            'pesanan' => Pesanan::count(),
            'pending' => Pesanan::where('status', 'pending')->count(),
            'pelanggan' => Pengguna::where('role', 'customer')->count(),
            'pelangganBaru' => Pengguna::where('role', 'customer')->where('created_at', '>=', $hariIni->copy()->subDays(6))->count(),
            'terbit' => Undangan::where('terbit', true)->where(fn($q)=>$q->whereNull('aktif_sampai')->orWhere('aktif_sampai','>',now()))->count(),
            'klaim' => KlaimGratis::count(),
            'tamu' => Tamu::count(),
            'hadir' => (int) Rsvp::where('status_kehadiran', 'hadir')->sum('jumlah_orang'),
            'gagalLogin' => LogLogin::where('berhasil', false)->where('created_at', '>=', now()->subDay())->count(),
        ];

        $status = Pesanan::select('status', DB::raw('COUNT(*) AS jml'))->groupBy('status')->pluck('jml', 'status');
        $rsvp = Rsvp::select('status_kehadiran', DB::raw('COUNT(*) AS jml'))->groupBy('status_kehadiran')->pluck('jml', 'status_kehadiran');
        $antrian = Pembayaran::with('pesanan.pengguna', 'pesanan.template')->where('status', 'menunggu')->whereNotNull('bukti')
            ->orderBy('tanggal_bayar')->take(5)->get();
        $terbaru = Pesanan::with(['pengguna', 'template'])->latest()->take(7)->get();
        $log = LogLogin::latest('created_at')->take(6)->get();

        return view('admin.dashboard', compact('grafik', 'sparkPesanan', 'kpi', 'status', 'rsvp', 'antrian', 'terbaru', 'log'));
    }
}
