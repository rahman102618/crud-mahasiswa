<?php

namespace App\Models;

use App\Casts\Aes;
use Illuminate\Database\Eloquent\Model;

class Rekening extends Model
{
    protected $table = 'rekening';
    protected $primaryKey = 'id_rekening';
    public $timestamps = false;
    protected $fillable = ['id_undangan', 'nama_bank', 'nomor_rekening', 'atas_nama'];
    protected $casts = ['nomor_rekening' => Aes::class];

    public function undangan() { return $this->belongsTo(Undangan::class, 'id_undangan'); }
    public function amplop() { return $this->hasMany(AmplopDigital::class, 'id_rekening'); }
}
