<?php

return [
    // Aktifkan mode demo lewat APP_DEMO=true di .env (default false agar aman di produksi SPPG non-demo).
    'enabled' => (bool) env('APP_DEMO', false),

    // Tampilkan halaman penawaran/landing di root (/) saat tamu belum login.
    // Otomatis aktif jika APP_DEMO=true; pada server klien produksi (APP_DEMO=false) root langsung redirect ke /login.
    'show_landing' => (bool) env('APP_SHOW_LANDING', false),

    // Interval reset otomatis ke data awal (jam): default 240 jam = 10 hari (1 siklus penuh 5–10 hari).
    'reset_hours' => max(1, (int) env('DEMO_RESET_HOURS', 240)),

    // Batas aksi tulis per IP per jam pada mode demo agar database tidak di-spam.
    'max_writes_per_hour' => max(10, (int) env('DEMO_MAX_WRITES_PER_HOUR', 60)),

    // Kontak komersial untuk tombol penawaran di halaman Home.
    'wa_number' => env('APP_WA_NUMBER', '6282211334545'),
    'contact_name' => env('APP_CONTACT_NAME', 'Anjar'),
    'contact_email' => env('APP_CONTACT_EMAIL', 'teknobara.corp@gmail.com'),
    'company_name' => env('APP_COMPANY_NAME', 'Teknobara'),
    'company_url' => env('APP_COMPANY_URL', 'https://teknobara.co.id/'),
];
