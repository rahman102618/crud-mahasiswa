<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Acara;
use App\Models\Rekening;
use App\Models\Tamu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Editor undangan milik pelanggan (pesanan harus lunas). */
class EditorController extends Controller
{
    public function edit(Request $request, Pesanan $pesanan)
    {
        $this->cek($request, $pesanan);
        $undangan = $pesanan->undangan?->load(['galeri', 'rekening.amplop', 'acara']);

        return view('akun.editor', compact('pesanan', 'undangan'));
    }

    public function simpan(Request $request, Pesanan $pesanan)
    {
        $this->cek($request, $pesanan);
        $data = $request->validate([
            'nama_pria' => ['required', 'string', 'max:100'],
            'nama_wanita' => ['required', 'string', 'max:100'],
            'ortu_pria' => ['nullable', 'string', 'max:150'],
            'ortu_wanita' => ['nullable', 'string', 'max:150'],
            'judul_acara' => ['required', 'string', 'max:150'],
            'kutipan' => ['nullable', 'string', 'max:255'],
            'tanggal_acara' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i'],
            'nama_tempat' => ['required', 'string', 'max:150'],
            'alamat_tempat' => ['required', 'string', 'max:255'],
            'link_maps' => ['nullable', 'url:https,http', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $pesanan, $data) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
            $slug = $pesanan->undangan?->slug
                ?? Str::limit(Str::slug($data['nama_pria'] . '-' . $data['nama_wanita']) ?: 'undangan', 70, '') . '-' . Str::lower(Str::random(6));
            $pesanan->undangan()->updateOrCreate(['id_pesanan' => $pesanan->getKey()], $data + [
                'slug' => $slug,
                'terbit' => $request->boolean('terbit'),
            ]);
        });

        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), $request->boolean('terbit') ? 'Disimpan & terbit.' : 'Disimpan sebagai draft.', ['terbit' => $request->boolean('terbit')]);
    }

    public function acaraTambah(Request $request, Pesanan $pesanan)
    {
        $this->cek($request,$pesanan);
        $u=$pesanan->undangan()->firstOrFail();
        $data=$request->validate(['nama_acara'=>['required','string','max:150'],'tanggal'=>['required','date_format:Y-m-d'],'jam_mulai'=>['required','date_format:H:i'],'jam_selesai'=>['nullable','date_format:H:i'],'lokasi'=>['required','string','max:150'],'alamat'=>['required','string','max:255'],'link_maps'=>['nullable','url:https,http','max:255']]);
        $u->acara()->create($data);
        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), 'Acara ditambahkan.');
    }

    public function acaraHapus(Request $request, Pesanan $pesanan, Acara $acara)
    {
        $this->cek($request,$pesanan);
        abort_unless($acara->id_undangan == $pesanan->undangan?->getKey(),404);
        $acara->delete();
        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), 'Acara dihapus.');
    }

    public function publikasi(Request $request, Pesanan $pesanan)
    {
        $this->cek($request, $pesanan);
        $request->validate(['terbit'=>['required','boolean']]);
        $undangan = $pesanan->undangan()->firstOrFail();
        if ($request->boolean('terbit') && $undangan->aktif_sampai && !$undangan->aktif_sampai->isFuture()) {
            if ($this->mauJson($request)) {
                return response()->json(['status' => 'error', 'message' => 'Masa aktif undangan telah berakhir.'], 422);
            }
            return back()->with('pesan_error','Masa aktif undangan telah berakhir.');
        }
        $undangan->forceFill(['terbit'=>$request->boolean('terbit')])->save();
        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), 'Publikasi disimpan.', ['terbit' => $request->boolean('terbit')]);
    }

    public function pratinjau(Request $request, Pesanan $pesanan)
    {
        $this->cek($request, $pesanan);

        return UndanganController::render($pesanan->undangan()->firstOrFail(), null, 'pratinjau');
    }

    public function tamuTambah(Request $request, Pesanan $pesanan)
    {
        $this->cek($request, $pesanan);
        $data = $request->validate([
            'nama_tamu' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ]);
        $pesanan->undangan()->firstOrFail()->tamu()->create($data + ['kode_akses' => Str::random(32)]);

        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), 'Tamu ditambahkan.');
    }

    public function tamuHapus(Request $request, Pesanan $pesanan, Tamu $tamu)
    {
        $this->cek($request, $pesanan);
        abort_unless($tamu->id_undangan == $pesanan->undangan?->getKey(), 404);
        $tamu->delete();

        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), 'Tamu dihapus.');
    }

    public function rekeningTambah(Request $request, Pesanan $pesanan)
    {
        $this->cek($request, $pesanan);
        $data = $request->validate([
            'nama_bank' => ['required', 'string', 'max:50'],
            'nomor_rekening' => ['required', 'string', 'regex:/^[0-9\-\s]{5,30}$/'],
            'atas_nama' => ['required', 'string', 'max:100'],
        ]);
        $undangan = $pesanan->undangan()->firstOrFail();
        abort_if($undangan->rekening()->count() >= 3, 422, 'Maksimal 3 rekening.');
        $undangan->rekening()->create($data);

        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), 'Rekening ditambahkan.');
    }

    public function rekeningHapus(Request $request, Pesanan $pesanan, Rekening $rekening)
    {
        $this->cek($request, $pesanan);
        abort_unless($rekening->id_undangan == $pesanan->undangan?->getKey(), 404);
        $rekening->delete();

        return $this->balas($request, url()->previous() ?: route('editor', $pesanan), 'Rekening dihapus.');
    }

    private function cek(Request $request, Pesanan $pesanan): void
    {
        PesananController::milik($request, $pesanan);
        abort_unless($pesanan->status === 'lunas', 403);
    }
}
