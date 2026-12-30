<?php

use Illuminate\Support\Facades\Schedule;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Harga pasar diperbarui setiap pagi; aman bila sumber sedang tidak tersedia.
Schedule::command('mbg:tarik-harga')->dailyAt('05:30')->withoutOverlapping();

// Mode demo: cek jadwal reset database harian (reset berjalan setelah melewati interval 10 hari / 1 siklus).
Schedule::command('mbg:demo-reset')->dailyAt('00:00')->timezone('Asia/Makassar')->withoutOverlapping();
