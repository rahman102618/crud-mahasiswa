<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LogLogin extends Model
{
    protected $table = 'log_login';
    protected $primaryKey = 'id_log';
    public const UPDATED_AT = null;
    protected $fillable = ['id_pengguna', 'email', 'berhasil', 'metode', 'ip', 'user_agent'];
    protected $casts = ['berhasil' => 'boolean'];

    public function pengguna() { return $this->belongsTo(Pengguna::class, 'id_pengguna'); }

    public static function catat(Request $request, string $email, bool $berhasil, string $metode, ?Pengguna $user = null): void
    {
        static::create([
            'id_pengguna' => $user?->getKey(),
            'email' => Str::limit(Str::lower($email), 100, ''),
            'berhasil' => $berhasil,
            'metode' => $metode,
            'ip' => (string) $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
        if ($berhasil && $user) {
            $user->forceFill(['login_terakhir' => now()])->saveQuietly();
        }
    }
}
