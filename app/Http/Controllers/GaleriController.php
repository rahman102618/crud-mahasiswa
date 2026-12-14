<?php

namespace App\Http\Controllers;

use App\Models\Galeri;
use App\Support\FotoKompres;
use App\Models\Pesanan;
use App\Models\Undangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class GaleriController extends Controller
{
    public function store(Request $request, Pesanan $pesanan)
    {
        $undangan = $this->undanganMilik($request, $pesanan);
        $data = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192','dimensions:max_width=8000,max_height=8000'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], ['foto.uploaded' => 'Foto gagal diunggah — ukurannya mungkin terlalu besar. Coba foto yang lebih kecil.', 'foto.max' => 'Foto terlalu besar (maksimal 8 MB).', 'foto.image' => 'File harus berupa gambar.', 'foto.mimes' => 'Format gambar harus JPG, PNG, atau WebP.']);
        $path = FotoKompres::simpan($request->file('foto'), 'galeri') ?: throw new RuntimeException('Foto gagal disimpan.');
        try {
            $galeriBaru = null;
            DB::transaction(function () use ($undangan, $data, $path, &$galeriBaru) {
                $undangan = Undangan::query()->lockForUpdate()->findOrFail($undangan->getKey());
                if ($undangan->galeri()->count() >= 8) {
                    throw ValidationException::withMessages(['foto' => 'Maksimal 8 foto.']);
                }
                $galeriBaru = $undangan->galeri()->create([
                    'url_foto' => $path,
                    'keterangan' => $data['keterangan'] ?? null,
                    'urutan' => min(255, 1 + (int) $undangan->galeri()->reorder()->max('urutan')),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return $this->balas($request, route('editor',['pesanan'=>$pesanan,'tab'=>'foto']), 'Foto ditambahkan.', [
            'foto_id' => $galeriBaru?->getKey(),
            'thumb_url' => $galeriBaru ? route('undangan.foto', [$undangan, $galeriBaru]).'?thumb=1' : null,
        ]);
    }

    public function destroy(Request $request, Pesanan $pesanan, Galeri $foto)
    {
        $undangan = $this->undanganMilik($request, $pesanan);
        abort_unless($foto->id_undangan == $undangan->getKey(), 404);
        FotoKompres::hapusThumbnail($foto->url_foto);
        $foto->delete();
        Storage::disk('local')->delete($foto->url_foto);

        return $this->balas($request, route('editor',['pesanan'=>$pesanan,'tab'=>'foto']), 'Foto dihapus.', ['foto_id' => $foto->getKey()]);
    }

    public function show(Request $request, Undangan $undangan, Galeri $foto)
    {
        abort_unless($foto->id_undangan == $undangan->getKey(), 404);
        $pesanan = $undangan->pesanan;
        abort_unless($pesanan->status === 'lunas' && ($undangan->aktifPublik() || $request->user()?->getKey() == $pesanan->id_pengguna), 404);
        abort_unless(Storage::disk('local')->exists($foto->url_foto), 404);

        // Pratinjau editor (?thumb=1): versi kecil ter-cache, bukan foto penuh.
        if ($request->boolean('thumb')) {
            $thumb = FotoKompres::thumbnail($foto->url_foto);
            if ($thumb) {
                return response()->file(Storage::disk('local')->path($thumb), ['Cache-Control' => 'private, max-age=86400']);
            }
        }

        return Storage::disk('local')->response($foto->url_foto, null, ['Cache-Control' => 'private, max-age=600']);
    }

    private function undanganMilik(Request $request, Pesanan $pesanan): Undangan
    {
        PesananController::milik($request, $pesanan);
        abort_unless($pesanan->status === 'lunas', 403);

        return $pesanan->undangan()->firstOrFail();
    }
}
