<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Demo — pengelola mode demo aplikasi Menu MBG.
 *
 * Saat APP_DEMO=true:
 * - Data inputan pengunjung di-reset otomatis kembali ke setelan awal setiap 24 jam
 *   (melalui Laravel Scheduler harian + fallback lazy reset di middleware DemoGuard).
 * - Akun demo bawaan dilindungi agar pengunjung tidak bisa mengubah sandi/menonaktifkannya.
 * - Inputan dibatasi kuota wajar dan unggah logo diblokir untuk mencegah penyalahgunaan.
 */
class Demo
{
    /** Akun demo bawaan yang dilindungi dan dapat dipakai login 1-klik. */
    public const ACCOUNTS = [
        'admin' => ['email' => 'admin@wareg.id', 'nama' => 'Admin SPPG', 'desc' => 'Akses penuh: siklus menu, gizi, mode regulasi BGN 2026/Lama, pengguna, audit, & laporan.'],
        'gizi' => ['email' => 'rina@wareg.id', 'nama' => 'Ahli Gizi', 'desc' => 'Susun siklus menu, cek 30% AKG & GGL, kelola bahan TKPI, alergi & menu pengganti 3B.'],
        'dapur' => ['email' => 'sari@wareg.id', 'nama' => 'Petugas Dapur', 'desc' => 'Catat mutasi stok, terima barang PO, input checklist HACCP & sisa makanan harian.'],
        'pengawas' => ['email' => 'haccp@wareg.id', 'nama' => 'Pengawas HACCP', 'desc' => 'Pantau titik kendali kritis, verifikasi & tutup deviasi HACCP, serta audit sisa pangan.'],
        'akuntan' => ['email' => 'akuntan@wareg.id', 'nama' => 'Akuntan', 'desc' => 'Setujui/tolak PO, pantau pagu 2 tingkat & SPJ Banper 3 komponen, serta Audit Log.'],
    ];

    /** Batas maksimal jumlah baris tabel selama 1 siklus demo 24 jam. */
    public const LIMITS = [
        'bahan.store' => ['table' => 'bahan', 'max' => 1100, 'label' => 'bahan'],
        'pengguna.store' => ['table' => 'users', 'max' => 15, 'label' => 'pengguna'],
        'po.store' => ['table' => 'po', 'max' => 30, 'label' => 'purchase order'],
        'po.manual' => ['table' => 'po', 'max' => 30, 'label' => 'purchase order'],
        'haccp.store' => ['table' => 'haccp_log', 'max' => 60, 'label' => 'catatan HACCP'],
        'sisa.store' => ['table' => 'sisa_makanan', 'max' => 60, 'label' => 'catatan sisa makanan'],
        'pm.store' => ['table' => 'pm_alergi', 'max' => 40, 'label' => 'PM alergi'],
        'kategori.store' => ['table' => 'kategori', 'max' => 25, 'label' => 'kategori'],
        'alergen.store' => ['table' => 'alergen', 'max' => 25, 'label' => 'alergen'],
        'stok.mutasi' => ['table' => 'stok_mutasi', 'max' => 60, 'label' => 'mutasi stok'],
        'haccp.gh.store' => ['table' => 'golden_hour_batch', 'max' => 25, 'label' => 'jadwal Golden Hour'],
        'haccp.suhu.store' => ['table' => 'suhu_makanan_log', 'max' => 120, 'label' => 'log suhu makanan'],
        'haccp.distribusi.store' => ['table' => 'suhu_distribusi_log', 'max' => 60, 'label' => 'log distribusi'],
        'haccp.ruang.store' => ['table' => 'suhu_ruang_log', 'max' => 120, 'label' => 'log suhu ruang/freezer'],
        'haccp.kalibrasi.store' => ['table' => 'kalibrasi_alat_log', 'max' => 60, 'label' => 'log kalibrasi alat'],
        'haccp.sampel.store' => ['table' => 'bank_sampel_log', 'max' => 60, 'label' => 'log bank sampel'],
        'haccp.organoleptik.store' => ['table' => 'organoleptik_log', 'max' => 60, 'label' => 'log organoleptik'],
        'haccp.template.store' => ['table' => 'haccp_checklist_template', 'max' => 30, 'label' => 'template checklist HACCP'],
    ];

    public static function enabled(): bool
    {
        return (bool) config('demo.enabled', false);
    }

    public static function resetHours(): int
    {
        return max(1, (int) config('demo.reset_hours', 240));
    }

    /** Label interval reset yang manusiawi (mis. "10 hari (1 siklus)" untuk 240 jam). */
    public static function resetIntervalLabel(): string
    {
        $jam = self::resetHours();
        if ($jam === 240) {
            return '10 hari (1 siklus)';
        }
        if ($jam % 24 === 0) {
            return ($jam / 24).' hari';
        }

        return $jam.' jam';
    }

    /** @return array<int, string> */
    public static function protectedEmails(): array
    {
        return array_values(array_map(fn ($a) => $a['email'], self::ACCOUNTS));
    }

    private static function stampPath(): string
    {
        return storage_path('app/demo_last_reset.txt');
    }

    /** Waktu reset terakhir; inisialisasi sekarang bila belum pernah dicatat. */
    public static function lastResetAt(): Carbon
    {
        $path = self::stampPath();
        if (is_file($path)) {
            $raw = trim((string) @file_get_contents($path));
            if ($raw !== '') {
                try {
                    return Carbon::parse($raw);
                } catch (\Throwable) {
                }
            }
        }

        if (Schema::hasTable('pengaturan')) {
            $dbVal = DB::table('pengaturan')->where('kunci', 'demo_last_reset_at')->value('nilai');
            if ($dbVal) {
                try {
                    $c = Carbon::parse($dbVal);
                    @file_put_contents($path, $c->toIso8601String());

                    return $c;
                } catch (\Throwable) {
                }
            }
        }

        $now = now();
        self::markResetNow($now);

        return $now;
    }

    public static function nextResetAt(): Carbon
    {
        return self::lastResetAt()->copy()->addHours(self::resetHours());
    }

    public static function isResetDue(): bool
    {
        if (! self::enabled()) {
            return false;
        }

        return now()->greaterThanOrEqualTo(self::nextResetAt());
    }

    /** Teks sisa waktu hingga reset demo berikutnya (contoh: "9 hari 23 jam" atau "12 jam 45 menit"). */
    public static function remainingHuman(): string
    {
        $next = self::nextResetAt();
        $mins = (int) now()->diffInMinutes($next, false);
        if ($mins <= 0) {
            return 'sebentar lagi';
        }
        $hari = intdiv($mins, 1440);
        $sisaJam = intdiv($mins % 1440, 60);
        $sisaMenit = $mins % 60;

        if ($hari > 0) {
            return $sisaJam > 0 ? "{$hari} hari {$sisaJam} jam" : "{$hari} hari";
        }

        return $sisaJam > 0 ? "{$sisaJam} jam {$sisaMenit} menit" : "{$sisaMenit} menit";
    }

    public static function markResetNow(?Carbon $at = null): void
    {
        $at = $at ?? now();
        $iso = $at->toIso8601String();
        @file_put_contents(self::stampPath(), $iso);
        try {
            if (Schema::hasTable('pengaturan')) {
                DB::table('pengaturan')->updateOrInsert(
                    ['kunci' => 'demo_last_reset_at'],
                    ['nilai' => $iso, 'updated_at' => $at, 'created_at' => $at]
                );
            }
        } catch (\Throwable) {
        }
    }

    /** Kembalikan seluruh database demo ke kondisi awal (migrate:fresh + seed + TKPI + harga). */
    public static function resetNow(): bool
    {
        $lock = Cache::lock('mbg.demo_reset_lock', 180);
        if (! $lock->get()) {
            return false;
        }

        try {
            Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
            Artisan::call('mbg:import-tkpi');
            Artisan::call('mbg:isi-harga');

            // Hapus unggahan logo & foto bukti suhu sementara dari sesi demo agar kembali bersih.
            foreach (['logo', 'haccp-foto'] as $subDir) {
                $dir = storage_path('app/public/'.$subDir);
                if (is_dir($dir)) {
                    File::cleanDirectory($dir);
                }
            }

            self::markResetNow();
            Memo::flush();
            Cache::forever('mbg.cache_version', ((int) Cache::get('mbg.cache_version', 1)) + 1);

            return true;
        } finally {
            $lock->release();
        }
    }

    /** Cek kuota inputan untuk sebuah route tulis di mode demo; null bila aman. */
    public static function checkQuota(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }
        if ($routeName === 'pengaturan.logo') {
            return 'Unggah logo dinonaktifkan pada mode demo. Data demo juga akan di-reset otomatis setiap '.self::resetIntervalLabel().'.';
        }
        if (! isset(self::LIMITS[$routeName])) {
            return null;
        }
        $rule = self::LIMITS[$routeName];
        if (! Schema::hasTable($rule['table'])) {
            return null;
        }
        $count = DB::table($rule['table'])->count();
        if ($count >= $rule['max']) {
            return 'Batas inputan demo untuk '.$rule['label'].' (maks '.$rule['max'].' data) tercapai. Data akan otomatis di-reset dalam '.self::remainingHuman().'.';
        }

        return null;
    }
}
