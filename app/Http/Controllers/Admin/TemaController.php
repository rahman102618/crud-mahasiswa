<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TemaController extends Controller
{
    public function index()
    {
        $tema = Template::with('kategori')->withCount('pesanan')->orderByRaw("CASE status WHEN 'aktif' THEN 0 WHEN 'segera' THEN 1 ELSE 2 END")
            ->orderBy('urutan')->get();

        return view('admin.tema.index', compact('tema'));
    }

    public function create()
    {
        return view('admin.tema.form', [
            'tema' => new Template(['status' => 'segera', 'gaya' => 'modern', 'warna' => 'sage', 'diskon_persen' => 37, 'tema' => 'selaras']),
            'kategori' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['slug'] = Str::slug($data['nama_template']) . '-' . Str::lower(Str::random(4));
        Template::create($data);

        return to_route('admin.tema.index')->with('pesan_sukses', 'Tema ditambahkan.');
    }

    public function edit(Template $tema)
    {
        return view('admin.tema.form', ['tema' => $tema, 'kategori' => Kategori::orderBy('nama_kategori')->get()]);
    }

    public function update(Request $request, Template $tema)
    {
        $tema->update($this->validasi($request));

        return to_route('admin.tema.index')->with('pesan_sukses', "Tema {$tema->nama_template} disimpan.");
    }

    public function destroy(Template $tema)
    {
        if ($tema->pesanan()->exists()) {
            return back()->with('pesan_error', 'Tema sudah dipesan. Ubah status ke draft.');
        }
        $tema->delete();

        return to_route('admin.tema.index')->with('pesan_sukses', 'Tema dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'nama_template' => ['required', 'string', 'max:100'],
            'tema' => ['required', Rule::in(array_keys(config('nesatech.tema')))],
            'gaya' => ['required', 'in:modern,elegan,romantis'],
            'warna' => ['required', 'in:sage,navy,blush,beige'],
            'harga' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'diskon_persen' => ['required', 'integer', 'between:0,90'],
            'urutan' => ['required', 'integer', 'between:0,999'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(array_keys(Template::STATUS))],
        ]);
    }
}
