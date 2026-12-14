<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KlaimGratis extends Model
{
    protected $table = 'klaim_gratis';
    protected $primaryKey = 'id_klaim';
    public $timestamps = false;
    protected $fillable = ['id_pengguna', 'id_pesanan', 'email', 'metode_verifikasi', 'diklaim_pada'];
    protected $casts = ['diklaim_pada' => 'datetime'];

    public function pengguna() { return $this->belongsTo(Pengguna::class, 'id_pengguna'); }
    public function pesanan() { return $this->belongsTo(Pesanan::class, 'id_pesanan'); }
}
