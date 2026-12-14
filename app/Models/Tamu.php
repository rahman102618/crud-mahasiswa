<?php

namespace App\Models;

use App\Casts\Aes;
use Illuminate\Database\Eloquent\Model;

class Tamu extends Model
{
    protected $table = 'tamu';
    protected $primaryKey = 'id_tamu';
    public $timestamps = false;
    protected $fillable = ['id_undangan', 'nama_tamu', 'no_hp', 'kode_akses', 'dibuka_pada'];
    protected $casts = ['no_hp' => Aes::class, 'dibuka_pada' => 'datetime', 'terkirim_pada' => 'datetime'];

    public function undangan() { return $this->belongsTo(Undangan::class, 'id_undangan'); }
    public function rsvp() { return $this->hasOne(Rsvp::class, 'id_tamu'); }
}
