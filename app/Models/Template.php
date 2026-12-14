<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel `template`. Status: aktif (bisa dipesan), segera (coming soon), draft (tersembunyi). */
class Template extends Model
{
    protected $table = 'template';
    protected $primaryKey = 'id_template';
    protected $fillable = ['id_kategori', 'nama_template', 'slug', 'tema', 'gaya', 'warna', 'harga',
        'diskon_persen', 'foto_url', 'deskripsi', 'status', 'urutan'];
    protected $casts = ['harga' => 'integer', 'diskon_persen' => 'integer', 'urutan' => 'integer'];

    public const STATUS = ['aktif' => 'Aktif', 'segera' => 'Segera hadir', 'draft' => 'Draft'];

    public function kategori() { return $this->belongsTo(Kategori::class, 'id_kategori'); }
    public function pesanan() { return $this->hasMany(Pesanan::class, 'id_template'); }

    public function review()
    {
        return $this->hasManyThrough(Review::class, Pesanan::class, 'id_template', 'id_pesanan')
            ->where('review.tampil', true)->where('pesanan.status', 'lunas');
    }

    public function scopeAktif($q) { return $q->where('status', 'aktif'); }
    public function scopeTampil($q) { return $q->whereIn('status', ['aktif', 'segera'])->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")->orderBy('urutan'); }

    public function hargaAkhir(): int
    {
        return (int) (round($this->harga * (100 - $this->diskon_persen) / 100 / 100) * 100);
    }

    public function temaAktif(): string
    {
        return array_key_exists($this->tema ?? '', config('nesatech.tema')) ? $this->tema : 'selaras';
    }

    public function getRouteKeyName(): string { return 'slug'; }
}
