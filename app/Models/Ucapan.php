<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ucapan extends Model
{
    protected $table = 'ucapan';
    protected $primaryKey = 'id_ucapan';
    public $timestamps = false;
    protected $fillable = ['id_undangan', 'id_tamu', 'nama_pengirim', 'isi_ucapan', 'tanggal_kirim'];
    protected $casts = ['tanggal_kirim' => 'datetime'];

    public function undangan() { return $this->belongsTo(Undangan::class, 'id_undangan'); }
}
