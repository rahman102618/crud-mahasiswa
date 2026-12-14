<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmplopDigital extends Model
{
    protected $table = 'amplop_digital';
    protected $primaryKey = 'id_amplop';
    public $timestamps = false;
    protected $fillable = ['id_rekening', 'id_tamu', 'nama_pengirim', 'nominal', 'pesan', 'tanggal_kirim'];
    protected $casts = ['tanggal_kirim' => 'datetime', 'nominal' => 'integer'];

    public function rekening() { return $this->belongsTo(Rekening::class, 'id_rekening'); }
}
