<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Demo — pengelola mode demo aplikasi BANUR (Banua Nutrition).
 *
 * Saat APP_DEMO=true:
 * - Data inputan pengunjung di-reset otomatis kembali ke setelan awal setiap 1 siklus (default 10 hari)
 *   melalui Laravel Scheduler + fallback lazy reset dengan file lock di middleware DemoGuard.
 * - Akun demo bawaan, KOP/identitas SPPG, mode regulasi, dan data seed dilindungi dari vandalisme.
 * - Inputan dibatasi kuota wajar dan unggah file ke disk diblokir untuk mencegah penyalahgunaan penyimpanan.
 */
class Demo
{
    /** Akun demo bawaan yang dilindungi dan dapat dipakai login 1-klik. */
    public const ACCOUNTS = [
        'admin' => ['email' => 'admin@wareg.id', 'nama' => 'Admin SPPG', 'desc' => 'Tata kelola SPPG: pengguna, penerima, mode regulasi BGN 2026/Lama, stok/PO, HACCP, audit, & laporan (buat menu & hitung gizi khusus Ahli Gizi).'],
        'gizi' => ['email' => 'rina@wareg.id', 'nama' => 'Ahli Gizi', 'desc' => 'Susun siklus menu, cek 30% AKG & GGL, kelola bahan TKPI, alergi & menu pengganti 3B.'],
        'dapur' => ['email' => 'sari@wareg.id', 'nama' => 'Petugas Dapur', 'desc' => 'Catat mutasi stok, terima barang PO, input checklist HACCP & sisa makanan harian.'],
        'pengawas' => ['email' => 'haccp@wareg.id', 'nama' => 'Pengawas HACCP', 'desc' => 'Pantau titik kendali kritis, verifikasi & tutup deviasi HACCP, serta audit sisa pangan.'],
        'akuntan' => ['email' => 'akuntan@wareg.id', 'nama' => 'Akuntan', 'desc' => 'Setujui/tolak PO, pantau pagu 2 tingkat & SPJ Banper 3 komponen, serta Audit Log.'],
    ];

    /** Rute yang diblokir penuh pada mode demo untuk mencegah vandalisme, penghapusan data seed, & penyalahgunaan. */
    public const BLOCKED_ROUTES = [
        'pengaturan.logo' => 'Unggah logo dinonaktifkan pada mode demo.',
        'pengaturan.update' => 'Identitas KOP & profil SPPG dikunci pada mode demo agar tampilan demo tetap rapi untuk semua pengunjung.',
        'pengaturan.regulasi' => 'Pengaturan mode regulasi dikunci pada BGN 2026 selama mode demo publik.',
        'pengguna.store' => 'Penambahan akun pengguna baru dinonaktifkan pada mode demo (gunakan 5 akun peran yang tersedia).',
        'profil.password' => 'Penggantian kata sandi akun demo dinonaktifkan pada mode demo.',
        'pengaturan.backup.create' => 'Pembuatan/unduh backup database dinonaktifkan pada mode demo.',
        'harga.acuan.tarik' => 'Penarikan harga pasar eksternal dinonaktifkan pada mode demo.',
        'laporan.riwayat.clear' => 'Penghapusan riwayat unduhan dinonaktifkan pada mode demo.',
        'lokasi.delete' => 'Penghapusan lokasi sekolah/posyandu contoh dinonaktifkan pada mode demo.',
        'menu.delete' => 'Penghapusan data contoh dinonaktifkan pada mode demo.',
        'menu-bahan.delete' => 'Penghapusan bahan menu contoh dinonaktifkan pada mode demo.',
        'penerima-kat.delete' => 'Penghapusan data penerima contoh dinonaktifkan pada mode demo.',
        'bahan.delete' => 'Penghapusan master bahan dinonaktifkan pada mode demo.',
        'kategori.delete' => 'Penghapusan master kategori dinonaktifkan pada mode demo.',
        'alergen.delete' => 'Penghapusan master alergen dinonaktifkan pada mode demo.',
        'haccp.gh.delete' => 'Penghapusan jadwal Golden Hour contoh dinonaktifkan pada mode demo.',
        'haccp.suhu.delete' => 'Penghapusan log suhu contoh dinonaktifkan pada mode demo.',
        'haccp.ruang.delete' => 'Penghapusan log suhu ruang contoh dinonaktifkan pada mode demo.',
        'haccp.penerimaan.delete' => 'Penghapusan log penerimaan bahan baku contoh dinonaktifkan pada mode demo.',
        'haccp.template.toggle' => 'Nonaktifkan template checklist SOP dikunci pada mode demo.',
    ];

    /** Batas maksimal jumlah baris tabel selama 1 siklus demo (default 10 hari). */
    public const LIMITS = [
        'bahan.store' => ['table' => 'bahan', 'max' => 1100, 'label' => 'bahan'],
        'menu.store' => ['table' => 'menu_hari', 'max' => 30, 'label' => 'menu harian'],
        'menu-bahan.store' => ['table' => 'menu_bahan', 'max' => 260, 'label' => 'komposisi bahan menu'],
        'menu-tambahan.store' => ['table' => 'menu_tambahan', 'max' => 80, 'label' => 'tambahan menu 3B'],
        'penerima.store' => ['table' => 'lokasi', 'max' => 25, 'label' => 'lokasi penerima'],
        'lokasi.store' => ['table' => 'lokasi', 'max' => 25, 'label' => 'lokasi sekolah/posyandu'],
        'penerima-kat.store' => ['table' => 'penerima_kategori', 'max' => 60, 'label' => 'penerima per kategori'],
        'pengguna.store' => ['table' => 'users', 'max' => 15, 'label' => 'pengguna'],
        'po.store' => ['table' => 'po', 'max' => 30, 'label' => 'purchase order'],
        'po.manual' => ['table' => 'po', 'max' => 30, 'label' => 'purchase order'],
        'haccp.store' => ['table' => 'haccp_log', 'max' => 120, 'label' => 'catatan HACCP'],
        'haccp.checklist.batch' => ['table' => 'haccp_log', 'max' => 120, 'label' => 'checklist HACCP'],
        'haccp.catatan.store' => ['table' => 'haccp_catatan_harian', 'max' => 40, 'label' => 'catatan lapangan'],
        'sisa.store' => ['table' => 'sisa_makanan', 'max' => 60, 'label' => 'catatan sisa makanan'],
        'pm.store' => ['table' => 'pm_alergi', 'max' => 40, 'label' => 'PM alergi'],
        'alergi.pengganti' => ['table' => 'pengganti_alergi', 'max' => 80, 'label' => 'menu pengganti alergi'],
        'kategori.store' => ['table' => 'kategori', 'max' => 25, 'label' => 'kategori'],
        'alergen.store' => ['table' => 'alergen', 'max' => 25, 'label' => 'alergen'],
        'stok.mutasi' => ['table' => 'stok_mutasi', 'max' => 60, 'label' => 'mutasi stok'],
        'stok.item.store' => ['table' => 'stok_item', 'max' => 60, 'label' => 'item stok'],
        'haccp.gh.store' => ['table' => 'golden_hour_batch', 'max' => 25, 'label' => 'jadwal Golden Hour'],
        'haccp.penerimaan.store' => ['table' => 'penerimaan_bahan_log', 'max' => 100, 'label' => 'log penerimaan bahan (Modul 1)'],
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

    /** Kembalikan seluruh database demo ke kondisi awal (file-lock agar aman saat migrate:fresh). */
    public static function resetNow(): bool
    {
        // Gunakan file lock (bukan DB lock) agar tidak ikut terhapus ketika migrate:fresh berjalan.
        $lock = Cache::store('file')->lock('mbg.demo_reset_lock', 180);
        if (! $lock->get()) {
            return false;
        }

        try {
            @set_time_limit(180);
            @ignore_user_abort(true);

            Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
            Artisan::call('mbg:import-tkpi');
            Artisan::call('mbg:isi-harga');
            if (class_exists(\Database\Seeders\AlergenBahanSeeder::class)) {
                Artisan::call('db:seed', ['--class' => 'AlergenBahanSeeder', '--force' => true]);
            }

            // Hapus unggahan sementara & sisa berkas temp ekspor dari sesi demo agar disk bersih.
            foreach (['logo', 'haccp-foto'] as $subDir) {
                $dir = storage_path('app/public/'.$subDir);
                if (is_dir($dir)) {
                    File::cleanDirectory($dir);
                }
            }
            foreach (glob(storage_path('app/exp_*.xlsx')) ?: [] as $orphan) {
                @unlink($orphan);
            }

            self::markResetNow();
            Memo::flush();
            Cache::forever('mbg.cache_version', ((int) Cache::get('mbg.cache_version', 1)) + 1);

            return true;
        } finally {
            $lock->release();
        }
    }

    /** Cek rute terblokir & kuota inputan untuk sebuah route tulis di mode demo; null bila aman. */
    public static function checkQuota(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }
        if (isset(self::BLOCKED_ROUTES[$routeName])) {
            return self::BLOCKED_ROUTES[$routeName].' Data demo akan di-reset otomatis setiap '.self::resetIntervalLabel().'.';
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
