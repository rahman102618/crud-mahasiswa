<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Template;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Data contoh untuk presentasi dashboard (opsional):
 *   php artisan db:seed --class=DemoSeeder
 * Semua akun berakhiran @demo.nesatech.test, sandi: demo12345
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) { throw new \RuntimeException('DemoSeeder hanya untuk pengujian lokal.'); }
        $tema = Template::where('slug', 'selaras')->firstOrFail();
        $nama = ['Raka', 'Salsa', 'Bima', 'Nadia', 'Fikri', 'Ayu', 'Dimas', 'Putri', 'Gilang', 'Intan', 'Yoga', 'Laras'];

        foreach ($nama as $i => $n) {
            $user = Pengguna::firstOrCreate(['email' => Str::lower($n) . '@demo.nesatech.test'], [
                'nama' => $n . ' (demo)', 'password' => 'demo12345', 'role' => 'customer', 'no_hp' => '0812' . str_pad((string) ($i * 7919 % 99999999), 8, '0'),
            ]);
            if ($user->wasRecentlyCreated) $user->markEmailAsVerified();
            $waktu = Carbon::now()->subDays(28 - $i * 2)->setTime(9 + $i % 8, 15);
            $status = $i % 5 === 4 ? 'pending' : 'lunas';
            $p = Pesanan::firstOrCreate(['kode_pesanan' => 'NT-DEMO-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)], [
                'id_pengguna' => $user->getKey(), 'id_template' => $tema->getKey(), 'harga_normal' => $tema->harga,
                'diskon_persen' => $tema->diskon_persen, 'total_harga' => $tema->hargaAkhir(), 'status' => $status,
            ]);
            $p->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->saveQuietly();
            if ($status === 'lunas' && !$p->pembayaran()->exists()) {
                $p->pembayaran()->create(['metode' => $i % 2 ? 'qris' : 'transfer_bank', 'jumlah' => $p->total_harga, 'tanggal_bayar' => $waktu,
                    'status' => 'diterima', 'diverifikasi_pada' => $waktu->copy()->addHours(2)]);
            }
            if ($status === 'lunas' && !$p->undangan) {
                $u = $p->undangan()->create([
                    'slug' => Str::slug($n . '-pasangan') . '-' . Str::lower(Str::random(5)), 'judul_acara' => 'Resepsi Pernikahan',
                    'nama_pria' => $i % 2 ? $n : 'Arya', 'nama_wanita' => $i % 2 ? 'Rani' : $n, 'tanggal_acara' => now()->addDays(20 + $i)->toDateString(),
                    'jam_mulai' => '10:00', 'nama_tempat' => 'Gedung Serbaguna', 'alamat_tempat' => 'Surabaya', 'terbit' => $i % 3 !== 0,
                ]);
                foreach (['Om Budi', 'Tante Sri', 'Reza', 'Mila'] as $j => $t) {
                    $tamu = $u->tamu()->create(['nama_tamu' => $t, 'kode_akses' => Str::random(32), 'dibuka_pada' => $j < 3 ? now()->subHours($j + $i) : null]);
                    if ($j < 2) {
                        $tamu->rsvp()->create(['status_kehadiran' => ['hadir', 'ragu', 'tidak_hadir'][($i + $j) % 3], 'jumlah_orang' => 2, 'tanggal_konfirmasi' => now()->subHours($j)]);
                    }
                }
            }
        }
    }
}
