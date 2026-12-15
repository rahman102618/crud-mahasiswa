<?php

namespace App\Http\Controllers;

use App\Models\LogLogin;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Masuk, daftar, keluar. Sandi tiba di sini sudah didekripsi middleware `aman`. */
class AuthController extends Controller
{
    public function formMasuk(Request $request)
    {
        if ($tema = $request->query('tema')) {
            $request->session()->put('url.intended', route('tema.contoh', (string) $tema));
        }

        return view('auth.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $data['email'] = Str::lower(trim($data['email']));

        if (!Auth::attempt($data, $request->boolean('ingat_saya'))) {
            LogLogin::catat($request, $data['email'], false, 'sandi', Pengguna::where('email', $data['email'])->first());

            return redirect()->route('login')->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();
        LogLogin::catat($request, $user->email, true, 'sandi', $user);

        if (!$user->isAdmin()) {
            self::hapusTujuanAdmin($request);
        }
        if (!$user->isAdmin() && !$user->hasVerifiedEmail()) {
            OtpController::kirimKode($user);
            return to_route('otp.form');
        }

        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->intended(route('akun.index'));
    }

    public function formDaftar()
    {
        return view('auth.daftar');
    }

    public function daftar(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:100', 'unique:pengguna,email'],
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = Pengguna::create($data + ['role' => 'customer']);
        Auth::login($user);
        $request->session()->regenerate();
        LogLogin::catat($request, $user->email, true, 'sandi', $user);

        $hasil = OtpController::kirimKode($user);
        return to_route('otp.form')->with($hasil === 'sent' ? 'pesan_sukses' : 'pesan_error',
            $hasil === 'sent' ? 'Kode dikirim.' : 'Email belum berhasil dikirim. Coba kirim ulang.');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return in_array($request->input('tujuan'), ['unesa', 'admin'], true) ? to_route('login') : to_route('beranda');
    }

    public static function hapusTujuanAdmin(Request $request): void
    {
        $tujuan = (string) $request->session()->get('url.intended', '');
        $path = parse_url($tujuan, PHP_URL_PATH);
        if (is_string($path) && preg_match('~^/admin(?:/|$)~', $path)) {
            $request->session()->forget('url.intended');
        }
    }

    public static function kirimVerifikasi(Pengguna $user): void
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
