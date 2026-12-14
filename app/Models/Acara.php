<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Acara extends Model
{
    protected $table = 'acara';
    protected $primaryKey = 'id_acara';
    protected $fillable = ['nama_acara','tanggal','jam_mulai','jam_selesai','lokasi','alamat','link_maps'];
    protected $casts = ['tanggal'=>'date'];
}
