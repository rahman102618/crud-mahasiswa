<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Tamu;
use App\Models\Undangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    private function milik(Request $request, Pesanan $pesanan): Undangan
    {
        PesananController::milik($request, $pesanan);
        abort_unless($pesanan->status === 'lunas', 403);
        return $pesanan->undangan()->firstOrFail();
    }
    public function index(Request $request, Pesanan $pesanan)
    {
        PesananController::milik($request, $pesanan);
        abort_unless($pesanan->status === 'lunas', 403);
        $undangan = $pesanan->undangan()->with(['tamu.rsvp','ucapan'])->first();
        return view('akun.portal', compact('pesanan','undangan'));
    }
    public function tambah(Request $request, Pesanan $pesanan)
    {
        $u = $this->milik($request, $pesanan);
        $data = $request->validate(['nama'=>['required','string','max:12000']]);
        $nama = collect(preg_split('/[\r\n,]+/u',$data['nama']))->map(fn($n)=>trim($n))->filter()->unique(fn($n)=>Str::lower($n))->values();
        if ($nama->isEmpty() || $nama->count()>100 || $nama->contains(fn($n)=>Str::length($n)>100)) return back()->withErrors(['nama'=>'Periksa nama tamu. Maksimal 100 nama per penambahan.']);
        $jumlah = DB::transaction(function () use ($u,$nama) {
            $u = Undangan::lockForUpdate()->findOrFail($u->getKey());
            $ada = $u->tamu()->pluck('nama_tamu')->map(fn($n)=>Str::lower($n))->all();
            $jumlah = 0;
            foreach ($nama as $n) {
                if (in_array(Str::lower($n), $ada, true)) continue;
                $u->tamu()->create(['nama_tamu'=>$n,'kode_akses'=>Str::random(32)]);
                $jumlah++;
            }
            return $jumlah;
        });
        return back()->with('pesan_sukses', "$jumlah tamu ditambahkan.");
    }
    public function pesan(Request $request, Pesanan $pesanan)
    {
        $u = $this->milik($request, $pesanan);
        $data = $request->validate(['pesan'=>['required','string','max:3000']]);
        $u->forceFill(['pesan_tamu'=>$data['pesan']])->save();
        return back()->with('pesan_sukses','Pesan disimpan.');
    }
    public function status(Request $request, Pesanan $pesanan, Tamu $tamu)
    {
        $u = $this->milik($request, $pesanan);
        abort_unless($tamu->id_undangan == $u->getKey(), 404);
        $request->validate(['terkirim'=>['required','boolean']]);
        $tamu->forceFill(['terkirim_pada'=>$request->boolean('terkirim') ? now() : null])->save();
        return back();
    }
    public function export(Request $request, Pesanan $pesanan)
    {
        $u = $this->milik($request, $pesanan);
        return response()->streamDownload(function () use ($u) {
            $out = fopen('php://output','w');
            fputcsv($out,['Nama','Terkirim','Dibuka','RSVP','Jumlah hadir'],',','"','');
            foreach ($u->tamu()->with('rsvp')->lazyById(200,'id_tamu') as $t) {
                $nama = preg_match('/^[\s]*[=+@-]/u',$t->nama_tamu) ? "'".$t->nama_tamu : $t->nama_tamu;
                fputcsv($out,[$nama,$t->terkirim_pada?'Ya':'Belum',$t->dibuka_pada?'Ya':'Belum',$t->rsvp?->status_kehadiran,$t->rsvp?->jumlah_orang],',','"','');
            }
            fclose($out);
        }, 'tamu-'.$pesanan->kode_pesanan.'.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
