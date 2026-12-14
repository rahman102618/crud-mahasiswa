<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;

/** Bungkus email dan token broker dalam payload terenkripsi yang aman untuk segmen URL. */
final class TautanReset
{
    public static function buat(string $email, string $token): string
    {
        $payload = Crypt::encryptString(json_encode(['email' => $email, 'token' => $token], JSON_THROW_ON_ERROR));
        return rtrim(strtr($payload, '+/', '-_'), '=');
    }

    public static function baca(string $kode): ?array
    {
        if (strlen($kode) > 2048 || !preg_match('/^[A-Za-z0-9_-]+$/D', $kode)) return null;
        try {
            $payload = json_decode(Crypt::decryptString(strtr($kode, '-_', '+/')), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($payload) || !is_string($payload['email'] ?? null) || !is_string($payload['token'] ?? null)) return null;
            if (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL) || strlen($payload['email']) > 100 || strlen($payload['token']) > 160 || $payload['token'] === '') return null;
            return ['email' => $payload['email'], 'token' => $payload['token']];
        } catch (\Illuminate\Contracts\Encryption\DecryptException | \JsonException $e) {
            return null;
        }
    }
}
