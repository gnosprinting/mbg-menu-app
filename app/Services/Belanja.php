<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Belanja — jembatan antara komposisi gizi dan kebutuhan belanja dapur.
 * Menggunakan Memo per request agar harga beras, buffer, dan rekap penerima
 * hanya dibaca sekali dalam satu request.
 */
class Belanja
{
    /** Peta jumlah penerima aktif per kategori_id (1 query per request). */
    public static function penerimaAktifMap(): Collection
    {
        return Memo::remember('belanja.penerima_map', fn () => DB::table('penerima_kategori')
            ->whereNull('berlaku_sampai')
            ->selectRaw('kategori_id, SUM(jumlah) as j')
            ->groupBy('kategori_id')
            ->pluck('j', 'kategori_id'));
    }

    /** Harga beras putih acuan (1 query per request). */
    private static function hargaBeras(): int
    {
        return Memo::remember('belanja.harga_beras', fn () => (int) (DB::table('bahan')->where('nama', 'Beras putih')->value('harga') ?? 0));
    }

    /**
     * Kebutuhan bahan untuk satu kategori, satu hari, sejumlah porsi.
     * Aturan: nasi → beras (÷2,6), koreksi BDD, buffer 10%.
     */
    public static function kebutuhan(int $kategoriId, int $hari, int $porsi, ?int $siklusId = null): array
    {
        $siklusId = $siklusId ?: (int) Siklus::aktif()->id;

        return Memo::remember("belanja.keb.{$siklusId}.{$kategoriId}.{$hari}.{$porsi}", function () use ($kategoriId, $hari, $porsi, $siklusId) {
            $komp = Nutrition::komposisi($kategoriId, $hari, $siklusId);
            $buffer = 1 + ((float) Regulasi::setting('buffer_belanja', 10) / 100);
            $hargaBeras = self::hargaBeras();
            $rows = [];
            $total = 0;

            foreach ($komp['rows'] as $r) {
                $gramPorsi = $r['gram'];
                $harga = 0;
                $satuan = 'kg';
                $namaBeli = $r['nama'];
                $gramBeli = $gramPorsi;

                if ($r['nama'] === 'Nasi putih') {
                    $namaBeli = 'Beras putih';
                    $gramBeli = $gramPorsi / 2.6;
                    $harga = (int) ($r['harga'] ?? 0) ?: $hargaBeras;
                    $satuan = 'kg';
                } else {
                    $bdd = max((int) ($r['bdd'] ?? 100), 1);
                    $gramBeli = $gramPorsi * 100 / $bdd;
                    $harga = (int) ($r['harga'] ?? 0);
                    $satuan = $r['satuan'] ?? 'kg';
                }

                $qty = $gramBeli * $porsi / 1000 * $buffer;
                $subtotal = $qty * $harga;
                $total += $subtotal;

                $rows[] = [
                    'nama' => $namaBeli, 'gram_porsi' => $gramBeli, 'qty' => $qty, 'satuan' => $satuan,
                    'harga' => $harga, 'harga_porsi' => $porsi > 0 ? $subtotal / $porsi : 0,
                    'subtotal' => $subtotal,
                ];
            }

            return ['rows' => $rows, 'total' => $total];
        });
    }

    /** Rekap kebutuhan dan biaya seluruh kategori pada satu hari. */
    public static function perKategoriHariIni(int $hari, ?int $siklusId = null): array
    {
        $siklusId = $siklusId ?: (int) Siklus::aktif()->id;

        return Memo::remember("belanja.per_kat.{$siklusId}.{$hari}", function () use ($hari, $siklusId) {
            $kategori = Nutrition::allKategori();
            $penerima = self::penerimaAktifMap();
            $rows = [];
            $total = 0.0;

            foreach ($kategori as $k) {
                $porsi = (int) ($penerima[$k->id] ?? 0);
                if ($porsi <= 0) {
                    continue;
                }
                $b = self::kebutuhan($k->id, $hari, $porsi, $siklusId);
                $c = Nutrition::komposisi($k->id, $hari, $siklusId);
                $rows[] = [
                    'kategori' => $k->nama, 'porsi' => $porsi, 'energi' => $c['total']['energi'],
                    'protein' => $c['total']['protein'], 'capaian' => $c['pct']['energi'], 'belanja' => $b['total'],
                ];
                $total += $b['total'];
            }

            return ['rows' => $rows, 'total' => $total];
        });
    }

    /** Agregasi kebutuhan tiap bahan lintas semua kategori aktif pada satu hari. */
    public static function kebutuhanSemuaHari(int $hari, ?int $siklusId = null): array
    {
        $siklusId = $siklusId ?: (int) Siklus::aktif()->id;

        return Memo::remember("belanja.semua_hari.{$siklusId}.{$hari}", function () use ($hari, $siklusId) {
            $kategori = Nutrition::allKategori();
            $penerima = self::penerimaAktifMap();
            $pakai = [];

            foreach ($kategori as $k) {
                $porsi = (int) ($penerima[$k->id] ?? 0);
                if ($porsi <= 0) {
                    continue;
                }
                $b = self::kebutuhan($k->id, $hari, $porsi, $siklusId);
                foreach ($b['rows'] as $row) {
                    $key = mb_strtolower(trim($row['nama']));
                    $pakai[$key] = ($pakai[$key] ?? 0.0) + (float) $row['qty'];
                }
            }

            return $pakai;
        });
    }

    /** Total penerima aktif per kategori dari periode yang masih berlaku. */
    public static function totalPenerima(): array
    {
        return Memo::remember('belanja.total_penerima', function () {
            $per = DB::table('penerima_kategori as pk')
                ->join('kategori as k', 'k.id', '=', 'pk.kategori_id')
                ->whereNull('pk.berlaku_sampai')
                ->selectRaw('k.nama, k.kode, SUM(pk.jumlah) as jumlah')
                ->groupBy('k.id', 'k.nama', 'k.kode')->get();

            return [
                'total' => (int) $per->sum('jumlah'),
                'per_kategori' => $per,
            ];
        });
    }
}
