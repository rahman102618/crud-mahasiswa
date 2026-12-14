<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $timestamps = false;
    protected $fillable = ['id_pesanan', 'metode', 'jumlah', 'tanggal_bayar', 'status', 'bukti', 'diverifikasi_oleh',
        'diverifikasi_pada', 'midtrans_order_id', 'midtrans_transaction_id', 'midtrans_status'];
    protected $casts = ['tanggal_bayar' => 'datetime', 'diverifikasi_pada' => 'datetime', 'jumlah' => 'integer'];

    public function pesanan() { return $this->belongsTo(Pesanan::class, 'id_pesanan'); }
    public function verifikator() { return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh'); }
}
