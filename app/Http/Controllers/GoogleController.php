<?php

namespace App\Http\Controllers;

use App\Models\LogLogin;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

/** Login Google (OpenID Connect + PKCE + state). Email Google otomatis terverifikasi. */
class GoogleController extends Controller
{
    public function redirect(Request $request)
    {
        $this->pastikanAktif();
        $state = Str::random(48);
        $verifier = Str::random(64);
        $tujuan = $request->query('tujuan') === 'daftar' ? 'daftar' : 'masuk';
        $request->session()->put('google_oauth', ['state' => $state, 'verifier' => $verifier, 'expires' => now()->addMinutes(5)->timestamp, 'tujuan' => $tujuan]);
        // Cadangan: simpan juga di cache keyed by state, supaya callback tetap
        // bisa diverifikasi walau cookie sesi hilang (mis. localhost vs 127.0.0.1).
        Cache::put('google_oauth:' . $state, ['verifier' => $verifier, 'expires' => now()->addMinutes(5)->timestamp, 'tujuan' => $tujuan], 300);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('nesatech.google.id'),
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]));
    }

    public function callback(Request $request)
    {
        $this->pastikanAktif();
        $state = $request->query('state');
        $sesi = $request->session()->pull('google_oauth');
        // Kalau sesi hilang (cookie tidak terbawa saat redirect Google),
        // ambil verifier dari cache berdasarkan state (sekali pakai).
        if (!$sesi && is_string($state)) {
            $cadangan = Cache::pull('google_oauth:' . $state);
            if (is_array($cadangan)) {
                $sesi = ['state' => $state, 'verifier' => $cadangan['verifier'] ?? null, 'expires' => $cadangan['expires'] ?? 0, 'tujuan' => $cadangan['tujuan'] ?? 'masuk'];
            }
        }
        abort_unless($sesi && is_string($state) && hash_equals($sesi['state'], $state) && now()->timestamp <= $sesi['expires'], 403);
        $code = $request->query('code');
        if (!is_string($code) || $code === '') {
            return to_route('login')->with('pesan_error', 'Masuk dengan Google dibatalkan.');
        }

        try {
            $token = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'code_verifier' => $sesi['verifier'],
                'client_id' => config('nesatech.google.id'),
                'client_secret' => config('nesatech.google.secret'),
                'redirect_uri' => $this->callbackUrl(),
                'grant_type' => 'authorization_code',
            ])->json('access_token');
            $profil = is_string($token)
                ? Http::withToken($token)->timeout(10)->get('https://openidconnect.googleapis.com/v1/userinfo')->json()
                : null;
        } catch (\Illuminate\Http\Client\ConnectionException) {
            $profil = null;
        }

        $id = $profil['sub'] ?? null;
        $email = $profil['email'] ?? null;
        if (($profil['email_verified'] ?? false) !== true || !is_string($id) || $id === '' || strlen($id) > 64
            || !is_string($email) || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return to_route('login')->with('pesan_error', 'Google belum bisa memverifikasi akun ini.');
        }

        $email = Str::lower($email);
        $user = Pengguna::where('google_id', $id)->first();
        if ($user && $user->isAdmin()) {
            return to_route('login')->with('pesan_error', 'Akun admin masuk dengan email dan sandi.');
        }
        // Niatnya daftar tapi akun Google ini sudah terdaftar -> beri tahu, suruh masuk.
        if ($user && ($sesi['tujuan'] ?? 'masuk') === 'daftar') {
            return to_route('login')->with('pesan_error', 'Email ini sudah terdaftar. Silakan masuk dengan akun tersebut.');
        }
        if (!$user) {
            if (Pengguna::where('email', $email)->exists()) {
                return to_route('login')->with('pesan_error', 'Email ini sudah terdaftar. Silakan masuk dengan akun tersebut.');
            }
            // Pengguna Google baru: lengkapi identitas (nama + no HP) dulu sebelum akun dibuat.
            $request->session()->put('google_daftar', [
                'google_id' => $id,
                'email' => $email,
                'nama' => Str::limit((string) ($profil['name'] ?? 'Pelanggan'), 100, ''),
            ]);
            return to_route('google.lengkapi');
        }

        Auth::login($user);
        $request->session()->regenerate();
        LogLogin::catat($request, $user->email, true, 'google', $user);

        AuthController::hapusTujuanAdmin($request);
        return redirect()->intended(route('akun.index'));
    }

    /** Form lengkapi identitas untuk pengguna Google baru. */
    public function lengkapi(Request $request)
    {
        $google = $request->session()->get('google_daftar');
        if (!is_array($google) || empty($google['google_id']) || empty($google['email'])) {
            return to_route('daftar');
        }
        return view('auth.google-lengkapi', ['google' => $google]);
    }

    /** Simpan identitas, buat akun Google baru, lalu login. */
    public function lengkapiSimpan(Request $request)
    {
        $google = $request->session()->get('google_daftar');
        if (!is_array($google) || empty($google['google_id']) || empty($google['email'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi pendaftaran Google sudah habis. Coba daftar lagi.'], 419);
            }
            return to_route('daftar');
        }

        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
        ]);
        $noHp = $this->normalisasiHp((string) $request->input('no_hp', ''));
        if ($noHp === null) {
            $validator->after(static function ($v) {
                $v->errors()->add('no_hp', 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.');
            });
        }
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $email = Str::lower((string) $google['email']);
        if (Pengguna::where('email', $email)->exists() || Pengguna::where('google_id', (string) $google['google_id'])->exists()) {
            $request->session()->forget('google_daftar');
            return to_route('login')->with('pesan_error', 'Email ini sudah terdaftar. Silakan masuk dengan akun tersebut.');
        }

        $user = new Pengguna([
            'nama' => trim((string) $request->input('nama')),
            'email' => $email,
            'no_hp' => $noHp,
            'password' => Str::random(48),
            'role' => 'customer',
        ]);
        $user->google_id = (string) $google['google_id'];
        $user->email_verified_at = now();
        try {
            $user->save();
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            $request->session()->forget('google_daftar');
            return to_route('login')->with('pesan_error', 'Email ini sudah terdaftar. Silakan masuk dengan akun tersebut.');
        }

        $request->session()->forget('google_daftar');
        Auth::login($user);
        $request->session()->regenerate();
        LogLogin::catat($request, $user->email, true, 'google', $user);
        AuthController::hapusTujuanAdmin($request);
        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('akun.index')]);
        }
        return redirect()->intended(route('akun.index'));
    }

    /** Normalisasi nomor HP ke 08xxxxxxxxxx, atau null kalau tidak valid. */
    private function normalisasiHp(string $hp): ?string
    {
        $angka = preg_replace('/\D+/', '', $hp) ?? '';
        if (str_starts_with($angka, '62')) {
            $angka = '0' . substr($angka, 2);
        }
        return preg_match('/^08\d{8,13}$/', $angka) ? $angka : null;
    }

    private function callbackUrl(): string
    {
        return rtrim(config('app.url'), '/') . '/auth/google/callback';
    }

    private function pastikanAktif(): void
    {
        abort_unless(config('nesatech.google.id') && config('nesatech.google.secret'), 404);
    }
}
