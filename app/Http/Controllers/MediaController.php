<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Support\FotoKompres;
use App\Models\Undangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    private function milik(Request $request, Pesanan $pesanan): Undangan
    {
        PesananController::milik($request, $pesanan);
        abort_unless($pesanan->status === 'lunas', 403);
        return $pesanan->undangan()->firstOrFail();
    }
    public function store(Request $request, Pesanan $pesanan, string $jenis)
    {
        $u = $this->milik($request, $pesanan);
        abort_unless(in_array($jenis, ['musik','foto_sampul','foto_pria','foto_wanita'], true), 404);
        $aturan = $jenis === 'musik' ? ['required','file','mimetypes:audio/mpeg,audio/mp3,audio/x-mpeg,audio/x-mp3','extensions:mp3','max:15360'] : ['required','image','mimes:jpg,jpeg,png,webp','max:8192','dimensions:max_width=8000,max_height=8000'];
        $request->validate(['file'=>$aturan], ['file.uploaded'=>'File gagal diunggah — ukurannya mungkin terlalu besar. Coba file yang lebih kecil.','file.max'=>'File terlalu besar.','file.image'=>'File harus berupa gambar.','file.mimes'=>'Format gambar harus JPG, PNG, atau WebP.','file.mimetypes'=>'Musik harus berformat MP3.','file.extensions'=>'Musik harus berformat MP3.']);
        $lama = $u->{$jenis};
        $path = $jenis === 'musik' ? $request->file('file')->store('undangan/'.$u->getKey().'/'.$jenis,'local') : FotoKompres::simpan($request->file('file'), 'undangan/'.$u->getKey().'/'.$jenis);
        abort_unless($path, 500);
        try { $u->forceFill([$jenis=>$path])->save(); }
        catch (\Throwable $e) { Storage::disk('local')->delete($path); throw $e; }
        if ($lama) { FotoKompres::hapusThumbnail($lama); Storage::disk('local')->delete($lama); }
        $tujuan = route('editor',['pesanan'=>$pesanan,'tab'=>$jenis==='musik'?'musik':'foto']);
        return $this->balas($request, $tujuan, 'File disimpan.', ['jenis'=>$jenis, 'thumb_url'=>$jenis==='musik' ? null : route('undangan.media',[$u,$jenis]).'?thumb=1&v='.substr(md5((string) $path),0,10)]);
    }
    public function destroy(Request $request, Pesanan $pesanan, string $jenis)
    {
        $u = $this->milik($request, $pesanan);
        abort_unless(in_array($jenis, ['musik','foto_sampul','foto_pria','foto_wanita'], true), 404);
        $lama = $u->{$jenis};
        if ($lama) FotoKompres::hapusThumbnail($lama);
        $u->forceFill([$jenis=>null])->save();
        if ($lama) Storage::disk('local')->delete($lama);
        return $this->balas($request, route('editor',['pesanan'=>$pesanan,'tab'=>$jenis==='musik'?'musik':'foto']), 'File dihapus.', ['jenis'=>$jenis]);
    }
    public function show(Request $request, Undangan $undangan, string $jenis)
    {
        abort_unless(in_array($jenis, ['musik','foto_sampul','foto_pria','foto_wanita'], true), 404);
        $p = $undangan->pesanan;
        abort_unless($p->status === 'lunas' && ($undangan->aktifPublik() || $request->user()?->getKey() == $p->id_pengguna), 404);
        $path = $undangan->{$jenis};
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        // Pratinjau editor (?thumb=1): versi kecil ter-cache, bukan foto penuh.
        if ($jenis !== 'musik' && $request->boolean('thumb')) {
            $thumb = FotoKompres::thumbnail($path);
            if ($thumb) {
                return response()->file(Storage::disk('local')->path($thumb), ['Cache-Control'=>'private, no-cache']);
            }
        }
        // BinaryFileResponse mendukung range request untuk pemutaran audio.
        return response()->file(Storage::disk('local')->path($path), ['Cache-Control'=>'private, no-cache']);
    }
}
