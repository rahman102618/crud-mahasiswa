<?php

namespace App\Http\Middleware;

use App\Support\Kripto;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga seluruh mutasi web (form, upload, OTP, customer, admin).
 *
 * 1. Signature header Sign, X-Nesa-Waktu, X-Nesa-Nonce (HMAC-SHA256)
 *    → mengikat request ke sesi, metode, URI dan waktu. Nonce sekali pakai.
 * 2. Honeypot          field tersembunyi `nesa_hp` harus kosong.
 * 3. AES-256-GCM       field sandi wajib dikirim terenkripsi ("enc:...") lalu
 *                      didekripsi di sini sebelum divalidasi & di-hash bcrypt.
 */
class Aman
{
    private const FIELD_SANDI = ['password', 'password_confirmation', 'password_lama'];

    public function handle(Request $request, Closure $next): Response
    {
        // Navigasi, file statis dan callback GET tidak bisa diberi header custom
        // oleh navigasi browser. Webhook menggunakan signature Midtrans sendiri.
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) || ($request->isMethod('POST') && $request->routeIs('midtrans.notifikasi'))) {
            return $next($request);
        }

        if ($request->filled('nesa_hp')) {
            return $this->tolak($request, 'Permintaan ditolak.');
        }

        $kunci = Kripto::kunciSesi($request->session()->token());
        $waktu = (string) $request->header('X-Nesa-Waktu');
        $nonce = (string) $request->header('X-Nesa-Nonce');
        $sign = strtolower((string) $request->header('Sign'));
        $alias = $request->header('X-Nesa-Signature');
        $path = $request->getRequestUri();

        $valid = ctype_digit($waktu)
            && abs(time() - (int) $waktu) <= (int) config('nesatech.signature_ttl', 300)
            && preg_match('/^[a-f0-9]{32}$/', $nonce)
            && preg_match('/^[a-f0-9]{64}$/', $sign)
            && ($alias === null || hash_equals($sign, strtolower((string) $alias)))
            && hash_equals(Kripto::signature($kunci, $waktu, $request->method(), $path, $nonce), $sign);

        if (!$valid) {
            return $this->tolak($request, 'Muat ulang halaman lalu coba lagi.');
        }
        if (!Cache::add('nesa-nonce:' . hash('sha256', $kunci . $nonce), 1, max(600, 2 * (int) config('nesatech.signature_ttl', 300) + 1))) {
            return $this->tolak($request, 'Permintaan ganda terdeteksi.');
        }

        foreach (self::FIELD_SANDI as $field) {
            if (!$request->has($field)) {
                continue;
            }
            $nilai = $request->input($field);
            if ($nilai === null) continue;
            if (!is_string($nilai)) return $this->tolak($request, 'Permintaan tidak valid.');
            if ($nilai === '') {
                continue;
            }
            $mentah = str_starts_with($nilai, 'enc:') ? base64_decode(substr($nilai, 4), true) : false;
            $polos = $mentah === false ? null : Kripto::aesDekripsi($mentah, $kunci);
            if ($polos === null) {
                return $this->tolak($request, 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
            }
            $request->merge([$field => $polos]);
        }

        $response = $next($request);

        // Form dikirim lewat fetch/AJAX (X-Nesa-Fetch, X-Requested-With, atau
        // Accept: application/json): kembalikan JSON rapi, BUKAN redirect yang
        // diikuti fetch menjadi HTML halaman penuh. Flash tetap di sesi agar
        // tampil setelah halaman tujuan dibuka.
        $mauJson = $request->hasHeader('X-Nesa-Fetch')
            || $request->expectsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
        if ($mauJson && $response instanceof RedirectResponse) {
            $pesan = $request->session()->get('pesan_sukses') ?? $request->session()->get('pesan_error');
            $json = response()->json([
                'status' => $request->session()->has('pesan_error') ? 'error' : 'ok',
                'message' => $pesan,
                'redirect' => $response->getTargetUrl(),
            ]);
            foreach ($response->headers->getCookies() as $cookie) {
                $json->headers->setCookie($cookie);
            }

            return $json;
        }

        return $response;
    }

    private function tolak(Request $request, string $pesan): Response
    {
        if ($request->hasHeader('X-Nesa-Fetch') || $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['status' => 'error', 'message' => $pesan], 403);
        }
        abort(403, $pesan);
    }
}
