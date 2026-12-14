<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index()
    {
        $bulan = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', COALESCE(diverifikasi_pada, tanggal_bayar))"
            : "DATE_FORMAT(COALESCE(diverifikasi_pada, tanggal_bayar), '%Y-%m')";
        $perBulan = Pembayaran::where('status', 'diterima')
            ->selectRaw("$bulan AS bulan, SUM(jumlah) AS total, COUNT(*) AS jml")
            ->groupByRaw($bulan)->orderBy('bulan', 'desc')->take(12)->get();

        $perTema = DB::table('template')
            ->leftJoin('pesanan', 'pesanan.id_template', '=', 'template.id_template')
            ->select('template.nama_template', 'template.status',
                DB::raw('COUNT(pesanan.id_pesanan) AS jml'),
                DB::raw("SUM(CASE WHEN pesanan.status = 'lunas' THEN 1 ELSE 0 END) AS lunas"),
                DB::raw("SUM(CASE WHEN pesanan.sumber = 'klaim_unesa' THEN 1 ELSE 0 END) AS klaim"),
                DB::raw("COALESCE(SUM(CASE WHEN pesanan.status = 'lunas' THEN pesanan.total_harga ELSE 0 END), 0) AS pendapatan"))
            ->groupBy('template.id_template', 'template.nama_template', 'template.status')
            ->orderByDesc('jml')->get();

        $ringkas = [
            'pendapatan' => (int) Pembayaran::where('status', 'diterima')->sum('jumlah'),
            'lunas' => Pesanan::where('status', 'lunas')->count(),
            'diskon' => (int) Pesanan::where('status', 'lunas')->sum(DB::raw('harga_normal - total_harga')),
        ];

        return view('admin.laporan', compact('perBulan', 'perTema', 'ringkas'));
    }
}
