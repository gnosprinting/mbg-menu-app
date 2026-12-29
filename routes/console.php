<?php

use Illuminate\Support\Facades\Schedule;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Harga pasar diperbarui setiap pagi; aman bila sumber sedang tidak tersedia.
Schedule::command('mbg:tarik-harga')->dailyAt('05:30')->withoutOverlapping();

// Mode demo: reset database kembali ke setelan awal setiap 24 jam (00:00 WITA).
Schedule::command('mbg:demo-reset')->dailyAt('00:00')->timezone('Asia/Makassar')->withoutOverlapping();
