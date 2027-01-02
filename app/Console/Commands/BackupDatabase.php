<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * BackupDatabase — pencadangan database harian otomatis (.sql.gz) murni lewat PHP/PDO.
 *
 * Tidak bergantung pada binary mysqldump / fungsi shell exec() sehingga berjalan mulus
 * di shared hosting cPanel, VPS, Docker, MySQL/MariaDB maupun SQLite, dengan retensi otomatis.
 */
class BackupDatabase extends Command
{
    protected $signature = 'mbg:backup-db {--keep=14 : Jumlah berkas backup terakhir yang dipertahankan}';

    protected $description = 'Buat backup database terkompresi (.sql.gz) dengan retensi otomatis';

    public static function backupDir(): string
    {
        return storage_path('app/backups');
    }

    /** Daftar berkas backup yang tersimpan (terbaru di atas). */
    public static function listBackups(): array
    {
        $dir = self::backupDir();
        if (! is_dir($dir)) {
            return [];
        }
        $files = glob($dir.'/mbg_backup_*.sql.gz') ?: [];
        rsort($files);
        $out = [];
        foreach ($files as $f) {
            if (! is_file($f)) {
                continue;
            }
            $out[] = [
                'name' => basename($f),
                'size' => (int) filesize($f),
                'mtime' => (int) filemtime($f),
            ];
        }

        return $out;
    }

    /** Eksekusi backup database sekarang dan kembalikan path berkas .sql.gz. */
    public static function runBackup(int $keep = 14): string
    {
        $dir = self::backupDir();
        File::ensureDirectoryExists($dir);

        $conn = DB::connection();
        $driver = $conn->getDriverName();
        $pdo = $conn->getPdo();

        $lines = [
            '-- BANUR (Banua Nutrition) SPPG Database Backup',
            '-- Generated: '.now()->toIso8601String(),
            '-- Driver: '.$driver,
            '',
        ];

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $lines[] = 'SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";';
            $lines[] = '';
            $tables = array_map(fn ($r) => array_values((array) $r)[0], $conn->select('SHOW TABLES'));
        } else {
            $lines[] = 'PRAGMA foreign_keys=OFF;';
            $lines[] = '';
            $tables = array_map(
                fn ($r) => $r->name,
                $conn->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            );
        }

        $skipTables = ['sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs'];

        foreach ($tables as $table) {
            if (in_array($table, $skipTables, true)) {
                continue;
            }
            $qTable = $driver === 'sqlite' ? '"'.$table.'"' : '`'.$table.'`';
            $lines[] = "-- ----------------------------";
            $lines[] = "-- Table: {$table}";
            $lines[] = "-- ----------------------------";
            $lines[] = "DROP TABLE IF EXISTS {$qTable};";

            if ($driver === 'mysql' || $driver === 'mariadb') {
                $create = $conn->selectOne("SHOW CREATE TABLE `{$table}`");
                $arr = array_values((array) $create);
                $lines[] = ($arr[1] ?? '').';';
            } else {
                $ddl = $conn->selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                if ($ddl && ! empty($ddl->sql)) {
                    $lines[] = $ddl->sql.';';
                }
            }
            $lines[] = '';

            // Ekspor baris data per 200 baris agar memori tetap hemat
            $offset = 0;
            $chunk = 200;
            while (true) {
                $rows = DB::table($table)->offset($offset)->limit($chunk)->get();
                if ($rows->isEmpty()) {
                    break;
                }
                foreach ($rows as $row) {
                    $arr = (array) $row;
                    $cols = implode(', ', array_map(
                        fn ($c) => $driver === 'sqlite' ? '"'.$c.'"' : '`'.$c.'`',
                        array_keys($arr)
                    ));
                    $vals = implode(', ', array_map(function ($v) use ($pdo) {
                        if ($v === null) {
                            return 'NULL';
                        }
                        if (is_bool($v)) {
                            return $v ? '1' : '0';
                        }
                        if (is_int($v) || is_float($v)) {
                            return (string) $v;
                        }

                        return $pdo->quote((string) $v);
                    }, array_values($arr)));
                    $lines[] = "INSERT INTO {$qTable} ({$cols}) VALUES ({$vals});";
                }
                $offset += $chunk;
                if ($rows->count() < $chunk) {
                    break;
                }
            }
            $lines[] = '';
        }

        $lines[] = ($driver === 'sqlite') ? 'PRAGMA foreign_keys=ON;' : 'SET FOREIGN_KEY_CHECKS=1;';

        $sql = implode("\n", $lines)."\n";
        $gz = gzencode($sql, 6);
        $name = 'mbg_backup_'.now()->format('Ymd_His').'.sql.gz';
        $path = $dir.'/'.$name;
        file_put_contents($path, $gz);

        // Retensi: pertahankan maksimal $keep berkas terakhir
        $keep = max(1, $keep);
        $all = glob($dir.'/mbg_backup_*.sql.gz') ?: [];
        rsort($all);
        foreach (array_slice($all, $keep) as $old) {
            @unlink($old);
        }

        return $path;
    }

    public function handle(): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $path = self::runBackup($keep);
        $kb = max(1, (int) round(filesize($path) / 1024));
        $this->info('Backup database selesai: '.basename($path)." ({$kb} KB, retensi maks {$keep} berkas).");

        return self::SUCCESS;
    }
}
