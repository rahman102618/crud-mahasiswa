<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'review';
    protected $primaryKey = 'id_review';
    protected $fillable = ['id_pesanan', 'rating', 'komentar', 'tampil'];
    protected $casts = ['tampil' => 'boolean', 'rating' => 'integer'];

    public function pesanan() { return $this->belongsTo(Pesanan::class, 'id_pesanan'); }
}
