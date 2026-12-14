<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KlaimGratis;
use App\Models\Pengaturan;
use App\Models\Pengguna;

class KlaimController extends Controller
{
    public function index()
    {
        $klaim = KlaimGratis::with('pengguna', 'pesanan.undangan')->latest('diklaim_pada')->paginate(20);
        $domain = Pengaturan::nilai('klaim_domain');
        $potensi = Pengguna::where('email', 'like', '%@' . $domain)->count();

        return view('admin.klaim', compact('klaim', 'domain', 'potensi'));
    }
}
