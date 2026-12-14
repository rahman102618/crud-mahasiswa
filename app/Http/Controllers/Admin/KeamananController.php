<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KeamananController extends Controller
{
    public function index(Request $request)
    {
        $hasil = $request->query('hasil');
        $log = LogLogin::with('pengguna')
            ->when($hasil === 'gagal', fn ($q) => $q->where('berhasil', false))
            ->when($hasil === 'berhasil', fn ($q) => $q->where('berhasil', true))
            ->latest('created_at')->paginate(25)->withQueryString();
        $ipTeratas = LogLogin::where('berhasil', false)->where('created_at', '>=', now()->subDays(7))
            ->select('ip', DB::raw('COUNT(*) AS jml'))->groupBy('ip')->orderByDesc('jml')->take(5)->get();

        return view('admin.keamanan', compact('log', 'hasil', 'ipTeratas'));
    }
}
