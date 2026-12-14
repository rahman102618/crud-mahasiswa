<?php

namespace App\Http\Controllers;

use App\Models\KlaimGratis;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Models\Template;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Klaim undangan gratis untuk akun @mhs.unesa.ac.id.
 * Syarat: email kampus, email terverifikasi (Google atau tautan email), belum pernah klaim.
 */
class KlaimController extends Controller
{
    public function klaim(Request $request)
    {
        $user = $request->user();
        $domain = Pengaturan::nilai('klaim_domain');

        if (!Pengaturan::nilai('klaim_aktif')) {
            return back()->with('pesan_error', 'Program klaim gratis sedang ditutup.');
        }
        if (!$user->emailUnesa()) {
            return back()->with('pesan_error', "Klaim gratis khusus akun @{$domain}.");
        }
        if ($klaim = $user->klaim()->with('pesanan')->first()) {
            return to_route('editor', $klaim->pesanan)->with('pesan_sukses', 'Kamu sudah klaim. Lanjut isi undanganmu.');
        }
        if (!$user->emailTerverifikasi()) {
            AuthController::kirimVerifikasi($user);

            return back()->with('pesan_error', "Verifikasi email dulu. Tautan sudah dikirim ke {$user->email}.");
        }

        $data = $request->validate(['id_template' => ['required','integer']]);
        $template = Template::aktif()->whereKey($data['id_template'])->firstOrFail();

        try {
            $pesanan = DB::transaction(function () use ($user, $template) {
                $pesanan = Pesanan::create([
                    'kode_pesanan' => Pesanan::kodeBaru('UNESA'),
                    'id_pengguna' => $user->getKey(),
                    'id_template' => $template->getKey(),
                    'harga_normal' => $template->harga,
                    'diskon_persen' => 100,
                    'total_harga' => 0,
                    'sumber' => 'klaim_unesa',
                    'status' => 'lunas',
                ]);
                KlaimGratis::create([
                    'id_pengguna' => $user->getKey(),
                    'id_pesanan' => $pesanan->getKey(),
                    'email' => $user->email,
                    'metode_verifikasi' => $user->google_id ? 'google' : 'email',
                    'diklaim_pada' => now(),
                ]);

                return $pesanan;
            });
        } catch (UniqueConstraintViolationException) {
            return to_route('akun.index')->with('pesan_error', 'Akun ini sudah pernah klaim.');
        }

        return to_route('editor', $pesanan)->with('pesan_sukses', 'Klaim berhasil! Undangan gratismu siap diisi.');
    }
}
