<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rsvp extends Model
{
    protected $table = 'rsvp';
    protected $primaryKey = 'id_rsvp';
    public $timestamps = false;
    protected $fillable = ['id_tamu', 'status_kehadiran', 'jumlah_orang', 'tanggal_konfirmasi'];
    protected $casts = ['tanggal_konfirmasi' => 'datetime'];

    public const LABEL = ['hadir' => 'Hadir', 'tidak_hadir' => 'Tidak hadir', 'ragu' => 'Belum pasti'];

    public function tamu() { return $this->belongsTo(Tamu::class, 'id_tamu'); }
}
