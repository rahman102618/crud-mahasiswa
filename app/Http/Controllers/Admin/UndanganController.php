<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Undangan;

class UndanganController extends Controller
{
    public function index()
    {
        $undangan = Undangan::with('pesanan.pengguna', 'pesanan.template')
            ->withCount(['tamu', 'ucapan', 'tamu as tamu_dibuka_count' => fn ($q) => $q->whereNotNull('dibuka_pada')])
            ->latest()->paginate(15);

        return view('admin.undangan', compact('undangan'));
    }
}
