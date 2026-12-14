<?php

namespace App\Support;

use RuntimeException;

/**
 * Keamanan NESATECH berbasis kunci induk NESATECH_KEY.
 *
 *  - Kunci induk tidak pernah dikirim ke browser.
 *  - AES-256-GCM  : data sensitif di database (no HP, nomor rekening).
 *  - Kunci sesi   : acak 256 bit, disimpan dalam sesi server, diperbarui saat token CSRF berubah,
 *                   dipakai untuk mengenkripsi sandi sebelum dikirim (AES-GCM)
 *                   dan menandatangani header permintaan (HMAC-SHA256).
 *  - Sandi        : setelah didekripsi, disimpan sebagai hash bcrypt (cast 'hashed').
 */
class Kripto
{
    private const AWALAN = 'v1:';

    public static function kunciInduk(): string
    {
        $kunci = (string) config('nesatech.kunci');
        if ($kunci === '') {
            throw new RuntimeException('NESATECH_KEY belum diisi.');
        }

        return $kunci;
    }

    /** Kunci AES-256 (32 byte) untuk data tersimpan. */
    private static function kunciData(): string
    {
        return hash_hmac('sha256', 'data-at-rest', self::kunciInduk(), true);
    }

    /** Kunci acak per sesi (32 byte), diperbarui saat token CSRF berubah. */
    public static function kunciSesi(string $tokenSesi): string
    {
        $sesi = session();
        $nilai = $sesi->get('nesa_request_key');
        if (!is_array($nilai) || ($nilai['csrf'] ?? null) !== $tokenSesi || !is_string($nilai['key'] ?? null)) {
            $nilai = ['csrf' => $tokenSesi, 'key' => base64_encode(random_bytes(32))];
            $sesi->put('nesa_request_key', $nilai);
        }
        return base64_decode($nilai['key'], true);
    }

    public static function enkripsi(?string $teks): ?string
    {
        if ($teks === null || $teks === '') {
            return $teks;
        }

        return self::AWALAN . base64_encode(self::aesEnkripsi($teks, self::kunciData()));
    }

    public static function dekripsi(?string $sandi): ?string
    {
        if ($sandi === null || $sandi === '' || !str_starts_with($sandi, self::AWALAN)) {
            return $sandi;
        }
        $mentah = base64_decode(substr($sandi, strlen(self::AWALAN)), true);

        return $mentah === false ? null : self::aesDekripsi($mentah, self::kunciData());
    }

    /** Format biner: IV(12) | ciphertext | tag(16) — sama dengan WebCrypto AES-GCM. */
    public static function aesEnkripsi(string $teks, string $kunci): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($teks, 'aes-256-gcm', $kunci, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ct === false) {
            throw new RuntimeException('Enkripsi gagal.');
        }

        return $iv . $ct . $tag;
    }

    public static function aesDekripsi(string $mentah, string $kunci): ?string
    {
        if (strlen($mentah) < 29) {
            return null;
        }
        $iv = substr($mentah, 0, 12);
        $tag = substr($mentah, -16);
        $ct = substr($mentah, 12, -16);
        $hasil = openssl_decrypt($ct, 'aes-256-gcm', $kunci, OPENSSL_RAW_DATA, $iv, $tag);

        return $hasil === false ? null : $hasil;
    }

    /** Signature header: HMAC-SHA256(kunci sesi, "waktu|METHOD|/path?query|nonce") dalam hex. */
    public static function signature(string $kunciSesi, string $waktu, string $method, string $path, string $nonce): string
    {
        return hash_hmac('sha256', $waktu . '|' . strtoupper($method) . '|' . $path . '|' . $nonce, $kunciSesi);
    }
}
