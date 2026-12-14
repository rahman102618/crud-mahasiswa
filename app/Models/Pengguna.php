<?php

namespace App\Models;

use App\Casts\Aes;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/** Tabel `pengguna`. Sandi = bcrypt, no_hp = AES-256-GCM. */
class Pengguna extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    protected $fillable = ['nama', 'email', 'password', 'no_hp', 'role'];
    protected $hidden = ['password', 'remember_token', 'google_id', 'otp_hash', 'otp_berakhir', 'otp_dikirim', 'otp_percobaan'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'no_hp' => Aes::class,
            'email_verified_at' => 'datetime',
            'login_terakhir' => 'datetime',
            'otp_berakhir' => 'datetime',
            'otp_dikirim' => 'datetime',
            'otp_percobaan' => 'integer',
        ];
    }

    public function pesanan() { return $this->hasMany(Pesanan::class, 'id_pengguna'); }
    public function klaim() { return $this->hasOne(KlaimGratis::class, 'id_pengguna'); }

    public function isAdmin(): bool { return $this->role === 'admin'; }

    public function emailUnesa(): bool
    {
        return Str::endsWith(Str::lower($this->email), '@' . Pengaturan::nilai('klaim_domain'));
    }

    /** Email terbukti milik pengguna: lewat Google atau tautan verifikasi. */
    public function emailTerverifikasi(): bool
    {
        return $this->google_id !== null || $this->email_verified_at !== null;
    }

    public function inisial(): string
    {
        return Str::upper(Str::substr(trim($this->nama), 0, 1) ?: 'N');
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }
}
