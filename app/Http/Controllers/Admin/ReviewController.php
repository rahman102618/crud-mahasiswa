<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::with('pesanan.template', 'pesanan.pengguna')->latest()->paginate(15);

        return view('admin.review', compact('reviews'));
    }

    public function moderasi(Request $request, Review $review)
    {
        $request->validate(['tampil' => ['required', 'boolean']]);
        $review->update(['tampil' => $request->boolean('tampil')]);

        return back()->with('pesan_sukses', $review->tampil ? 'Review ditampilkan.' : 'Review disembunyikan.');
    }
}
