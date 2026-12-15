<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * GUI database real-time, khusus admin, hanya baca.
 * Kolom sensitif selalu disamarkan dan tidak ikut pencarian.
 */
class DatabaseController extends Controller
{
    /** Pola nama kolom yang nilainya tidak pernah ditampilkan mentah. */
    private const SENSITIF = '/(password|sandi|token|secret|otp|api[_-]?key|private|signature|remember|google_id|no_hp|nomor_rekening)/i';

    public function index()
    {
        return view('admin.database');
    }

    public function data(Request $request)
    {
        $tabel = $this->daftarTabel();
        $nama = array_column($tabel, 'nama');
        $pilih = in_array($request->query('tabel'), $nama, true) ? $request->query('tabel') : ($nama[0] ?? null);

        return response()->json([
            'waktu' => now()->format('H:i:s'),
            'tabel' => $tabel,
            'pilih' => $pilih ? $this->isiTabel($pilih, $request) : null,
        ]);
    }

    private function daftarTabel(): array
    {
        $rows = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name != 'sqlite_sequence' ORDER BY name");

        return array_map(fn ($r) => [
            'nama' => $r->name,
            'baris' => (int) DB::table($r->name)->count(),
            'kolom' => count($this->kolom($r->name)),
        ], $rows);
    }

    private function kolom(string $tabel): array
    {
        $fk = [];
        foreach (DB::select("PRAGMA foreign_key_list(\"{$tabel}\")") as $f) {
            $fk[$f->from] = $f->table . '.' . $f->to;
        }

        return array_map(fn ($c) => [
            'nama' => $c->name,
            'tipe' => $c->type ?: 'TEXT',
            'pk' => (bool) $c->pk,
            'fk' => $fk[$c->name] ?? null,
            'wajib' => (bool) $c->notnull,
            'sensitif' => (bool) preg_match(self::SENSITIF, $c->name),
        ], DB::select("PRAGMA table_info(\"{$tabel}\")"));
    }

    private function isiTabel(string $tabel, Request $request): array
    {
        $kolom = $this->kolom($tabel);
        $perHalaman = 15;
        $halaman = max(1, (int) $request->query('halaman', 1));
        $cari = trim((string) $request->query('cari', ''));

        $query = DB::table($tabel);
        if ($cari !== '') {
            $query->where(function ($q) use ($kolom, $cari) {
                foreach ($kolom as $k) {
                    if (! $k['sensitif']) {
                        $q->orWhere($k['nama'], 'like', '%' . $cari . '%');
                    }
                }
            });
        }

        $total = (clone $query)->count();
        $pk = collect($kolom)->firstWhere('pk', true)['nama'] ?? null;
        $query->orderByDesc($pk ?? 'rowid');
        $rows = $query->forPage($halaman, $perHalaman)->get();

        $data = $rows->map(function ($row) use ($kolom, $tabel) {
            $hasil = [];
            foreach ($kolom as $k) {
                $nilai = $row->{$k['nama']} ?? null;
                if ($nilai === null || $nilai === '') {
                    $hasil[$k['nama']] = null;
                } elseif ($k['sensitif'] || ($tabel === 'pengaturan' && $k['nama'] === 'nilai'
                    && preg_match(self::SENSITIF, (string) ($row->kunci ?? '')))) {
                    $hasil[$k['nama']] = '••••••••';
                } else {
                    $teks = (string) $nilai;
                    $hasil[$k['nama']] = mb_strlen($teks) > 90 ? mb_substr($teks, 0, 90) . '…' : $teks;
                }
            }

            return $hasil;
        })->all();

        return [
            'nama' => $tabel,
            'kolom' => $kolom,
            'data' => $data,
            'total' => $total,
            'halaman' => $halaman,
            'total_halaman' => max(1, (int) ceil($total / $perHalaman)),
        ];
    }
}
