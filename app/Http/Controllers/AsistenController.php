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
            . 'Alur: daftar, pilih tema, bayar, admin verifikasi, isi undangan, tambah tamu, bagikan tautan. WhatsApp admin: ' . Pengaturan::waTampil() . '.';
    }

    private function jawabLokal(string $tanya): string
    {
        $t = Str::lower($tanya);
        $aktif = Template::aktif()->orderBy('urutan')->first();
        $harga = $aktif ? 'Rp' . number_format($aktif->hargaAkhir(), 0, ',', '.') : '-';

        return match (true) {
            Str::contains($t, ['gratis', 'unesa', 'klaim', 'free', 'mahasiswa']) => 'Akun @' . Pengaturan::nilai('klaim_domain') . ' bisa klaim 1 undangan gratis. Daftar atau masuk dengan Google, verifikasi email, lalu tekan "Klaim gratis" di beranda.',
            Str::contains($t, ['harga', 'berapa', 'biaya', 'diskon', 'promo']) => "Tema {$aktif?->nama_template} sekarang {$harga} (diskon {$aktif?->diskon_persen}%). Tema lain segera hadir.",
            Str::contains($t, ['bayar', 'transfer', 'qris', 'midtrans']) => 'Setelah pesan, buka detail pesanan lalu bayar via Midtrans atau unggah bukti transfer. Admin memverifikasi, lalu editor undangan terbuka.',
            Str::contains($t, ['tamu', 'rsvp', 'link', 'tautan', 'bagikan']) => 'Di editor, tambahkan nama tamu. Tiap tamu dapat tautan pribadi berisi namanya, lengkap dengan RSVP dan ucapan.',
            Str::contains($t, ['admin', 'cs', 'kontak', 'wa', 'whatsapp', 'hubungi']) => 'Chat admin lewat tombol WhatsApp hijau di pojok kanan bawah (' . Pengaturan::waTampil() . ').',
            Str::contains($t, ['tema', 'desain', 'template']) => "Saat ini tersedia tema {$aktif?->nama_template}. Tema lain berstatus segera hadir.",
            default => 'Aku bisa bantu soal harga, cara pesan, pembayaran, tamu & RSVP, atau klaim gratis mahasiswa UNESA. Mau tanya yang mana?',
        };
    }
}
