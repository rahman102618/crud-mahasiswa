<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Undangan extends Model
{
    protected $table = 'undangan';
    protected $primaryKey = 'id_undangan';
    protected $fillable = ['id_pesanan', 'slug', 'judul_acara', 'nama_pria', 'nama_wanita', 'ortu_pria', 'ortu_wanita',
        'kutipan', 'tanggal_acara', 'jam_mulai', 'jam_selesai', 'nama_tempat', 'alamat_tempat', 'link_maps', 'terbit'];
    protected $casts = ['tanggal_acara' => 'date', 'terbit' => 'boolean', 'aktif_sampai' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (Undangan $u) {
            if ($u->terbit && !$u->aktif_sampai) $u->aktif_sampai = now()->addYearNoOverflow();
        });
    }

    public function aktifPublik(): bool
    {
        return $this->terbit && (!$this->aktif_sampai || $this->aktif_sampai->isFuture());
    }

    public function pesanan() { return $this->belongsTo(Pesanan::class, 'id_pesanan'); }
    public function tamu() { return $this->hasMany(Tamu::class, 'id_undangan'); }
    public function ucapan() { return $this->hasMany(Ucapan::class, 'id_undangan'); }
    public function rekening() { return $this->hasMany(Rekening::class, 'id_undangan'); }
    public function galeri() { return $this->hasMany(Galeri::class, 'id_undangan')->orderBy('urutan'); }

    public function acara() { return $this->hasMany(Acara::class, 'id_undangan')->orderBy('tanggal')->orderBy('jam_mulai'); }

    public function pasangan(): string { return $this->nama_pria . ' & ' . $this->nama_wanita; }

    public function getRouteKeyName(): string { return 'slug'; }
}
