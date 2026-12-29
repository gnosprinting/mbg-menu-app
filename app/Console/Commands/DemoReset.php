<?php

namespace App\Console\Commands;

use App\Services\Demo;
use Illuminate\Console\Command;

class DemoReset extends Command
{
    protected $signature = 'mbg:demo-reset {--force : Paksa reset walau APP_DEMO=false}';

    protected $description = 'Reset database demo Menu MBG ke setelan awal (migrate:fresh + seed + TKPI + harga)';

    public function handle(): int
    {
        if (! Demo::enabled() && ! $this->option('force')) {
            $this->warn('Mode demo tidak aktif (APP_DEMO=false). Lewati reset. Gunakan --force bila benar-benar ingin mereset.');

            return self::SUCCESS;
        }

        $this->info('Mereset database demo Menu MBG ke setelan awal...');
        $ok = Demo::resetNow();
        if (! $ok) {
            $this->warn('Proses reset demo lain sedang berjalan.');

            return self::SUCCESS;
        }

        $this->info('Reset demo selesai pada '.Demo::lastResetAt()->toDateTimeString().'. Reset berikutnya: '.Demo::nextResetAt()->toDateTimeString());

        return self::SUCCESS;
    }
}
