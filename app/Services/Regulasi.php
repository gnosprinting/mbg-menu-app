<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Regulasi — pengendali mode aturan BGN (Lama vs Peraturan Baru BGN 2026).
 *
 * Admin dapat memilih mode di Pengaturan:
 * - "lama": pagu tunggal Rp 10.000/porsi, format laporan ringkas lama.
 * - "baru_2026": Perban BGN 5/2026 (Standar Gizi & GGL), Perban BGN 13/2026
 *   (5 hari efektif & insentif SPPG), SK 401.1/2025 (Lampiran XVI, BAST, SPJ),
 *   pagu bahan 2 tingkat (Rp 8.000 / Rp 10.000), plafon operasional Rp 3.000,
 *   insentif fasilitas Rp 2.000, jadwal 3B 2x/minggu, dan pemantauan SLHS.
 */
class Regulasi
{
    public const MODE_LAMA = 'lama';

    public const MODE_BARU = 'baru_2026';

    /** Kode kategori sasaran pagu bahan baku kecil (Balita/PAUD/TK/SD 1–3). */
    public const KODE_PAGU_KECIL = ['B06', 'B08', 'B10', 'T12', 'PAUD', 'SD13'];

    /** Kode kategori kelompok prioritas 3B (Bumil, Busui, Balita non-PAUD). */
    public const KODE_3B = ['B06', 'B08', 'B10', 'T12', 'HAMIL', 'MENYUSUI', 'PRE'];

    /** Ambil seluruh baris tabel pengaturan sekali per request. */
    public static function pengaturanAll(): array
    {
        return Memo::remember('pengaturan.all', fn () => DB::table('pengaturan')->pluck('nilai', 'kunci')->all());
    }

    /** Ambil satu nilai pengaturan dari memo per request. */
    public static function setting(string $kunci, mixed $default = null): mixed
    {
        $all = self::pengaturanAll();
        $nilai = $all[$kunci] ?? null;

        return ($nilai === null || $nilai === '') ? $default : $nilai;
    }

    /** Ambil seluruh konfigurasi regulasi dengan nilai default yang aman. */
    public static function config(): array
    {
        return Memo::remember('regulasi.config', function () {
            $s = self::pengaturanAll();
            $mode = ($s['mode_regulasi'] ?? self::MODE_BARU) === self::MODE_LAMA
                ? self::MODE_LAMA
                : self::MODE_BARU;

            return [
                'mode_regulasi' => $mode,
                'sppg_id' => (string) ($s['sppg_id'] ?? ''),
                'pagu_kecil' => max(1000, (int) ($s['pagu_kecil'] ?? 8000)),
                'pagu_besar' => max(1000, (int) ($s['pagu_besar'] ?? 10000)),
                'pagu_operasional' => max(0, (int) ($s['pagu_operasional'] ?? 3000)),
                'pagu_insentif' => max(0, (int) ($s['pagu_insentif'] ?? 2000)),
                'batas_lemak_max' => max(10, (int) ($s['batas_lemak_max'] ?? 30)),
                'batas_natrium_umum' => max(100, (int) ($s['batas_natrium_umum'] ?? 1500)),
                'natrium_max' => max(100, (int) ($s['natrium_max'] ?? 600)),
                'jadwal_3b' => (string) ($s['jadwal_3b'] ?? 'Senin & Kamis'),
                'slhs_nomor' => (string) ($s['slhs_nomor'] ?? ''),
                'slhs_berlaku' => (string) ($s['slhs_berlaku'] ?? ''),
                'kepala_sppg_nama' => (string) ($s['kepala_sppg_nama'] ?? ''),
                'ahli_gizi_nama' => (string) ($s['ahli_gizi_nama'] ?? ''),
                'akuntan_nama' => (string) ($s['akuntan_nama'] ?? ''),
            ];
        });
    }

    /** Mode aktif saat ini ('lama' atau 'baru_2026'). */
    public static function mode(): string
    {
        return self::config()['mode_regulasi'];
    }

    /** Apakah Peraturan Baru BGN 2026 sedang diaktifkan. */
    public static function isBaru(): bool
    {
        return self::mode() === self::MODE_BARU;
    }

    /** Cek apakah kategori termasuk kelompok pagu bahan baku kecil (Rp 8.000). */
    public static function isPaguKecil(object $kategori): bool
    {
        $kode = strtoupper((string) ($kategori->kode ?? ''));
        if (in_array($kode, self::KODE_PAGU_KECIL, true)) {
            return true;
        }

        return isset($kategori->akg_energi) && (int) $kategori->akg_energi <= 1650;
    }

    /** Pagu bahan baku per porsi untuk satu kategori sesuai mode regulasi aktif. */
    public static function paguBahanPerPorsi(object $kategori): int
    {
        $cfg = self::config();
        if ($cfg['mode_regulasi'] !== self::MODE_BARU) {
            return 10000;
        }

        return self::isPaguKecil($kategori) ? $cfg['pagu_kecil'] : $cfg['pagu_besar'];
    }

    /** Ringkasan 3 komponen anggaran Banper SPPG (Bahan Baku, Operasional, Insentif). */
    public static function ringkasanAnggaran(int $hari, ?int $siklusId = null): array
    {
        $siklusId = $siklusId ?: (int) Siklus::aktif()->id;

        return Memo::remember("regulasi.anggaran.{$siklusId}.{$hari}", function () use ($hari, $siklusId) {
            $cfg = self::config();
            $kategori = Nutrition::allKategori();
            $penerima = Belanja::penerimaAktifMap();

        $porsiKecil = 0;
        $porsiBesar = 0;
        $porsi3b = 0;
        $paguBahan = 0;
        $realisasiBahan = 0.0;
        $rows = [];

        foreach ($kategori as $k) {
            $porsi = (int) ($penerima[$k->id] ?? 0);
            if ($porsi <= 0) {
                continue;
            }
            $kecil = self::isPaguKecil($k);
            $satuan = self::paguBahanPerPorsi($k);
            $paguKat = $porsi * $satuan;
            $keb = Belanja::kebutuhan($k->id, $hari, $porsi, $siklusId);

            if ($kecil) {
                $porsiKecil += $porsi;
            } else {
                $porsiBesar += $porsi;
            }
            if (in_array(strtoupper($k->kode), self::KODE_3B, true)) {
                $porsi3b += $porsi;
            }
            $paguBahan += $paguKat;
            $realisasiBahan += (float) $keb['total'];

            $rows[] = [
                'kode' => $k->kode,
                'kategori' => $k->nama,
                'tier' => $kecil ? 'Pagu kecil' : 'Pagu besar',
                'porsi' => $porsi,
                'pagu_satuan' => $satuan,
                'pagu_total' => $paguKat,
                'realisasi' => (float) $keb['total'],
                'selisih' => $paguKat - (float) $keb['total'],
            ];
        }

        $totalPorsi = $porsiKecil + $porsiBesar;
        $operasional = $totalPorsi * $cfg['pagu_operasional'];
        $insentif = $totalPorsi * $cfg['pagu_insentif'];
        $totalBanper = $paguBahan + $operasional + $insentif;

            return [
                'mode' => $cfg['mode_regulasi'],
                'porsi_kecil' => $porsiKecil,
                'porsi_besar' => $porsiBesar,
                'porsi_3b' => $porsi3b,
                'total_porsi' => $totalPorsi,
                'pagu_bahan' => $paguBahan,
                'realisasi_bahan' => $realisasiBahan,
                'sisa_bahan' => $paguBahan - $realisasiBahan,
                'operasional' => $operasional,
                'insentif' => $insentif,
                'total_banper' => $totalBanper,
                'cfg' => $cfg,
                'rows' => $rows,
            ];
        });
    }

    /** Evaluasi kepatuhan GGL (Garam/Natrium & Lemak) sesuai Perban BGN 5/2026. */
    public static function cekGgl(array $komposisi, bool $isPre = false): array
    {
        $cfg = self::config();
        $total = $komposisi['total'] ?? [];
        $energi = max((float) ($total['energi'] ?? 0), 1.0);
        $lemakPct = (float) ($total['lemak'] ?? 0) * 9 / $energi * 100;
        $natrium = (float) ($total['natrium'] ?? 0);
        $serat = (float) ($total['serat'] ?? 0);

        $batasNa = $isPre ? (float) $cfg['natrium_max'] : (float) $cfg['batas_natrium_umum'];
        $batasLemak = (float) $cfg['batas_lemak_max'];
        $naAman = $natrium <= $batasNa;
        $lemakAman = $lemakPct <= $batasLemak;

        return [
            'natrium' => round($natrium, 0),
            'batas_natrium' => $batasNa,
            'natrium_aman' => $naAman,
            'lemak_pct' => round($lemakPct, 1),
            'batas_lemak' => $batasLemak,
            'lemak_aman' => $lemakAman,
            'serat' => round($serat, 1),
            'patuh' => $naAman && $lemakAman,
        ];
    }

    /** Status kepatuhan Sertifikat Laik Higiene Sanitasi (SLHS) SPPG. */
    public static function statusSlhs(): array
    {
        $cfg = self::config();
        $nomor = trim($cfg['slhs_nomor']);
        $berlaku = trim($cfg['slhs_berlaku']);

        if ($nomor === '' || $berlaku === '') {
            return ['kode' => 'belum', 'label' => 'SLHS belum diisi', 'cls' => 'orange', 'nomor' => $nomor, 'berlaku' => $berlaku, 'sisa_hari' => null];
        }

        try {
            $exp = Carbon::parse($berlaku)->endOfDay();
            $sisa = (int) now()->startOfDay()->diffInDays($exp->startOfDay(), false);
        } catch (\Throwable) {
            return ['kode' => 'belum', 'label' => 'Tanggal SLHS tidak valid', 'cls' => 'orange', 'nomor' => $nomor, 'berlaku' => $berlaku, 'sisa_hari' => null];
        }

        if ($sisa < 0) {
            return ['kode' => 'kedaluwarsa', 'label' => 'SLHS kedaluwarsa (risiko suspend)', 'cls' => 'red', 'nomor' => $nomor, 'berlaku' => $berlaku, 'sisa_hari' => $sisa];
        }
        if ($sisa <= 30) {
            return ['kode' => 'segera', 'label' => 'SLHS segera habis ('.$sisa.' hari lagi)', 'cls' => 'orange', 'nomor' => $nomor, 'berlaku' => $berlaku, 'sisa_hari' => $sisa];
        }

        return ['kode' => 'aktif', 'label' => 'SLHS aktif', 'cls' => 'green', 'nomor' => $nomor, 'berlaku' => $berlaku, 'sisa_hari' => $sisa];
    }
}
