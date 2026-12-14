<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

/** Area pelanggan: ringkasan, pengaturan profil, ganti sandi, verifikasi email. */
class AkunController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('klaim');
        $pesanan = $user->pesanan()->with(['template', 'pembayaran', 'review', 'undangan' => fn ($q) => $q->withCount(['tamu', 'ucapan'])])
            ->latest()->get();
        $temaUtama = Template::aktif()->orderBy('urutan')->first();

        return view('akun.index', compact('user', 'pesanan', 'temaUtama'));
    }

    public function pengaturan(Request $request)
    {
        return view('akun.pengaturan', ['user' => $request->user()]);
    }

    public function profil(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ]);
        $request->user()->update($data);

        return back()->with('pesan_sukses', 'Profil disimpan.');
    }

    public function avatar(Request $request)
    {
        $path = $request->user()->foto_profil;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return response()->file(Storage::disk('local')->path($path), ['Cache-Control'=>'private, no-cache']);
    }

    public function avatarSimpan(Request $request)
    {
        $request->validate(['foto'=>['required','image','mimes:jpg,jpeg,png,webp','max:8192','dimensions:max_width=8000,max_height=8000']]);
        $user = $request->user();
        $lama = $user->foto_profil;
        $path = \App\Support\FotoKompres::simpan($request->file('foto'), 'profil/'.$user->getKey(), 512);
        abort_unless($path, 500);
        try { $user->forceFill(['foto_profil'=>$path])->save(); }
        catch (\Throwable $e) { Storage::disk('local')->delete($path); throw $e; }
        if ($lama) Storage::disk('local')->delete($lama);
        return back()->with('pesan_sukses','Foto profil disimpan.');
    }

    public function avatarHapus(Request $request)
    {
        $user = $request->user(); $lama = $user->foto_profil;
        $user->forceFill(['foto_profil'=>null])->save();
        if ($lama) Storage::disk('local')->delete($lama);
        return back()->with('pesan_sukses','Foto profil dihapus.');
    }

    public function sandi(Request $request)
    {
        /** @var Pengguna $user */
        $user = $request->user();
        $aturan = ['password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->letters()->numbers()]];
        $aturan['password_lama'] = ['required', 'string', 'max:72'];
        $data = $request->validate($aturan);

        if (isset($data['password_lama']) && !Hash::check($data['password_lama'], $user->password)) {
            return back()->withErrors(['password_lama' => 'Sandi lama tidak cocok.']);
        }

        $user->forceFill(['password' => $data['password']])->save();
        $request->session()->regenerate();

        return back()->with('pesan_sukses', 'Kata sandi diperbarui.');
    }

    public function kirimVerifikasi(Request $request)
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return back()->with('pesan_sukses', 'Email sudah terverifikasi.');
        }
        AuthController::kirimVerifikasi($user);

        return back()->with('pesan_sukses', 'Tautan verifikasi dikirim ke ' . $user->email . '.');
    }

    public function verifikasi(Request $request, string $id, string $hash)
    {
        $user = $request->user();
        abort_unless((string) $user->getKey() === $id && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return to_route('akun.index')->with('pesan_sukses', 'Email terverifikasi.');
    }
}
