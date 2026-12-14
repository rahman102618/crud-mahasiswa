<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Support\TautanReset;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as AturanSandi;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SandiController extends Controller
{
    public function formLupa()
    {
        return view('auth.lupa-sandi');
    }

    public function kirim(Request $request)
    {
        $email = Str::lower(trim($request->validate(['email' => ['required', 'email', 'max:100']])['email']));
        $request->session()->forget('reset_hasil');
        try {
            $status = Password::sendResetLink(['email' => $email]);
        } catch (TransportExceptionInterface $e) {
            Log::warning('Pengiriman email reset sandi gagal.', ['jenis' => get_class($e)]);
            $status = 'gagal_kirim';
        }
        $berhasil = $status === Password::RESET_LINK_SENT;
        $pesan = match ($status) {
            Password::INVALID_USER => 'Email belum terdaftar di NESATECH.',
            Password::RESET_THROTTLED => 'Tunggu 60 detik sebelum meminta tautan baru.',
            default => 'Email belum berhasil dikirim. Coba lagi nanti.',
        };
        $request->session()->put('reset_hasil', [
            'email' => $email, 'berhasil' => $berhasil, 'pesan' => $pesan,
            'sampai' => now()->addMinutes(10)->timestamp,
        ]);
        return to_route($berhasil ? 'sandi.terkirim' : 'sandi.gagal');
    }

    public function terkirim(Request $request)
    {
        return $this->hasil($request, true);
    }

    public function gagal(Request $request)
    {
        return $this->hasil($request, false);
    }

    private function hasil(Request $request, bool $berhasil)
    {
        $hasil = $request->session()->get('reset_hasil');
        if (!is_array($hasil) || ($hasil['sampai'] ?? 0) < now()->timestamp || $hasil['berhasil'] !== $berhasil) {
            return to_route('sandi.lupa');
        }
        return view($berhasil ? 'auth.reset-terkirim' : 'auth.reset-gagal', compact('hasil'));
    }

    public function formReset(Request $request, string $token)
    {
        $data = TautanReset::baca($token);
        // Tautan lama dari Revisi 11 masih dapat dipakai selama token broker valid.
        if (!$data && $request->filled('email') && strlen($token) <= 160) {
            $email = $request->query('email');
            if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $data = ['email' => Str::lower(trim($email)), 'token' => $token];
                $token = TautanReset::buat($data['email'], $data['token']);
            }
        }
        $user = $data ? Pengguna::where('email', $data['email'])->first() : null;
        if (!$user || !Password::broker()->tokenExists($user, $data['token'])) {
            return response()->view('auth.reset-kedaluwarsa', [], 410)->header('Referrer-Policy', 'no-referrer');
        }
        return response()->view('auth.reset-sandi', ['kode' => $token])->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'kode_reset' => ['required', 'string', 'max:2048'],
            'password' => ['required', 'string', 'max:72', 'confirmed', AturanSandi::min(8)->letters()->numbers()],
        ]);
        $identitas = TautanReset::baca($data['kode_reset']);
        if (!$identitas) return to_route('sandi.lupa')->with('pesan_error', 'Tautan kedaluwarsa atau tidak valid.');

        // Kunci baris akun selama broker memeriksa dan menghabiskan token, termasuk request bersamaan.
        $status = DB::transaction(function () use ($identitas, $data) {
            $user = Pengguna::where('email', $identitas['email'])->lockForUpdate()->first();
            if (!$user) return Password::INVALID_USER;
            return Password::reset($identitas + [
                'password' => $data['password'],
                'password_confirmation' => $data['password'],
            ], function (Pengguna $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            });
        });
        if ($status !== Password::PASSWORD_RESET) {
            return to_route('sandi.lupa')->with('pesan_error', 'Tautan kedaluwarsa atau tidak valid.');
        }
        $request->session()->forget('reset_hasil');
        $request->session()->regenerate();
        return to_route('login')->with('pesan_sukses', 'Kata sandi diperbarui. Silakan masuk.');
    }
}
