<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Nutrition — mesin perhitungan gizi (teroptimasi dengan memoization per request
 * dan batch loading agar perhitungan 13 kategori tidak memicu N+1 query).
 */
class Nutrition
{
    /** Seluruh kategori penerima manfaat (1 query per request). */
    public static function allKategori(): Collection
    {
        return Memo::remember('nutrition.kategori', fn () => DB::table('kategori')->orderBy('urutan')->get());
    }

    /** Seluruh profil porsi diindeks berdasarkan kategori_id (1 query per request). */
    public static function allProfiles(): array
    {
        return Memo::remember('nutrition.profiles', function () {
            $out = [];
            foreach (DB::table('profil_porsi')->get() as $p) {
                $out[(int) $p->kategori_id] = [
                    'pokok' => (float) $p->nasi, 'hewani' => (float) $p->hewani, 'nabati' => (float) $p->nabati,
                    'sayur' => (float) $p->sayur, 'buah' => (float) $p->buah, 'minyak' => (float) $p->minyak,
                    'bumbu' => (float) $p->garam, 'garam' => (float) $p->garam,
                ];
            }

            return $out;
        });
    }

    /** Profil gram basis (SD 1–3) yang menjadi acuan skala. */
    public static function baseProfile(): array
    {
        return Memo::remember('nutrition.base_profile', function () {
            $k = self::allKategori()->firstWhere('kode', 'SD13') ?? self::allKategori()->first();
            $profiles = self::allProfiles();

            return $k && isset($profiles[(int) $k->id]) ? $profiles[(int) $k->id] : [
                'pokok' => 145.0, 'hewani' => 45.0, 'nabati' => 35.0,
                'sayur' => 60.0, 'buah' => 70.0, 'minyak' => 5.0,
                'bumbu' => 0.8, 'garam' => 0.8,
            ];
        });
    }

    /** Profil gram satu kategori; fallback ke profil basis bila tidak ada. */
    public static function profile(int $kategoriId): array
    {
        return self::allProfiles()[$kategoriId] ?? self::baseProfile();
    }

    /** Daftar menu_hari untuk satu siklus diindeks berdasarkan nomor hari (1 query per siklus). */
    private static function menuHariBySiklus(int $siklusId): Collection
    {
        return Memo::remember("nutrition.mh.{$siklusId}", fn () => DB::table('menu_hari')
            ->where('siklus_id', $siklusId)->get()->keyBy('hari'));
    }

    /** Ambil bahan menu satu hari beserta nilai gizi dan harga efektif (batch per siklus). */
    public static function menu(int $hari, ?int $siklusId = null): Collection
    {
        $siklusId = $siklusId ?: (int) Siklus::aktif()->id;
        $mh = self::menuHariBySiklus($siklusId)->get($hari);
        if (! $mh) {
            return collect();
        }

        $allByMh = Memo::remember("nutrition.mb.{$siklusId}", function () use ($siklusId) {
            $mhIds = self::menuHariBySiklus($siklusId)->pluck('id')->all();
            if (empty($mhIds)) {
                return collect();
            }

            return DB::table('menu_bahan as mb')
                ->join('bahan as b', 'b.id', '=', 'mb.bahan_id')
                ->leftJoin('bahan_versi as v', 'v.id', '=', 'mb.bahan_versi_id')
                ->whereIn('mb.menu_hari_id', $mhIds)
                ->orderByRaw("CASE mb.peran WHEN 'pokok' THEN 1 WHEN 'hewani' THEN 2 WHEN 'nabati' THEN 3 WHEN 'sayur' THEN 4 WHEN 'buah' THEN 5 WHEN 'minyak' THEN 6 ELSE 7 END")
                ->get([
                    'mb.id', 'mb.menu_hari_id', 'mb.gram', 'mb.peran', 'b.nama', 'b.kelompok', 'b.sp_label', 'b.urt_label',
                    DB::raw('COALESCE(v.energi, b.energi) as energi'),
                    DB::raw('COALESCE(v.protein, b.protein) as protein'),
                    DB::raw('COALESCE(v.lemak, b.lemak) as lemak'),
                    DB::raw('COALESCE(v.kh, b.kh) as kh'),
                    DB::raw('COALESCE(v.natrium, b.natrium) as natrium'),
                    DB::raw('COALESCE(v.serat, b.serat) as serat'),
                    DB::raw('COALESCE(v.vit_a, b.vit_a, 0) as vit_a'),
                    DB::raw('COALESCE(v.vit_b, b.vit_b, 0) as vit_b'),
                    DB::raw('COALESCE(v.bdd, b.bdd) as bdd'),
                    DB::raw('COALESCE(mb.harga_beli, v.harga, b.harga) as harga'),
                    DB::raw('COALESCE(v.satuan, b.satuan) as satuan'),
                    'mb.bahan_versi_id',
                ])->groupBy('menu_hari_id');
        });

        return $allByMh->get($mh->id, collect());
    }

    /** Bahan tambahan 3B per siklus (batch 1 query per siklus). */
    private static function tambahan(int $siklusId, int $menuHariId, int $kategoriId): Collection
    {
        $all = Memo::remember("nutrition.mt.{$siklusId}", function () use ($siklusId) {
            $mhIds = self::menuHariBySiklus($siklusId)->pluck('id')->all();
            if (empty($mhIds)) {
                return collect();
            }

            return DB::table('menu_tambahan as mt')
                ->join('bahan as b', 'b.id', '=', 'mt.bahan_id')
                ->leftJoin('bahan_versi as v', function ($join) {
                    $join->on('v.bahan_id', '=', 'b.id')->whereNull('v.berlaku_sampai');
                })
                ->whereIn('mt.menu_hari_id', $mhIds)
                ->orderBy('mt.id')
                ->get([
                    'mt.id', 'mt.menu_hari_id', 'mt.kategori_id', 'mt.gram', 'mt.metode', 'mt.catatan',
                    'b.nama', 'b.kelompok', 'b.sp_label', 'b.urt_label',
                    DB::raw('COALESCE(v.energi, b.energi) as energi'),
                    DB::raw('COALESCE(v.protein, b.protein) as protein'),
                    DB::raw('COALESCE(v.lemak, b.lemak) as lemak'),
                    DB::raw('COALESCE(v.kh, b.kh) as kh'),
                    DB::raw('COALESCE(v.natrium, b.natrium) as natrium'),
                    DB::raw('COALESCE(v.serat, b.serat) as serat'),
                    DB::raw('COALESCE(v.vit_a, b.vit_a, 0) as vit_a'),
                    DB::raw('COALESCE(v.vit_b, b.vit_b, 0) as vit_b'),
                    DB::raw('COALESCE(v.bdd, b.bdd) as bdd'),
                    DB::raw('COALESCE(v.harga, b.harga) as harga'),
                    DB::raw('COALESCE(v.satuan, b.satuan) as satuan'),
                ])->groupBy(fn ($r) => $r->menu_hari_id.':'.$r->kategori_id);
        });

        return $all->get($menuHariId.':'.$kategoriId, collect());
    }

    /**
     * Hitung komposisi satu kategori untuk satu hari.
     * Gram menu disimpan untuk profil basis (SD 1–3), lalu diskalakan per peran.
     */
    public static function komposisi(int $kategoriId, int $hari, ?int $siklusId = null): array
    {
        $siklusId = $siklusId ?: (int) Siklus::aktif()->id;

        return Memo::remember("nutrition.komp.{$siklusId}.{$kategoriId}.{$hari}", function () use ($kategoriId, $hari, $siklusId) {
            $versi = Memo::remember('cache.version', fn () => (int) Cache::get('mbg.cache_version', 1));
            $key = "nutrisi:v{$versi}:k{$kategoriId}:h{$hari}:s{$siklusId}";
            $cached = Cache::get($key);
            if (is_string($cached)) {
                $data = json_decode($cached, true);
                if (is_array($data) && isset($data['rows'])) {
                    return $data;
                }
            }

            $base = self::baseProfile();
            $prof = self::profile($kategoriId);
            $target = self::target($kategoriId);
            $menuHari = self::menuHariBySiklus($siklusId)->get($hari);
            $rows = [];
            $t = ['gram' => 0, 'energi' => 0, 'protein' => 0, 'lemak' => 0, 'kh' => 0, 'natrium' => 0, 'serat' => 0, 'vit_a' => 0, 'vit_b' => 0];

            foreach (self::menu($hari, $siklusId) as $m) {
                $peran = $m->peran === 'bumbu' ? 'bumbu' : $m->peran;
                $rasio = ($base[$peran] ?? 0) > 0 ? ($prof[$peran] ?? 0) / $base[$peran] : 1;
                $gram = (float) $m->gram * $rasio;

                $e = $gram / 100 * (float) $m->energi;
                $p = $gram / 100 * (float) $m->protein;
                $l = $gram / 100 * (float) $m->lemak;
                $k = $gram / 100 * (float) $m->kh;
                $na = $gram / 100 * (float) $m->natrium;
                $fi = $gram / 100 * (float) $m->serat;
                $va = $gram / 100 * (float) ($m->vit_a ?? 0);
                $vb = $gram / 100 * (float) ($m->vit_b ?? 0);

                $rows[] = [
                    'nama' => $m->nama, 'kelompok' => $m->kelompok, 'peran' => $m->peran,
                    'sp' => $m->sp_label, 'urt' => $m->urt_label, 'gram' => $gram,
                    'energi' => $e, 'protein' => $p, 'lemak' => $l, 'kh' => $k, 'natrium' => $na,
                    'serat' => $fi, 'vit_a' => $va, 'vit_b' => $vb,
                    'bdd' => (float) ($m->bdd ?? 100), 'harga' => (int) ($m->harga ?? 0),
                    'satuan' => $m->satuan ?? 'kg',
                ];

                $t['gram'] += $gram; $t['energi'] += $e; $t['protein'] += $p;
                $t['lemak'] += $l; $t['kh'] += $k; $t['natrium'] += $na; $t['serat'] += $fi;
                $t['vit_a'] += $va; $t['vit_b'] += $vb;
            }

            if ($menuHari) {
                foreach (self::tambahan($siklusId, (int) $menuHari->id, $kategoriId) as $s) {
                    $gram = (float) $s->gram;
                    $e = $gram / 100 * (float) $s->energi;
                    $p = $gram / 100 * (float) $s->protein;
                    $l = $gram / 100 * (float) $s->lemak;
                    $k = $gram / 100 * (float) $s->kh;
                    $na = $gram / 100 * (float) $s->natrium;
                    $fi = $gram / 100 * (float) $s->serat;
                    $va = $gram / 100 * (float) ($s->vit_a ?? 0);
                    $vb = $gram / 100 * (float) ($s->vit_b ?? 0);

                    $rows[] = [
                        'nama' => $s->nama, 'kelompok' => $s->kelompok, 'peran' => 'tambahan',
                        'sp' => $s->sp_label, 'urt' => $s->urt_label, 'gram' => $gram,
                        'energi' => $e, 'protein' => $p, 'lemak' => $l, 'kh' => $k, 'natrium' => $na,
                        'serat' => $fi, 'vit_a' => $va, 'vit_b' => $vb,
                        'bdd' => (float) ($s->bdd ?? 100), 'harga' => (int) ($s->harga ?? 0),
                        'satuan' => $s->satuan ?? 'kg', 'metode' => $s->metode, 'catatan' => $s->catatan,
                    ];

                    $t['gram'] += $gram; $t['energi'] += $e; $t['protein'] += $p;
                    $t['lemak'] += $l; $t['kh'] += $k; $t['natrium'] += $na; $t['serat'] += $fi;
                    $t['vit_a'] += $va; $t['vit_b'] += $vb;
                }
            }

            $pct = fn ($v, $tgt) => $tgt > 0 ? $v / $tgt * 100 : 0;

            $result = ['rows' => $rows, 'total' => $t, 'target' => $target, 'pct' => [
                'energi' => $pct($t['energi'], $target['energi']),
                'protein' => $pct($t['protein'], $target['protein']),
                'lemak' => $pct($t['lemak'], $target['lemak']),
                'kh' => $pct($t['kh'], $target['kh']),
            ]];

            Cache::put($key, json_encode($result), 600);

            return $result;
        });
    }

    /** Hitung target 30% AKG (atau target khusus kategori). */
    public static function target(int $kategoriId): array
    {
        return Memo::remember("nutrition.target.{$kategoriId}", function () use ($kategoriId) {
            $k = self::allKategori()->firstWhere('id', $kategoriId)
                ?? DB::table('kategori')->where('id', $kategoriId)->first();
            $persen = (float) Regulasi::setting('target_persen', 30) / 100;

            return [
                'energi' => $k->target_energi ?? (float) $k->akg_energi * $persen,
                'protein' => $k->target_protein ?? (float) $k->akg_protein * $persen,
                'lemak' => (float) ($k->akg_lemak ?? 0) * $persen,
                'kh' => (float) ($k->akg_kh ?? 0) * $persen,
                'akg_energi' => (float) $k->akg_energi,
                'akg_protein' => (float) $k->akg_protein,
                'akg_lemak' => (float) ($k->akg_lemak ?? 0),
                'akg_kh' => (float) ($k->akg_kh ?? 0),
            ];
        });
    }

    /** Klasifikasikan capaian gizi menjadi kurang/waspada/aman/lebih/tinggi. */
    public static function status(float $pct): string
    {
        return match (true) {
            $pct < 75 => 'kurang',
            $pct < 90 => 'waspada',
            $pct <= 115 => 'aman',
            $pct <= 130 => 'lebih',
            default => 'tinggi',
        };
    }
}
