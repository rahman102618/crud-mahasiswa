<?php

/*
| Pengaturan inti NESATECH.
| Nilai yang bisa diubah admin (WA, sosial media, diskon, klaim) disimpan
| di tabel `pengaturan`; nilai di bawah ini hanya nilai awal.
*/
return [
    // Kunci induk keamanan. Tidak pernah dikirim ke browser.
    // Dipakai untuk AES-256-GCM (data sensitif & sandi saat dikirim) dan HMAC signature.
    'kunci' => (env('NESATECH_KEY') ?: env('APP_KEY', '')),

    // Masa berlaku signature header (detik).
    'signature_ttl' => 300,

    // Tema yang punya folder desain. Tema lain tampil sebagai "Segera hadir".
    'tema' => [
        'enchanted-garden' => 'Enchanted Garden',
        'selaras' => 'Selaras',
        'daf-dyy' => 'Daf & Dyy',
        'sakura-pink' => 'Sakura Pink',
        'retro-cinema' => 'Retro Cinema',
        'sakura-beige' => 'Sakura Beige',
        'blush-cream' => 'Blush Cream',
        'rose-gold-minimal' => 'Rose Gold Minimal',
        'winter-floral' => 'Winter Floral',
        'sage-garden' => 'Sage Garden',
        'sakinah-sage' => 'Sakinah Sage',
        'ivory-klasik' => 'Ivory Klasik',
        'golden-ivory' => 'Golden Ivory',
        'earthy-cream' => 'Earthy Cream',
        'burgundy-silk' => 'Burgundy Silk',
        'keraton-sogan' => 'Keraton Sogan',
        'ivory-gold' => 'Ivory Gold',
        'senja-ungu' => 'Senja Ungu',
        'awan-biru' => 'Awan Biru',
        'champagne-noir' => 'Champagne Noir',
        'maroon-royale' => 'Maroon Royale',
        'emerald-forest' => 'Emerald Forest',
        'wayang-emas' => 'Wayang Emas',
        'lentera-senja' => 'Lentera Senja',
        'navy-scrapbook' => 'Navy Scrapbook',
        'emerald-royale' => 'Emerald Royale',
    ],

    'awal' => [
        'whatsapp' => '6281554181821',
        'instagram' => 'nesatech',
        'tiktok' => 'nesatech',
        'diskon_persen' => 37,
        'klaim_aktif' => '1',
        'klaim_domain' => 'mhs.unesa.ac.id',
        'transfer' => env('NESATECH_TRANSFER', ''),
    ],

    'qris' => env('NESATECH_QRIS_FILE'),
    'gemini_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'google' => [
        'id' => env('GOOGLE_CLIENT_ID'),
        'secret' => env('GOOGLE_CLIENT_SECRET'),
    ],
];
