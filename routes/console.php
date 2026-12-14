<?php

use App\Models\Pengguna;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('nesatech:admin {email} {--nama=Admin NESATECH}', function (string $email) {
    $email = strtolower(trim($email));
    $password = $this->secret('Kata sandi admin (12–72 karakter, huruf + angka)');
    $konfirmasi = $this->secret('Ulangi kata sandi');
    $v = Validator::make(
        ['email' => $email, 'password' => $password, 'password_confirmation' => $konfirmasi],
        ['email' => ['required', 'email', 'max:100', 'unique:pengguna,email'],
         'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/\d/']],
    );
    if ($v->fails()) {
        $this->error($v->errors()->first());

        return 1;
    }
    $admin = new Pengguna(['nama' => $this->option('nama'), 'email' => $email, 'password' => $password, 'role' => 'admin']);
    $admin->email_verified_at = now();
    $admin->save();
    $this->info('Akun admin dibuat. Masuk lewat /masuk.');

    return 0;
})->purpose('Buat akun admin NESATECH');


Artisan::command('nesatech:reset-admin {email}', function (string $email) {
    $admin = Pengguna::where('email', strtolower(trim($email)))->where('role','admin')->first();
    if (!$admin) { $this->error('Akun admin tidak ditemukan.'); return 1; }
    $password = $this->secret('Kata sandi baru');
    $konfirmasi = $this->secret('Ulangi kata sandi');
    $v = Validator::make(['password'=>$password,'password_confirmation'=>$konfirmasi], ['password'=>['required','string','min:12','max:72','confirmed','regex:/[A-Za-z]/','regex:/\d/']]);
    if ($v->fails()) { $this->error($v->errors()->first()); return 1; }
    $admin->forceFill(['password'=>$password,'remember_token'=>null])->save();
    $this->info('Kata sandi admin diperbarui.');
    return 0;
})->purpose('Reset kata sandi admin');

Artisan::command('nesatech:cek-db', function () {
    $db = \Illuminate\Support\Facades\DB::connection();
    if ($db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'nesatech_db') {
        $this->error('Koneksi tidak sesuai nesatech_db.'); return 1;
    }
    $actual = $db->selectOne('SELECT DATABASE() AS db');
    if ($actual->db !== 'nesatech_db') { $this->error('Database aktual tidak sesuai.'); return 1; }
    $this->info('Database aktif: nesatech_db'); return 0;
})->purpose('Periksa database sebelum update lokal');


Artisan::command('nesatech:cek-admin', function () {
    if ($this->call('nesatech:cek-db') !== 0) return 1;
    $skema = [
        'pengguna' => ['role','email_verified_at','foto_profil','otp_hash','otp_berakhir','otp_dikirim','otp_percobaan'],
        'pesanan' => ['status','sumber','created_at'],
        'undangan' => ['terbit','aktif_sampai'],
        'pembayaran' => ['status','bukti','diverifikasi_pada','tanggal_bayar','jumlah'],
        'log_login' => ['berhasil','created_at'],
        'rsvp' => ['status_kehadiran','jumlah_orang'],
    ];
    $kurang = [];
    foreach ($skema as $tabel => $kolom) {
        foreach ($kolom as $nama) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn($tabel, $nama)) $kurang[] = "$tabel.$nama";
        }
    }
    if ($kurang) {
        $this->error('Kolom belum tersedia: '.implode(', ', $kurang));
        $this->line('Periksa migration. Jangan gunakan migrate:fresh.');
        return 1;
    }
    $admin = Pengguna::where('role', 'admin')->count();
    $this->info('Kolom utama tersedia. Jumlah akun admin: '.$admin);
    if (!$admin) $this->warn('Belum ada akun admin. Gunakan nesatech:admin EMAIL.');
    return 0;
})->purpose('Diagnostik lokal admin tanpa mengubah data');
