<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Midtrans
|--------------------------------------------------------------------------
| Kunci diambil dari Dashboard Midtrans > Settings > Access Keys.
| Sandbox  : kunci berawalan SB-Mid- , MIDTRANS_IS_PRODUCTION=false
| Produksi : kunci production, MIDTRANS_IS_PRODUCTION=true
|
| Server Key HANYA dipakai di server (jangan pernah dikirim ke browser).
| Client Key aman dipakai di browser (untuk Snap.js).
| Tanpa kunci, tombol bayar Midtrans tidak tampil dan pembayaran manual
| (transfer/QRIS) tetap jalan.
*/
return [

    'server_key' => env('MIDTRANS_SERVER_KEY', ''),
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
    // Secret khusus verifikasi signature webhook (dari dashboard Midtrans).
    // Kalau kosong, verifikasi memakai server_key.
    'signature_key' => env('MIDTRANS_SIGNATURE_KEY', ''),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

    // URL API Midtrans (otomatis dipilih dari is_production).
    'api_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com',
    'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',

];
