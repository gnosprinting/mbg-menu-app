<?php

namespace App\Console\Commands;

use App\Services\Demo;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\SuhuHaccpSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * DeploySeed — seeder pasca-migrasi yang aman dijalankan otomatis oleh .cpanel.yml.
 *
 * - Saat APP_DEMO=true  : menjalankan SuhuHaccpSeeder (idempoten, menjaga data contoh demo).
 * - Saat APP_DEMO=false : menjalankan ProductionSeeder (idempoten, hanya menyinkronkan
 *   master wajib & template SOP BGN tanpa pernah menyuntikkan data contoh demo ke DB klien).
 */
class DeploySeed extends Command
{
    protected $signature = 'mbg:deploy-seed';

    protected $description = 'Sinkronisasi seeder pasca-deploy secara aman (Demo vs Produksi klien)';

    public function handle(): int
    {
        if (Demo::enabled()) {
            $this->info('Mode Demo aktif (APP_DEMO=true) — menjalankan SuhuHaccpSeeder idempoten...');
            Artisan::call('db:seed', ['--class' => SuhuHaccpSeeder::class, '--force' => true]);
        } else {
            $this->info('Mode Produksi (APP_DEMO=false) — menjalankan ProductionSeeder idempoten (tanpa data dummy demo)...');
            Artisan::call('db:seed', ['--class' => ProductionSeeder::class, '--force' => true]);
        }

        $this->line(trim(Artisan::output()));

        return self::SUCCESS;
    }
}
