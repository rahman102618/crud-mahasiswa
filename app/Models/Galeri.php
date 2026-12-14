<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Galeri extends Model
{
    protected $table = 'galeri';
    protected $primaryKey = 'id_galeri';
    public $timestamps = false;
    protected $fillable = ['id_undangan', 'url_foto', 'keterangan', 'urutan'];

    public function undangan() { return $this->belongsTo(Undangan::class, 'id_undangan'); }
}
