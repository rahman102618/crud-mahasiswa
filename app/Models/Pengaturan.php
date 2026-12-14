<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Tabel `pengaturan` (key-value) — diubah dari Admin › Pengaturan. */
class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $primaryKey = 'kunci';
    protected $keyType = 'string';
    public $incrementing = false;
    public const CREATED_AT = null;
    protected $fillable = ['kunci', 'nilai'];

    public static function semua(): array
    {
        return Cache::rememberForever('nesa-pengaturan', function () {
            try {
                $db = static::query()->pluck('nilai', 'kunci')->all();
            } catch (\Throwable) {
                $db = [];
            }

            return array_merge(config('nesatech.awal'), array_filter($db, fn ($v) => $v !== null));
        });
    }

    public static function nilai(string $kunci, mixed $bawaan = null): mixed
    {
        return static::semua()[$kunci] ?? $bawaan;
    }

    public static function simpan(array $data): void
    {
        foreach ($data as $kunci => $nilai) {
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }
        Cache::forget('nesa-pengaturan');
    }

    public static function waLink(string $pesan = 'Halo NESATECH, saya mau tanya soal undangan digital.'): string
    {
        return 'https://wa.me/' . preg_replace('/\D/', '', (string) static::nilai('whatsapp')) . '?text=' . rawurlencode($pesan);
    }

    public static function waTampil(): string
    {
        $n = preg_replace('/\D/', '', (string) static::nilai('whatsapp'));
        // 6281554181821 -> +62 815-5418-1821
        return preg_match('/^62(\d{3})(\d{4})(\d+)$/', $n, $m) ? "+62 {$m[1]}-{$m[2]}-{$m[3]}" : '+' . $n;
    }
}
