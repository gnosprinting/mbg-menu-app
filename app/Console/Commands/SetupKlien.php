<?php

namespace App\Console\Commands;

use App\Services\Demo;
use App\Services\Plan;
use Database\Seeders\AlergenBahanSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * SetupKlien — inisialisasi instalasi produksi bersih untuk klien SPPG baru.
 *
 * Mengisi data master resmi (TKPI, AKG 2019, DBMP, alergen, 12 template checklist SOP BGN),
 * profil KOP SPPG klien, dan akun Admin (serta opsional Ahli Gizi) tanpa data dummy demo.
 */
class SetupKlien extends Command
{
    protected $signature = 'mbg:setup-klien
        {--sppg= : Nama SPPG klien (contoh: "SPPG Harapan Bangsa")}
        {--yayasan= : Nama yayasan / mitra pengelola}
        {--telepon= : Telepon resmi SPPG}
        {--email= : Email resmi SPPG}
        {--alamat= : Alamat lengkap SPPG}
        {--sppg-id= : ID SPPG resmi BGN (contoh: SPPG-6372-002)}
        {--admin-nama=Admin SPPG : Nama akun Admin SPPG awal}
        {--admin-email= : Email login Admin SPPG awal}
        {--admin-password= : Kata sandi Admin SPPG (acak otomatis bila dikosongkan)}
        {--gizi-nama= : Opsional nama akun Ahli Gizi awal}
        {--gizi-email= : Opsional email login Ahli Gizi awal}
        {--gizi-password= : Opsional kata sandi Ahli Gizi}
        {--skip-tkpi : Lewati impor 1.000+ bahan TKPI (khusus uji cepat)}
        {--force : Izinkan eksekusi meski APP_DEMO=true}';

    protected $description = 'Siapkan instalasi produksi bersih untuk klien SPPG baru (master wajib + akun admin, tanpa data dummy demo)';

    public function handle(): int
    {
        if (Demo::enabled() && ! $this->option('force')) {
            $this->error('Perintah mbg:setup-klien ditolak karena APP_DEMO=true. Atur APP_DEMO=false di .env klien terlebih dahulu (atau gunakan --force).');

            return self::FAILURE;
        }

        $sppgNama = trim((string) ($this->option('sppg') ?: 'SPPG Baru'));
        $adminEmail = trim((string) ($this->option('admin-email') ?: 'admin@sppg.local'));
        $adminNama = trim((string) ($this->option('admin-nama') ?: 'Admin SPPG'));
        $adminPass = (string) ($this->option('admin-password') ?: '');
        $generatedPass = false;

        if ($adminPass === '') {
            $adminPass = Str::password(12, true, true, false, false);
            $generatedPass = true;
        }

        if (strlen($adminPass) < 6) {
            $this->error('Kata sandi Admin minimal 6 karakter.');

            return self::FAILURE;
        }

        $this->info('1/4 Menyiapkan data master wajib (AKG 2019, DBMP, alergen, 12 template SOP BGN)...');
        Artisan::call('db:seed', ['--class' => ProductionSeeder::class, '--force' => true]);

        $this->info('2/4 Menyimpan identitas awal KOP SPPG...');
        $profil = array_filter([
            'sppg_nama' => $sppgNama,
            'sppg_yayasan' => $this->option('yayasan'),
            'sppg_telepon' => $this->option('telepon'),
            'sppg_email' => $this->option('email'),
            'sppg_alamat' => $this->option('alamat'),
            'sppg_id' => $this->option('sppg-id'),
        ], fn ($v) => $v !== null);

        foreach ($profil as $k => $v) {
            DB::table('pengaturan')->updateOrInsert(
                ['kunci' => $k],
                ['nilai' => trim((string) $v), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        if (! $this->option('skip-tkpi')) {
            $this->info('3/4 Mengimpor 1.000+ bahan TKPI, harga acuan pasar & pemetaan alergen...');
            Artisan::call('mbg:import-tkpi');
            Artisan::call('mbg:isi-harga');
            if (class_exists(AlergenBahanSeeder::class)) {
                Artisan::call('db:seed', ['--class' => AlergenBahanSeeder::class, '--force' => true]);
            }
        } else {
            $this->line('3/4 Impor TKPI dilewati (--skip-tkpi).');
        }

        $this->info('4/4 Menyiapkan akun Admin SPPG...');
        $existingAdmin = DB::table('users')->where('email', $adminEmail)->first();
        if ($existingAdmin) {
            $this->warn("Akun {$adminEmail} sudah ada — kata sandi tidak ditimpa.");
        } else {
            DB::table('users')->insert([
                'name' => $adminNama,
                'email' => $adminEmail,
                'password' => Hash::make($adminPass),
                'peran' => 'admin',
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $giziEmail = trim((string) ($this->option('gizi-email') ?: ''));
        $giziPassOut = null;
        if ($giziEmail !== '' && ! DB::table('users')->where('email', $giziEmail)->exists()) {
            $giziPass = (string) ($this->option('gizi-password') ?: Str::password(12, true, true, false, false));
            $giziPassOut = $giziPass;
            DB::table('users')->insert([
                'name' => trim((string) ($this->option('gizi-nama') ?: 'Ahli Gizi SPPG')),
                'email' => $giziEmail,
                'password' => Hash::make($giziPass),
                'peran' => 'gizi',
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->newLine();
        $this->info('Setup klien SPPG selesai!');
        $this->line('  SPPG          : '.$sppgNama);
        $this->line('  Paket aktif   : '.Plan::label().' (APP_PLAN='.Plan::current().')');
        $this->line('  Admin login   : '.$adminEmail);
        if (! $existingAdmin) {
            $this->line('  Admin sandi   : '.($generatedPass ? $adminPass.' (simpan segera!)' : '(sesuai parameter --admin-password)'));
        }
        if ($giziPassOut !== null) {
            $this->line('  Ahli Gizi     : '.$giziEmail.' · sandi: '.$giziPassOut);
        }
        $this->line('  Langkah lanjut: Login di /login → unggah logo & lengkapi SLHS di /pengaturan.');

        return self::SUCCESS;
    }
}
