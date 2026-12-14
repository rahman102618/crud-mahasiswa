<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    protected $fillable = ['kode_pesanan', 'id_pengguna', 'id_template', 'harga_normal', 'diskon_persen',
        'total_harga', 'sumber', 'status', 'catatan'];
    protected $casts = ['harga_normal' => 'integer', 'total_harga' => 'integer', 'diskon_persen' => 'integer'];

    public const STATUS = ['pending', 'lunas', 'dibatalkan'];

    public function pengguna() { return $this->belongsTo(Pengguna::class, 'id_pengguna'); }
    public function template() { return $this->belongsTo(Template::class, 'id_template'); }
    public function pembayaran() { return $this->hasMany(Pembayaran::class, 'id_pesanan'); }
    public function undangan() { return $this->hasOne(Undangan::class, 'id_pesanan'); }
    public function review() { return $this->hasOne(Review::class, 'id_pesanan'); }
    public function klaim() { return $this->hasOne(KlaimGratis::class, 'id_pesanan'); }

    public function bisaDibatalkan(): bool
    {
        if ($this->status !== 'pending') return false;
        $terkunci = $this->relationLoaded('pembayaran')
            ? $this->pembayaran->contains(fn ($b) => in_array($b->status, ['menunggu', 'diterima'], true))
            : $this->pembayaran()->whereIn('status', ['menunggu', 'diterima'])->exists();
        return !$terkunci;
    }

    public static function kodeBaru(string $awalan = 'NT'): string
    {
        return $awalan . '-' . now()->format('ymd') . '-' . Str::upper(Str::random(6));
    }

    public function getRouteKeyName(): string { return 'kode_pesanan'; }
}
