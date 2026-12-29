<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GoldenHour — kalkulator "Rules of 4 Hours" (Golden Hour SPPG), urutan pemorsian FIFO,
 * urutan loading mobil LIFO (agar bongkar FIFO), dan generator data label ompreng (SOP #18).
 */
class GoldenHour
{
    /** Konversi string HH:MM ke total menit sejak 00:00. */
    public static function toMinutes(?string $hhmm): ?int
    {
        if (! $hhmm || ! preg_match('/^(\d{1,2}):(\d{2})$/', trim($hhmm), $m)) {
            return null;
        }
        $h = (int) $m[1];
        $i = (int) $m[2];
        if ($h < 0 || $h > 23 || $i < 0 || $i > 59) {
            return null;
        }

        return $h * 60 + $i;
    }

    /** Konversi total menit (bisa negatif / lewat 24 jam) menjadi string HH:MM. */
    public static function fromMinutes(int $total): string
    {
        $norm = (($total % 1440) + 1440) % 1440;

        return sprintf('%02d:%02d', intdiv($norm, 60), $norm % 60);
    }

    /** Selisih durasi (menit) dari mulai ke selesai (mendukung lintas tengah malam). */
    public static function diffMinutes(?string $mulai, ?string $selesai): ?int
    {
        $a = self::toMinutes($mulai);
        $b = self::toMinutes($selesai);
        if ($a === null || $b === null) {
            return null;
        }
        $diff = $b - $a;
        if ($diff < 0) {
            $diff += 1440;
        }

        return $diff;
    }

    /**
     * Hitung jadwal Golden Hour lengkap dari daftar rute KPM.
     *
     * Rumus resmi:
     *   batas_konsumsi(kpm)   = jam_konsumsi + toleransi_menit (default 30 mnt)
     *   batas_konsumsi_akhir  = max(batas_konsumsi seluruh KPM di batch)
     *   jam_matang_pertama    = batas_konsumsi_akhir - batas_jam_konsumsi (default 4 jam)
     *
     * @param  array<int, array<string, mixed>>  $rutes
     */
    public static function hitung(array $rutes, int $toleransiMenit = 30, int $batasJam = 4): array
    {
        $toleransiMenit = max(0, min(120, $toleransiMenit));
        $batasJam = max(1, min(8, $batasJam));

        // Kelompokkan berdasarkan nama mobil lalu urutkan berdasarkan urutan_antar (FIFO).
        $perMobil = [];
        $maxKonsumsiMin = null;

        foreach ($rutes as $idx => $r) {
            $jam = trim((string) ($r['jam_konsumsi'] ?? ''));
            $min = self::toMinutes($jam);
            if ($min === null) {
                continue;
            }
            $mobil = trim((string) ($r['nama_mobil'] ?? 'Mobil 1')) ?: 'Mobil 1';
            $perMobil[$mobil][] = [
                'nama_mobil' => $mobil,
                'urutan_antar' => max(1, (int) ($r['urutan_antar'] ?? ($idx + 1))),
                'lokasi_id' => ! empty($r['lokasi_id']) ? (int) $r['lokasi_id'] : null,
                'nama_kpm' => trim((string) ($r['nama_kpm'] ?? 'KPM')) ?: 'KPM',
                'jumlah_porsi' => max(0, (int) ($r['jumlah_porsi'] ?? 0)),
                'jam_konsumsi' => self::fromMinutes($min),
                'jam_konsumsi_min' => $min,
                'batas_konsumsi' => self::fromMinutes($min + $toleransiMenit),
                'batas_angkut_ompreng' => self::fromMinutes($min + $toleransiMenit),
            ];
            if ($maxKonsumsiMin === null || $min > $maxKonsumsiMin) {
                $maxKonsumsiMin = $min;
            }
        }

        $mobilSummary = [];
        $normalized = [];

        foreach ($perMobil as $mobil => $items) {
            usort($items, fn ($a, $b) => $a['urutan_antar'] <=> $b['urutan_antar']);
            $n = count($items);
            $lastMin = 0;
            $totalPorsi = 0;

            foreach ($items as $i => &$item) {
                $item['urutan_antar'] = $i + 1;       // FIFO: 1 = paling awal diantar & paling awal diporsi
                $item['urutan_muat'] = $n - $i;       // LIFO loading: KPM terakhir = 1 (paling dalam), KPM 1 = paling luar
                $lastMin = max($lastMin, $item['jam_konsumsi_min']);
                $totalPorsi += $item['jumlah_porsi'];
                $normalized[] = $item;
            }
            unset($item);

            // Daftar urutan muat (sisi paling dalam → sisi paling luar)
            $loadingOrder = array_reverse($items);

            $mobilSummary[] = [
                'nama_mobil' => $mobil,
                'jumlah_kpm' => $n,
                'total_porsi' => $totalPorsi,
                'jam_konsumsi_terakhir' => self::fromMinutes($lastMin),
                'batas_angkut_ompreng' => self::fromMinutes($lastMin + $toleransiMenit),
                'fifo_pemorsian' => $items,
                'lifo_loading' => $loadingOrder,
            ];
        }

        if ($maxKonsumsiMin === null) {
            return [
                'valid' => false,
                'jam_konsumsi_terakhir' => null,
                'batas_konsumsi_akhir' => null,
                'jam_matang_pertama' => null,
                'jadwal_pendinginan_maks' => null,
                'rutes' => [],
                'mobil' => [],
                'total_porsi' => 0,
            ];
        }

        $batasAkhirMin = $maxKonsumsiMin + $toleransiMenit;
        $matangMin = $batasAkhirMin - ($batasJam * 60);

        return [
            'valid' => true,
            'toleransi_menit' => $toleransiMenit,
            'batas_jam_konsumsi' => $batasJam,
            'jam_konsumsi_terakhir' => self::fromMinutes($maxKonsumsiMin),
            'batas_konsumsi_akhir' => self::fromMinutes($batasAkhirMin),
            'jam_matang_pertama' => self::fromMinutes($matangMin),
            'jadwal_pendinginan_maks' => self::fromMinutes($matangMin + 60),
            'rutes' => $normalized,
            'mobil' => $mobilSummary,
            'total_porsi' => array_sum(array_column($normalized, 'jumlah_porsi')),
        ];
    }

    /** Ambil batch terakhir beserta rincian rute FIFO/LIFO dan jumlah PM alergi per lokasi. */
    public static function batchDetail(?int $batchId = null, ?string $tanggal = null): ?array
    {
        if (! Schema::hasTable('golden_hour_batch')) {
            return null;
        }

        $q = DB::table('golden_hour_batch');
        if ($batchId) {
            $batch = $q->where('id', $batchId)->first();
        } elseif ($tanggal) {
            $batch = $q->where('tanggal', $tanggal)->orderByDesc('id')->first();
        } else {
            $batch = $q->orderByDesc('tanggal')->orderByDesc('id')->first();
        }

        if (! $batch) {
            return null;
        }

        $rutes = DB::table('golden_hour_rute')
            ->where('batch_id', $batch->id)
            ->orderBy('nama_mobil')
            ->orderBy('urutan_antar')
            ->get();

        $lokasiIds = $rutes->pluck('lokasi_id')->filter()->unique()->values()->all();
        $alergiMap = empty($lokasiIds) ? collect() : DB::table('pm_alergi')
            ->whereIn('lokasi_id', $lokasiIds)
            ->selectRaw('lokasi_id, COUNT(*) as jml')
            ->groupBy('lokasi_id')
            ->pluck('jml', 'lokasi_id');

        $calc = self::hitung(
            $rutes->map(fn ($r) => (array) $r)->all(),
            (int) $batch->toleransi_menit,
            (int) $batch->batas_jam_konsumsi
        );

        foreach ($calc['rutes'] as &$r) {
            $r['pm_alergi'] = $r['lokasi_id'] ? (int) ($alergiMap[$r['lokasi_id']] ?? 0) : 0;
        }
        unset($r);
        foreach ($calc['mobil'] as &$m) {
            foreach ($m['fifo_pemorsian'] as &$r) {
                $r['pm_alergi'] = $r['lokasi_id'] ? (int) ($alergiMap[$r['lokasi_id']] ?? 0) : 0;
            }
            unset($r);
            foreach ($m['lifo_loading'] as &$r) {
                $r['pm_alergi'] = $r['lokasi_id'] ? (int) ($alergiMap[$r['lokasi_id']] ?? 0) : 0;
            }
            unset($r);
        }
        unset($m);

        return [
            'batch' => $batch,
            'calc' => $calc,
        ];
    }
}
