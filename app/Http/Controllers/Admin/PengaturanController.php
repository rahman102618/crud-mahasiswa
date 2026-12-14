<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PengaturanController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.pengaturan', ['p' => Pengaturan::semua(), 'user' => $request->user()]);
    }

    public function situs(Request $request)
    {
        $data = $request->validate([
            'whatsapp' => ['required', 'regex:/^62\d{8,13}$/'],
            'instagram' => ['required', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'tiktok' => ['required', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'diskon_persen' => ['required', 'integer', 'between:0,90'],
            'klaim_domain' => ['required', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/'],
            'transfer' => ['nullable', 'string', 'max:255'],
        ]);
        $data['klaim_aktif'] = $request->boolean('klaim_aktif') ? '1' : '0';
        Pengaturan::simpan($data);
        if ($request->boolean('terapkan_diskon')) {
            \App\Models\Template::query()->update(['diskon_persen' => $data['diskon_persen']]);
        }

        return back()->with('pesan_sukses', 'Pengaturan situs disimpan.');
    }

    public function profil(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ]);
        $request->user()->update($data);

        return back()->with('pesan_sukses', 'Profil admin disimpan.');
    }

    public function sandi(Request $request)
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string', 'max:72'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);
        if (!Hash::check($data['password_lama'], $request->user()->password)) {
            return back()->withErrors(['password_lama' => 'Sandi lama tidak cocok.']);
        }
        $request->user()->forceFill(['password' => $data['password']])->save();
        $request->session()->regenerate();

        return back()->with('pesan_sukses', 'Sandi admin diperbarui.');
    }
}
