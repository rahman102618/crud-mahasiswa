<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Tombol AI di pojok kanan bawah. Pakai Gemini bila API key diisi, selain itu jawaban cepat lokal. */
class AsistenController extends Controller
{
    public function tanya(Request $request)
    {
        $tanya = $request->validate(['pertanyaan' => ['required', 'string', 'max:350']])['pertanyaan'];
        $konteks = $this->konteks();

        if ($key = config('nesatech.gemini_key')) {
            try {
                $hasil = Http::withHeaders(['x-goog-api-key' => $key])->timeout(12)
                    ->post('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(config('nesatech.gemini_model')) . ':generateContent', [
                        'system_instruction' => ['parts' => [['text' => 'Kamu asisten toko NESATECH (undangan pernikahan digital). '
                            . 'Jawab singkat (maks 3 kalimat), bahasa Indonesia santai-sopan. Jangan mengarang harga. '
                            . 'Jangan minta data pribadi. Data toko: ' . $konteks]]],
                        'contents' => [['parts' => [['text' => $tanya]]]],
                        'generationConfig' => ['maxOutputTokens' => 250],
                    ]);
                $jawab = $hasil->successful() ? $hasil->json('candidates.0.content.parts.0.text') : null;
                if (is_string($jawab) && $jawab !== '') {
                    return response()->json(['jawaban' => $jawab]);
                }
            } catch (\Illuminate\Http\Client\ConnectionException) {
                // lanjut ke jawaban lokal
            }
        }

        return response()->json(['jawaban' => $this->jawabLokal($tanya)]);
    }

    private function konteks(): string
    {
        $tema = Template::tampil()->get()->map(fn ($t) => $t->status === 'aktif'
            ? "{$t->nama_template} Rp" . number_format($t->hargaAkhir(), 0, ',', '.') . " (diskon {$t->diskon_persen}% dari Rp" . number_format($t->harga, 0, ',', '.') . ')'
            : "{$t->nama_template} (segera hadir)")->join('; ');

        return "Tema: {$tema}. Mahasiswa dengan email @" . Pengaturan::nilai('klaim_domain') . ' bisa klaim 1 undangan gratis setelah email terverifikasi (daftar biasa atau Google). '
            . 'Alur: daftar, pilih tema, bayar via Midtrans (status terkonfirmasi otomatis, tanpa verifikasi admin), isi undangan, tambah tamu, bagikan tautan. WhatsApp admin: ' . Pengaturan::waTampil() . '.';
    }

    private function jawabLokal(string $tanya): string
    {
        $t = Str::lower($tanya);
        $temaAktif = Template::aktif()->orderBy('urutan')->get();
        $jumlah = $temaAktif->count();
        $hargaMin = $jumlah ? 'Rp' . number_format($temaAktif->min(fn ($x) => $x->hargaAkhir()), 0, ',', '.') : '-';
        $hargaMax = $jumlah ? 'Rp' . number_format($temaAktif->max(fn ($x) => $x->hargaAkhir()), 0, ',', '.') : '-';
        $contoh = $temaAktif->take(3)->pluck('nama_template')->join(', ');

        return match (true) {
            Str::contains($t, ['gratis', 'unesa', 'klaim', 'free', 'mahasiswa']) => 'Akun @' . Pengaturan::nilai('klaim_domain') . ' bisa klaim 1 undangan gratis. Daftar atau masuk dengan Google, verifikasi email, lalu tekan "Klaim gratis" di beranda.',
            Str::contains($t, ['harga', 'berapa', 'biaya', 'diskon', 'promo']) => "Ada {$jumlah} tema aktif, harga {$hargaMin}–{$hargaMax} setelah diskon. Lihat katalog di menu Tema untuk harga tiap tema.",
            Str::contains($t, ['bayar', 'transfer', 'qris', 'midtrans']) => 'Setelah pesan, buka detail pesanan lalu bayar via Midtrans (QRIS, VA bank, GoPay). Status terkonfirmasi otomatis, lalu editor undangan langsung terbuka.',
            Str::contains($t, ['tamu', 'rsvp', 'link', 'tautan', 'bagikan']) => 'Di editor, tambahkan nama tamu. Tiap tamu dapat tautan pribadi berisi namanya, lengkap dengan RSVP dan ucapan.',
            Str::contains($t, ['admin', 'kontak', 'whatsapp', 'hubungi']) => 'Chat admin lewat tombol WhatsApp hijau di pojok kanan bawah (' . Pengaturan::waTampil() . ').',
            Str::contains($t, ['pesan', 'cara', 'order', 'beli']) => 'Caranya: daftar/masuk, pilih tema di katalog, tekan Pesan, bayar via Midtrans, lalu isi undangan di editor dan bagikan tautannya ke tamu.',
            Str::contains($t, ['tema', 'desain', 'template']) => "Ada {$jumlah} tema aktif, misalnya {$contoh}. Lihat semuanya di menu Tema, tiap tema bisa dibuka contoh undangannya.",
            default => 'Aku bisa bantu soal harga, cara pesan, pembayaran, tamu & RSVP, atau klaim gratis mahasiswa UNESA. Mau tanya yang mana?',
        };
    }
}
