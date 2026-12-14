<?php

namespace App\Casts;

use App\Support\Kripto;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/** Kolom terenkripsi AES-256-GCM saat disimpan, terbaca biasa di aplikasi. */
class Aes implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return Kripto::dekripsi($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return Kripto::enkripsi($value === null ? null : (string) $value);
    }
}
