<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Paket Langganan SPPG (APP_PLAN)
    |--------------------------------------------------------------------------
    | Nilai yang didukung:
    | - 'starter' : Setup SPPG Starter (maks 5 akun aktif, fitur inti harian)
    | - 'pro'     : Langganan SPPG Pro (maks 25 akun, saklar regulasi BGN 2026/Lama, 14+ laporan resmi)
    | - 'custom'  : Yayasan / Custom Domain (akun tak terbatas, semua fitur + white-label)
    |
    | Catatan: Saat APP_DEMO=true, seluruh fitur otomatis dibuka agar calon klien
    | dapat mencoba semua kemampuan aplikasi secara penuh.
    */
    'active' => env('APP_PLAN', 'pro'),

    // Aktifkan white-label secara eksplisit (otomatis true pada paket 'custom').
    'white_label' => env('APP_WHITE_LABEL', null),

    // Nama merek kustom di sidebar & halaman login (khusus paket custom / white-label).
    'brand_name' => env('APP_BRAND_NAME', 'BANUR'),
    'brand_subtitle' => env('APP_BRAND_SUBTITLE', 'Banua Nutrition'),
    'brand_tagline' => env('APP_BRAND_TAGLINE', 'Dari Banua untuk Gizi Indonesia.'),
];
