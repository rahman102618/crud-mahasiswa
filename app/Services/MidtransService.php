<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MidtransService — pembayaran via Midtrans Snap + webhook.
 * Diadaptasi dari proyek nesatech-marketplace.
 *
 * Aturan yang dipakai di seluruh aplikasi (jangan dilanggar):
 * 1. Pesanan dianggap LUNAS hanya bila transaction_status = "settlement"
 *    dari webhook Midtrans yang signature-nya terverifikasi, ATAU dari
 *    pengecekan ulang via GET Status API.
 * 2. Jangan pernah menandai lunas dari callback browser / Snap saja —
 *    redirect browser bisa dipalsukan.
 * 3. Pemrosesan webhook harus idempotent berdasarkan order_id, karena
 *    Midtrans bisa mengirim notifikasi yang sama lebih dari sekali.
 * 4. Server Key hanya dipakai di server, tidak pernah dikirim ke browser.
 */
class MidtransService
{
    public function configured(): bool
    {
        return (string) config('midtrans.server_key', '') !== ''
            && (string) config('midtrans.client_key', '') !== '';
    }

    /**
     * Buat (atau pakai ulang) record pembayaran Midtrans untuk satu pesanan,
     * lalu minta Snap token ke Midtrans.
     * Mengembalikan array [pembayaran, token] atau null kalau Midtrans
     * belum dikonfigurasi / pesanan tidak bisa dibayar.
     */
    public function buatTokenUntukPesanan(Pesanan $pesanan): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        // Reservasi pembayaran dikunci bersama pesanan, sama seperti bukti manual dan pembatalan.
        // Panggilan jaringan dilakukan setelah transaksi database selesai.
        $reservasi = DB::transaction(function () use ($pesanan) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
            if ($pesanan->status !== 'pending' || $pesanan->pembayaran()->where('status', 'diterima')->exists()
                || $pesanan->pembayaran()->where('status', 'menunggu')->where('metode', '!=', 'midtrans')->exists()) {
                return null;
            }
            $bayar = $pesanan->pembayaran()->where('metode', 'midtrans')->where('status', 'menunggu')->latest('id_pembayaran')->first();
            if (!$bayar) {
                $percobaan = $pesanan->pembayaran()->where('metode', 'midtrans')->count() + 1;
                $orderId = $percobaan === 1 ? $pesanan->kode_pesanan : $pesanan->kode_pesanan . '-' . $percobaan;
                $bayar = $pesanan->pembayaran()->create([
                    'metode' => 'midtrans', 'jumlah' => $pesanan->total_harga,
                    'tanggal_bayar' => now(), 'status' => 'menunggu', 'midtrans_order_id' => $orderId,
                ]);
            }
            return [$pesanan, $bayar];
        });
        if (!$reservasi) return null;
        [$pesanan, $bayar] = $reservasi;
        $pesanan->loadMissing(['template', 'pengguna']);

        \Midtrans\Config::$serverKey = (string) config('midtrans.server_key');
        \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        $params = [
            'transaction_details' => [
                'order_id' => $bayar->midtrans_order_id,
                'gross_amount' => (int) $pesanan->total_harga,
            ],
            'item_details' => [[
                'id' => 'template-' . $pesanan->template->id_template,
                'price' => (int) $pesanan->total_harga,
                'quantity' => 1,
                'name' => 'Template Undangan: ' . $pesanan->template->nama_template,
            ]],
            'customer_details' => [
                'first_name' => $pesanan->pengguna->nama,
                'email' => $pesanan->pengguna->email,
            ],
            'callbacks' => [
                // Setelah bayar sukses di popup, customer kembali ke detail pesanan.
                'finish' => route('pesanan.show', $pesanan),
            ],
        ];

        try {
            $token = \Midtrans\Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            Log::warning('Midtrans getSnapToken gagal', [
                'order_id' => $bayar->midtrans_order_id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        return [$bayar, $token];
    }

    /**
     * Verifikasi signature webhook Midtrans.
     * Rumus resmi: SHA512(order_id + status_code + gross_amount + kunci)
     * dengan gross_amount persis seperti yang dikirim Midtrans (string).
     * Kunci yang dipakai: Signature Secret dari dashboard (kalau diisi),
     * kalau tidak ada memakai Server Key. Keduanya rahasia milik merchant,
     * jadi menerima salah satunya tetap aman.
     */
    public function verifySignature(array $data): bool
    {
        $signature = (string) ($data['signature_key'] ?? '');
        if ($signature === '') {
            return false;
        }

        $dasar = (string) ($data['order_id'] ?? '')
            . (string) ($data['status_code'] ?? '')
            . (string) ($data['gross_amount'] ?? '');

        $kunci = [];
        $secret = (string) config('midtrans.signature_key', '');
        if ($secret !== '') {
            $kunci[] = $secret;
        }
        $serverKey = (string) config('midtrans.server_key', '');
        if ($serverKey !== '' && $serverKey !== $secret) {
            $kunci[] = $serverKey;
        }

        foreach ($kunci as $k) {
            if (hash_equals($signature, hash('sha512', $dasar . $k))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek ulang status transaksi langsung ke API Midtrans
     * (cadangan kalau webhook telat / ragu).
     * Mengembalikan array status atau null kalau gagal.
     */
    public function checkStatus(string $orderId): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            $res = Http::withBasicAuth((string) config('midtrans.server_key'), '')
                ->timeout(15)
                ->get((string) config('midtrans.api_url') . '/v2/' . $orderId . '/status');

            if (! $res->successful()) {
                return null;
            }

            return $res->json();
        } catch (\Throwable $e) {
            Log::warning('Midtrans checkStatus gagal', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Proses satu notifikasi webhook Midtrans (array JSON dari body request).
     * Idempotent: kalau pesanan sudah lunas, langsung return true tanpa
     * mengubah apa pun. Mengembalikan true bila notifikasi valid & diproses.
     */
    public function handleNotification(array $data): bool
    {
        $orderId = (string) ($data['order_id'] ?? '');
        if ($orderId === '') {
            Log::warning('Webhook Midtrans tanpa order_id', $data);

            return false;
        }

        if (! $this->verifySignature($data)) {
            Log::warning('Webhook Midtrans signature tidak cocok', ['order_id' => $orderId]);

            return false;
        }

        $bayar = Pembayaran::where('midtrans_order_id', $orderId)->first();
        if (! $bayar) {
            Log::warning('Webhook Midtrans untuk order yang tidak ada', ['order_id' => $orderId]);

            return false;
        }

        $pesanan = $bayar->pesanan;
        if (! $pesanan) {
            return false;
        }

        // Idempotent: sudah lunas = tidak ada yang perlu dilakukan lagi.
        if ($pesanan->status === 'lunas') {
            return true;
        }

        $status = (string) ($data['transaction_status'] ?? '');

        return DB::transaction(function () use ($bayar, $pesanan, $data, $status) {
            // Kunci baris supaya webhook ganda tidak balapan.
            $pesanan = Pesanan::where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->first();
            $bayar = Pembayaran::where('id_pembayaran', $bayar->id_pembayaran)->lockForUpdate()->first();

            if ($pesanan->status === 'lunas') {
                return true;
            }

            $lunas = $status === 'settlement'
                || ($status === 'capture' && ($data['fraud_status'] ?? 'accept') === 'accept');
            if ($lunas) {
                $bayar->update([
                    'status' => 'diterima',
                    'midtrans_transaction_id' => (string) ($data['transaction_id'] ?? $bayar->midtrans_transaction_id),
                    'midtrans_status' => $status,
                    'diverifikasi_pada' => now(),
                ]);
                $pesanan->update(['status' => 'lunas']);

                return true;
            }

            if (in_array($status, ['expire', 'cancel', 'deny'], true)) {
                $bayar->update([
                    'status' => 'ditolak',
                    'midtrans_transaction_id' => (string) ($data['transaction_id'] ?? $bayar->midtrans_transaction_id),
                    'midtrans_status' => $status,
                    'diverifikasi_pada' => now(),
                ]);

                return true;
            }

            // Status lain (pending, authorize, capture, dll): simpan statusnya saja.
            $bayar->update([
                'midtrans_transaction_id' => (string) ($data['transaction_id'] ?? $bayar->midtrans_transaction_id),
                'midtrans_status' => $status,
            ]);

            return true;
        });
    }

    /**
     * Sinkronkan status pesanan dari GET Status API Midtrans.
     * Dipakai setelah Snap onSuccess/onPending dan saat halaman pesanan
     * dibuka, supaya alur tidak bergantung webhook yang bisa telat/tidak
     * sampai. Mengembalikan status pesanan terbaru.
     */
    public function sinkronStatus(Pesanan $pesanan): string
    {
        if ($pesanan->status === 'lunas') {
            return 'lunas';
        }
        $bayar = $pesanan->pembayaran()->where('metode', 'midtrans')
            ->whereNotNull('midtrans_order_id')->latest('id_pembayaran')->first();
        if (! $bayar) {
            return $pesanan->status;
        }
        // Polling browser tiap 5 detik: batasi panggilan ke Midtrans maks 1x/3 detik per pesanan.
        if (! Cache::add('midtrans-cek-' . $pesanan->getKey(), 1, 3)) {
            return $pesanan->fresh()->status;
        }
        $data = $this->checkStatus($bayar->midtrans_order_id);
        if (! $data || empty($data['transaction_status'])) {
            return $pesanan->status;
        }
        // Data dari Status API dipercaya (koneksi server-ke-server pakai
        // Server Key); tandatangani ulang supaya memakai jalur proses
        // yang sama persis dengan webhook.
        $data['signature_key'] = hash('sha512',
            (string) ($data['order_id'] ?? $bayar->midtrans_order_id)
            . (string) ($data['status_code'] ?? '')
            . (string) ($data['gross_amount'] ?? '')
            . (string) config('midtrans.server_key'));
        $this->handleNotification($data);

        return $pesanan->fresh()->status;
    }
}
