<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Notifications\KodeVerifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OtpController extends Controller
{
    public function form(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);
        if ($request->user()->hasVerifiedEmail()) return to_route('akun.index');
        return view('auth.otp', ['user' => $request->user()]);
    }

    public static function kirimKode(Pengguna $user): string
    {
        $kode = (string) random_int(100000, 999999);
        $hash = Hash::make(hash_hmac('sha256', $kode, (string) config('app.key')));
        $status = DB::transaction(function () use ($user, $hash) {
            $akun = Pengguna::lockForUpdate()->findOrFail($user->getKey());
            if ($akun->hasVerifiedEmail()) return 'verified';
            if ($akun->otp_dikirim && $akun->otp_dikirim->gt(now()->subMinute())) return 'cooldown';
            $akun->forceFill(['otp_hash'=>$hash, 'otp_berakhir'=>now()->addMinutes(5), 'otp_dikirim'=>now(), 'otp_percobaan'=>0])->save();
            return 'sent';
        });
        if ($status !== 'sent') return $status;
        try {
            $user->notify(new KodeVerifikasi($kode));
        } catch (\Throwable $e) {
            // Jangan log isi email, kredensial SMTP, atau kode OTP.
            Pengguna::whereKey($user->getKey())->where('otp_hash', $hash)->update(['otp_hash'=>null, 'otp_berakhir'=>null]);
            return 'failed';
        }
        return 'sent';
    }

    public function kirim(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);
        $hasil = self::kirimKode($request->user());
        if ($hasil === 'verified') return to_route('akun.index');
        if ($hasil === 'sent') return back()->with('pesan_sukses', 'Kode dikirim.');
        return back()->withErrors(['kode' => $hasil === 'cooldown' ? 'Tunggu 60 detik sebelum mengirim ulang.' : 'Email belum berhasil dikirim. Coba lagi.']);
    }

    public function verifikasi(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);
        $data = $request->validate(['kode'=>['required','digits:6']]);
        $hasil = DB::transaction(function () use ($request, $data) {
            $akun = Pengguna::lockForUpdate()->findOrFail($request->user()->getKey());
            if ($akun->hasVerifiedEmail()) return true;
            if (!$akun->otp_hash || !$akun->otp_berakhir || $akun->otp_berakhir->lte(now()) || $akun->otp_percobaan >= 5) return false;
            if (!Hash::check(hash_hmac('sha256', $data['kode'], (string) config('app.key')), $akun->otp_hash)) {
                $akun->otp_percobaan++;
                if ($akun->otp_percobaan >= 5) $akun->otp_hash = null;
                $akun->save();
                return false;
            }
            $akun->forceFill(['email_verified_at'=>now(),'otp_hash'=>null,'otp_berakhir'=>null,'otp_percobaan'=>0])->save();
            return true;
        });
        if (!$hasil) return back()->withErrors(['kode'=>'Kode salah atau kedaluwarsa. Coba lagi atau kirim ulang.']);
        $request->session()->regenerate();
        AuthController::hapusTujuanAdmin($request);
        return redirect()->intended(route('akun.index'))->with('pesan_sukses', 'Email terverifikasi.');
    }
}
