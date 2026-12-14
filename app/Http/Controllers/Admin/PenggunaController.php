<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->only(['role', 'cari']);
        $pengguna = Pengguna::withCount('pesanan')->with('klaim')
            ->when($f['role'] ?? null, fn ($q, $v) => $q->where('role', $v))
            ->when($f['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%")))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.pengguna.index', compact('pengguna', 'f'));
    }

    public function edit(Pengguna $pengguna)
    {
        return view('admin.pengguna.edit', compact('pengguna'));
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pengguna', 'email')->ignore($pengguna->getKey(), 'id_pengguna')],
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'role' => ['required', 'in:admin,customer'],
            'password' => ['nullable', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($pengguna->is($request->user())) {
            $data['role'] = 'admin';
        }
        $data['email'] = strtolower($data['email']);
        $pengguna->update($data);

        return to_route('admin.pengguna.index')->with('pesan_sukses', "Data {$pengguna->nama} disimpan.");
    }

    public function destroy(Request $request, Pengguna $pengguna)
    {
        if ($pengguna->is($request->user())) {
            return back()->with('pesan_error', 'Tidak bisa menghapus akun sendiri.');
        }
        if ($pengguna->pesanan()->exists()) {
            return back()->with('pesan_error', 'Akun dengan riwayat pesanan tidak dapat dihapus.');
        }
        $pengguna->delete();

        return to_route('admin.pengguna.index')->with('pesan_sukses', 'Pengguna dihapus.');
    }
}
