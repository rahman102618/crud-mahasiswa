<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Pengaturan;
use App\Models\Template;
use Illuminate\Database\Seeder;

/** Data awal: kategori, 1 tema aktif + tema "segera hadir", pengaturan situs. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $nikah = Kategori::firstOrCreate(['nama_kategori' => 'Pernikahan'], ['deskripsi' => 'Akad & resepsi']);
        Kategori::firstOrCreate(['nama_kategori' => 'Lamaran'], ['deskripsi' => 'Acara lamaran']);
        Kategori::firstOrCreate(['nama_kategori' => 'Tasyakuran'], ['deskripsi' => 'Syukuran keluarga']);

        $tema = [
            // nama, slug, status, gaya, warna, harga, urutan, deskripsi
            ['Selaras', 'selaras', 'aktif', 'elegan', 'sage', 150000, 1, 'Hijau hutan dan krem dengan rangkaian bunga ivory. Sampul nama tamu, hitung mundur, RSVP, galeri, dan amplop digital.'],
            ['Langit', 'langit', 'segera', 'modern', 'navy', 150000, 2, 'Biru malam dengan aksen garis tipis.'],
            ['Sore', 'sore', 'segera', 'romantis', 'blush', 150000, 3, 'Merah muda senja yang lembut.'],
            ['Kenanga', 'kenanga', 'segera', 'elegan', 'beige', 175000, 4, 'Krem hangat bernuansa tradisional.'],
            ['Arunika', 'arunika', 'segera', 'modern', 'sage', 175000, 5, 'Hijau pagi yang segar dan minimalis.'],
        ];
        foreach ($tema as [$nama, $slug, $status, $gaya, $warna, $harga, $urutan, $desk]) {
            Template::updateOrCreate(['slug' => $slug], [
                'id_kategori' => $nikah->getKey(), 'nama_template' => $nama, 'tema' => 'selaras', 'gaya' => $gaya, 'warna' => $warna,
                'harga' => $harga, 'diskon_persen' => 37, 'status' => $status, 'urutan' => $urutan, 'deskripsi' => $desk,
            ]);
        }

        foreach (config('nesatech.awal') as $kunci => $nilai) {
            Pengaturan::firstOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }
        \Illuminate\Support\Facades\Cache::forget('nesa-pengaturan');
    }
}
