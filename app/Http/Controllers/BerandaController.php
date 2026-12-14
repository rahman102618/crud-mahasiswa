<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Review;
use App\Models\Template;
use App\Models\Undangan;

class BerandaController extends Controller
{
    public function index()
    {
        $tema = Template::tampil()->with('kategori')->withAvg('review', 'rating')->withCount('review')->get();
        $ulasan = Review::with('pesanan.pengguna', 'pesanan.template')->where('tampil', true)->whereHas('pesanan', fn ($q) => $q->where('status','lunas'))->latest('updated_at')->orderByDesc('id_review')->take(3)->get();

        return view('publik.beranda', compact('tema', 'ulasan'));
    }

    public function avatar(Review $review)
    {
        abort_unless($review->tampil && $review->pesanan->status === 'lunas', 404);
        $path = $review->pesanan->pengguna->foto_profil;
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);
        return $disk->response($path, null, ['Cache-Control'=>'private, no-cache']);
    }

    public function katalog()
    {
        $tema = Template::tampil()->with('kategori')->withAvg('review', 'rating')->withCount('review')->get();

        return view('publik.katalog', ['tema' => $tema, 'kategori' => Kategori::orderBy('id_kategori')->get()]);
    }
}
