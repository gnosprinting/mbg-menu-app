<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SuhuHaccp — evaluator suhu/CCP otomatis (SOP BGN 2026 & Perban BGN 4/2026),
 * agregator laporan Pilot Project Pemantauan Suhu (6 bagian), Suhu Ruang Periodik,
 * dan mesin generator Rencana HACCP 12 Langkah Otomatis (Codex CXC 1-1969 rev. 2022).
 */
class SuhuHaccp
{
    public const TAHAP_LABELS = [
        'masak' => 'Setelah Matang',
        'pendinginan' => 'Proses Pendinginan (Resting)',
        'pemorsian' => 'Pemorsian / Masuk Ompreng',
    ];

    public const RUANG_RULES = [
        'freezer' => ['label' => 'Freezer (Beku)', 'batas_label' => '≤ -18 °C', 'min' => null, 'max' => -18.0, 'warn_max' => -16.0],
        'chiller' => ['label' => 'Chiller (Dingin)', 'batas_label' => '0 – 5 °C (ideal ≤ 4 °C)', 'min' => 0.0, 'max' => 5.0, 'warn_max' => 4.0],
        'gudang_kering' => ['label' => 'Gudang Bahan Kering', 'batas_label' => '< 25 °C', 'min' => null, 'max' => 25.0, 'warn_max' => 24.0],
        'ruang_pendingin' => ['label' => 'Ruang Pendingin AC (SOP #22)', 'batas_label' => '< 20 °C', 'min' => null, 'max' => 20.0, 'warn_max' => 19.0],
    ];

    /** Hitung rata-rata 1..3 titik suhu yang terisi; null bila semua kosong. */
    public static function rataTitik(?float $t1, ?float $t2, ?float $t3): ?float
    {
        $vals = array_values(array_filter([$t1, $t2, $t3], fn ($v) => $v !== null));
        if (empty($vals)) {
            return null;
        }

        return round(array_sum($vals) / count($vals), 1);
    }

    /**
     * Evaluasi status CCP & Danger Zone (5–60 °C) untuk 1 baris pemantauan suhu makanan.
     *
     * @return array{status:string, pesan:string, badge:string}
     */
    public static function evaluasiSuhuMakanan(
        string $tahap,
        string $kategoriMenu,
        ?float $rataAkhir,
        ?int $durasiMenit = null,
        ?float $suhuRuang = null
    ): array {
        $isBuah = stripos($kategoriMenu, 'buah') !== false;
        if ($isBuah) {
            if ($rataAkhir !== null && $rataAkhir > 28.0) {
                return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Buah segar terlalu hangat (> 28 °C), simpan di ruang sejuk'];
            }

            return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Buah segar (PRP dipantau ketat)'];
        }

        if ($rataAkhir === null) {
            return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Belum ada angka suhu tercatat'];
        }

        if ($tahap === 'masak') {
            $batas = stripos($kategoriMenu, 'ikan') !== false ? 63.0 : 75.0;
            if ($rataAkhir < $batas) {
                return [
                    'status' => 'deviasi',
                    'badge' => 'red',
                    'pesan' => 'Suhu inti < '.$batas.' °C (CCP 3). Lanjutkan pemasakan hingga mencapai ≥ '.$batas.' °C.',
                ];
            }

            return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Memenuhi batas masak CCP 3 (≥ '.$batas.' °C)'];
        }

        if ($tahap === 'pendinginan') {
            if ($durasiMenit !== null && $durasiMenit > 60) {
                return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Durasi resting > 60 menit (SOP #22 CCP 4). Segera percepat pemorsian atau evaluasi kelayakan.'];
            }
            if ($suhuRuang !== null && $suhuRuang >= 20.0) {
                return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Suhu ruang pendingin ≥ 20 °C (target AC < 20 °C per SOP #22).'];
            }
            if ($rataAkhir >= 5.0 && $rataAkhir <= 60.0) {
                return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Masuk Zona Bahaya (5–60 °C). Segera porsikan & patuhi batas Golden Hour 4 jam.'];
            }
            if ($rataAkhir > 60.0 && $rataAkhir <= 66.0) {
                return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Optimal 63–65 °C — siap masuk tahap pemorsian!'];
            }

            return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Pendinginan aman (> 60 °C, cek ulang tiap 10 menit)'];
        }

        // pemorsian
        if ($suhuRuang !== null && $suhuRuang > 30.0) {
            return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Suhu ruang pemorsian > 30 °C (batas CCP 5 ≤ 30 °C).'];
        }
        if ($rataAkhir >= 5.0 && $rataAkhir < 60.0) {
            return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Di Zona Bahaya (5–60 °C): pastikan dikonsumsi ≤ 4 jam sejak matang (Golden Hour).'];
        }

        return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Pemorsian aman (≥ 60 °C, CCP 5 terjaga)'];
    }

    /** Evaluasi suhu ruang / chiller / freezer sesuai SOP #22 & #38. */
    public static function evaluasiSuhuRuang(string $jenisRuang, ?float $suhu, bool $libur = false): array
    {
        if ($libur) {
            return ['status' => 'aman', 'badge' => 'sky', 'pesan' => 'Hari libur operasional'];
        }
        if ($suhu === null) {
            return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Suhu belum diisi'];
        }
        $r = self::RUANG_RULES[$jenisRuang] ?? self::RUANG_RULES['freezer'];

        if ($jenisRuang === 'freezer') {
            if ($suhu <= -18.0) {
                return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai CCP 2 (≤ -18 °C)'];
            }
            if ($suhu <= -16.0) {
                return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Sedikit hangat (> -18 °C), cek pintu & termostat'];
            }

            return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Deviasi Freezer (> -16 °C), segera pindahkan stok beku'];
        }

        if ($jenisRuang === 'chiller') {
            if ($suhu >= 0.0 && $suhu <= 4.0) {
                return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai CCP 2 (0–4 °C)'];
            }
            if ($suhu > 4.0 && $suhu <= 5.0) {
                return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Mendekati batas atas (4–5 °C)'];
            }

            return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Di luar rentang Chiller (0–5 °C)'];
        }

        if ($r['max'] !== null && $suhu >= $r['max']) {
            return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Melebihi batas ('.$r['batas_label'].')'];
        }

        return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai standar ('.$r['batas_label'].')'];
    }

    /** Evaluasi kalibrasi termometer (Ice Point 0 °C) atau timbangan (SOP #21). */
    public static function evaluasiKalibrasi(string $jenisAlat, float $acuan, float $ukur, ?float $toleransi = null): array
    {
        $selisih = round($ukur - $acuan, 2);
        if ($toleransi === null) {
            $toleransi = match ($jenisAlat) {
                'termometer' => 0.5,
                'timbangan_duduk' => 5.0,
                default => 1.0,
            };
        }
        $akurat = abs($selisih) <= $toleransi;

        return [
            'selisih' => $selisih,
            'toleransi' => $toleransi,
            'hasil' => $akurat ? 'akurat' : 'tidak_akurat',
        ];
    }

    /** Validasi tanggal format YYYY-MM-DD agar parameter query buruk tidak memicu HTTP 500. */
    public static function safeDate(?string $val, ?string $fallback = null): string
    {
        $fb = $fallback ?? now()->toDateString();
        $v = trim((string) $val);
        if ($v === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $fb;
        }
        try {
            $c = Carbon::createFromFormat('Y-m-d', $v);

            return $c && $c->format('Y-m-d') === $v ? $v : $fb;
        } catch (\Throwable) {
            return $fb;
        }
    }

    /** Konversi file gambar lokal di storage/app/public menjadi data URI base64 untuk DomPDF. */
    public static function fotoBase64(?string $relPath): ?string
    {
        if (! $relPath) {
            return null;
        }
        $baseDir = realpath(storage_path('app/public'));
        $full = realpath(storage_path('app/public/'.ltrim($relPath, '/')));
        if (! $baseDir || ! $full || ! str_starts_with($full, $baseDir.DIRECTORY_SEPARATOR)) {
            return null;
        }
        if (! is_file($full) || filesize($full) > 2 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return null;
        }
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($full));
    }

    /** Ambil daftar komponen menu hari ini dari siklus aktif untuk prefill cepat di HP. */
    public static function komponenMenuHari(int $hari): array
    {
        $siklus = Siklus::aktif();
        $mh = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hari)->first();
        if (! $mh) {
            return [];
        }
        $rows = DB::table('menu_bahan as mb')
            ->join('bahan as b', 'b.id', '=', 'mb.bahan_id')
            ->where('mb.menu_hari_id', $mh->id)
            ->get(['mb.peran', 'b.nama']);

        $labelPeran = [
            'pokok' => 'Karbohidrat',
            'hewani' => 'Protein Hewani',
            'nabati' => 'Protein Nabati',
            'sayur' => 'Serat / Sayur',
            'buah' => 'Buah',
        ];

        $out = [];
        foreach ($labelPeran as $kode => $katLabel) {
            $items = $rows->where('peran', $kode)->pluck('nama')->unique()->values()->all();
            if (! empty($items)) {
                $out[] = [
                    'kategori_menu' => $katLabel,
                    'nama_menu' => implode(', ', array_slice($items, 0, 3)),
                ];
            }
        }

        return $out;
    }

    /** Agregasi lengkap data PDF Laporan Pemantauan Suhu Harian (6 Bagian Pilot Project BGN). */
    public static function dataLaporanHarian(string $tanggal, bool $includeFoto = true): array
    {
        $makanan = Schema::hasTable('suhu_makanan_log')
            ? DB::table('suhu_makanan_log')->where('tanggal', $tanggal)->orderBy('kloter')->orderBy('id')->get()
            : collect();

        $distribusi = Schema::hasTable('suhu_distribusi_log')
            ? DB::table('suhu_distribusi_log')->where('tanggal', $tanggal)->orderBy('id')->get()
            : collect();

        $kendala = Schema::hasTable('haccp_catatan_harian')
            ? (string) (DB::table('haccp_catatan_harian')->where('tanggal', $tanggal)->value('kendala') ?? '')
            : '';

        $gh = GoldenHour::batchDetail(null, $tanggal);
        $totalPm = (int) (Belanja::totalPenerima()['total'] ?? 0);
        $menuList = $makanan->pluck('nama_menu')->unique()->values()->all();
        if (empty($menuList)) {
            $siklus = Siklus::aktif();
            $hariKe = max(1, ((int) Carbon::parse($tanggal)->dayOfWeekIso) % max(1, $siklus->jumlah_hari) ?: 1);
            $menuNama = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hariKe)->value('nama') ?: '—';
        } else {
            $menuNama = implode(', ', array_slice($menuList, 0, 8));
        }

        $fotos = [];
        if ($includeFoto) {
            foreach ($makanan as $row) {
                foreach (['u1', 'u2', 'u3'] as $u) {
                    $col = $u.'_foto';
                    if (! empty($row->$col)) {
                        $b64 = self::fotoBase64($row->$col);
                        if ($b64) {
                            $fotos[] = [
                                'judul' => ($row->nama_menu).' · '.(self::TAHAP_LABELS[$row->tahap] ?? $row->tahap).' ('.strtoupper($u).')',
                                'sub' => ($row->{$u.'_waktu'} ?: '—').' · '.($row->{$u.'_rata'} !== null ? number_format((float) $row->{$u.'_rata'}, 1, ',', '.').' °C' : '—'),
                                'src' => $b64,
                            ];
                        }
                    }
                }
            }
            foreach ($distribusi as $d) {
                if (! empty($d->foto)) {
                    $b64 = self::fotoBase64($d->foto);
                    if ($b64) {
                        $fotos[] = [
                            'judul' => 'Tiba Sekolah: '.$d->nama_sekolah,
                            'sub' => ($d->waktu_tiba ?: '—').' · '.($d->suhu_tiba !== null ? number_format((float) $d->suhu_tiba, 1, ',', '.').' °C' : '—'),
                            'src' => $b64,
                        ];
                    }
                }
            }
        }

        return [
            'tanggal' => $tanggal,
            'menuNama' => $menuNama,
            'totalPm' => $totalPm,
            'goldenHour' => $gh,
            'masak' => $makanan->where('tahap', 'masak')->values(),
            'pendinginan' => $makanan->where('tahap', 'pendinginan')->values(),
            'pemorsian' => $makanan->where('tahap', 'pemorsian')->values(),
            'distribusi' => $distribusi,
            'kendala' => $kendala,
            'fotos' => $fotos,
        ];
    }

    /** Agregasi data PDF Laporan Suhu Ruang / Freezer Periodik. */
    public static function dataLaporanRuang(string $jenisRuang, string $dari, string $sampai, bool $includeFoto = true): array
    {
        $rows = Schema::hasTable('suhu_ruang_log')
            ? DB::table('suhu_ruang_log')
                ->where('jenis_ruang', $jenisRuang)
                ->whereBetween('tanggal', [$dari, $sampai])
                ->orderBy('tanggal')
                ->orderBy('sesi')
                ->orderBy('jam')
                ->get()
            : collect();

        $rows = $rows->map(function ($r) use ($includeFoto) {
            $r->foto_src = ($includeFoto && ! empty($r->foto)) ? self::fotoBase64($r->foto) : null;

            return $r;
        });

        $rule = self::RUANG_RULES[$jenisRuang] ?? self::RUANG_RULES['freezer'];

        return [
            'jenisRuang' => $jenisRuang,
            'rule' => $rule,
            'dari' => $dari,
            'sampai' => $sampai,
            'periodeLabel' => $rows->first()->periode ?? 'Periode 1',
            'namaUnit' => $rows->first()->nama_unit ?? $rule['label'],
            'rows' => $rows,
        ];
    }

    /**
     * Rule Engine Analisis Bahaya Otomatis per Bahan (Prinsip 1 / Langkah 6a).
     * Memetakan kelompok bahan & alergen dari database ke risiko Biologis/Kimia/Fisik & CCP.
     */
    public static function analisisBahayaBahan(object $bahan, array $alergenList): array
    {
        $nama = strtolower((string) $bahan->nama);
        $kel = strtolower((string) ($bahan->kelompok ?? ''));

        $simpan = 'Gudang Kering';
        $bio = 'Rendah — bahan kering / olahan stabil';
        $kim = 'Rendah — residu alami / BTP sesuai standar';
        $fis = 'Rendah — serpihan kemasan / debu';
        $kendali = 'PRP — inspeksi penerimaan & FIFO';
        $catatan = 'Terkendali PRP';
        $perluCek = false;

        if (str_contains($kel, 'daging') || str_contains($kel, 'unggas') || str_contains($nama, 'ayam') || str_contains($nama, 'daging') || str_contains($nama, 'sapi')) {
            $simpan = 'Chiller / Freezer';
            $bio = 'Tinggi — Salmonella, Campylobacter, E. coli';
            $kim = 'Sedang — residu antibiotik / formalin';
            $fis = 'Sedang — serpihan tulang / plastik';
            $kendali = 'CCP 1 Penerimaan, CCP 2 Simpan, CCP 3 Pemasakan (≥ 75 °C)';
            $catatan = 'Masuk CCP 3';
        } elseif (str_contains($kel, 'ikan') || str_contains($nama, 'ikan') || str_contains($nama, 'lele') || str_contains($nama, 'udang') || str_contains($nama, 'teri')) {
            $simpan = 'Chiller / Freezer';
            $bio = 'Tinggi — Vibrio, Salmonella, histamin';
            $kim = 'Tinggi — potensi formalin / logam berat';
            $fis = 'Tinggi — duri / tulang ikan';
            $kendali = 'CCP 1 Penerimaan, CCP 2 Simpan, CCP 3 Pemasakan & sortir duri';
            $catatan = 'Masuk CCP 1 & 3';
        } elseif (str_contains($kel, 'telur') || str_contains($nama, 'telur')) {
            $simpan = 'Chiller / Sejuk';
            $bio = 'Tinggi — Salmonella Enteritidis';
            $kim = 'Rendah';
            $fis = 'Sedang — pecahan cangkang telur';
            $kendali = 'CCP 3 Pemasakan matang sempurna (≥ 75 °C)';
            $catatan = 'Masuk CCP 3';
        } elseif (str_contains($nama, 'tahu') || str_contains($nama, 'tempe') || str_contains($nama, 'mie') || str_contains($nama, 'bakso')) {
            $simpan = 'Chiller';
            $bio = 'Sedang — pertumbuhan bakteri pembusuk';
            $kim = 'Tinggi — potensi formalin / boraks pada pemasok non-terverifikasi';
            $fis = 'Rendah';
            $kendali = 'CCP 1 Penerimaan (pemasok tetap + uji cepat) & CCP 3 Masak';
            $catatan = 'Masuk CCP 1';
        } elseif (str_contains($kel, 'buah') || str_contains($nama, 'pisang') || str_contains($nama, 'jeruk') || str_contains($nama, 'semangka') || str_contains($nama, 'melon') || str_contains($nama, 'apel') || str_contains($nama, 'anggur')) {
            $simpan = 'Gudang Basah / Chiller';
            $bio = 'Tinggi — cemaran permukaan (buah tidak dimasak)';
            $kim = 'Sedang — residu pestisida';
            $fis = 'Rendah — tanah / tangkai';
            $kendali = 'PRP dipantau ketat — cuci air mengalir food grade, talenan khusus buah';
            $catatan = 'PRP Ketat';
        } elseif (str_contains($kel, 'sayur')) {
            $simpan = 'Chiller / Gudang Basah';
            $bio = 'Sedang — bakteri tanah & parasit';
            $kim = 'Sedang — residu pestisida';
            $fis = 'Sedang — tanah / ulat / kerikil';
            $kendali = 'Cuci bersih air mengalir & CCP 3 Pemasakan';
            $catatan = 'PRP & CCP 3';
        } elseif (str_contains($kel, 'susu') || str_contains($nama, 'susu') || str_contains($nama, 'keju') || str_contains($nama, 'yogurt')) {
            $simpan = 'Chiller (0–4 °C)';
            $bio = 'Tinggi — Listeria, Staphylococcus, pembusukan rantai dingin';
            $kim = 'Rendah';
            $fis = 'Rendah';
            $kendali = 'CCP 1 Penerimaan dingin & CCP 2 Penyimpanan Chiller 0–4 °C';
            $catatan = 'Masuk CCP 1 & 2';
        } elseif (str_contains($kel, 'serealia') || str_contains($nama, 'beras') || str_contains($nama, 'nasi') || str_contains($nama, 'tepung')) {
            $simpan = 'Gudang Kering (< 25 °C)';
            $bio = 'Sedang — Bacillus cereus (nasi matang pada zona bahaya)';
            $kim = 'Rendah — mikotoksin bila lembap';
            $fis = 'Sedang — kerikil / kutu beras';
            $kendali = 'Sortir, simpan kering FIFO, CCP 3 Masak & CCP 4/6 Golden Hour 4 jam';
            $catatan = 'CCP 3 & 6';
        } else {
            $perluCek = true;
            $catatan = 'Perkiraan otomatis (perlu verifikasi Tim)';
        }

        if (! empty($alergenList)) {
            $kim = 'Alergen: '.implode(', ', $alergenList).' · '.$kim;
        }

        return [
            'nama' => $bahan->nama,
            'kelompok' => $bahan->kelompok,
            'simpan' => $simpan,
            'biologis' => $bio,
            'kimia' => $kim,
            'fisik' => $fis,
            'pengendalian' => $kendali,
            'catatan' => $catatan,
            'perlu_cek' => $perluCek,
            'alergen' => $alergenList,
        ];
    }

    /**
     * Muat checklist harian otomatis dari template SOP BGN + auto-sinkron nilai aktual dari
     * tab Suhu Makanan, Suhu Ruang, Distribusi, Kalibrasi, Bank Sampel & Organoleptik pada tanggal tersebut.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function checklistOtomatisHari(string $tanggal): array
    {
        if (! Schema::hasTable('haccp_checklist_template')) {
            return [];
        }

        $templates = DB::table('haccp_checklist_template')
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        if ($templates->isEmpty()) {
            return [];
        }

        $savedRows = DB::table('haccp_log')->whereDate('tanggal', $tanggal)->get();
        $savedByTpl = $savedRows->whereNotNull('template_id')->keyBy('template_id');
        $savedByName = $savedRows->keyBy(fn ($r) => mb_strtolower(trim((string) $r->titik_kontrol)));

        // Kumpulkan data aktual harian dari modul lain (sekali query per tabel)
        $mkn = Schema::hasTable('suhu_makanan_log')
            ? DB::table('suhu_makanan_log')->whereDate('tanggal', $tanggal)->get()
            : collect();
        $ruang = Schema::hasTable('suhu_ruang_log')
            ? DB::table('suhu_ruang_log')->whereDate('tanggal', $tanggal)->where('libur', false)->get()
            : collect();
        $dist = Schema::hasTable('suhu_distribusi_log')
            ? DB::table('suhu_distribusi_log')->whereDate('tanggal', $tanggal)->get()
            : collect();
        $kal = Schema::hasTable('kalibrasi_alat_log')
            ? DB::table('kalibrasi_alat_log')->whereDate('tanggal', $tanggal)->get()
            : collect();
        $smp = Schema::hasTable('bank_sampel_log')
            ? DB::table('bank_sampel_log')->whereDate('tanggal', $tanggal)->get()
            : collect();
        $org = Schema::hasTable('organoleptik_log')
            ? DB::table('organoleptik_log')->whereDate('tanggal', $tanggal)->get()
            : collect();

        $fmtSuhu = fn ($v) => number_format((float) $v, 1, ',', '.').' °C';

        $autoMap = [];

        if ($ruang->isNotEmpty()) {
            $parts = [];
            foreach ($ruang->groupBy('jenis_ruang') as $j => $grp) {
                $avg = $grp->avg('suhu');
                $parts[] = ucfirst(str_replace('_', ' ', (string) $j)).' '.$fmtSuhu($avg);
            }
            $adaDev = $ruang->contains(fn ($r) => $r->status === 'deviasi');
            $autoMap['suhu_ruang'] = [
                'nilai' => implode(' · ', array_slice($parts, 0, 2)).' ('.$ruang->count().' cek)',
                'status' => $adaDev ? 'deviasi' : 'aman',
                'sumber' => 'Auto: Tab Suhu Ruang',
            ];
        }

        foreach (['masak' => 'suhu_masak', 'pendinginan' => 'suhu_pendinginan', 'pemorsian' => 'suhu_pemorsian'] as $tahap => $key) {
            $sub = $mkn->where('tahap', $tahap);
            if ($sub->isNotEmpty()) {
                $ratas = $sub->map(fn ($r) => $r->u3_rata ?? $r->u2_rata ?? $r->u1_rata)->filter(fn ($v) => $v !== null);
                $adaDev = $sub->contains(fn ($r) => $r->status === 'deviasi');
                $ringkas = $ratas->isNotEmpty()
                    ? ($ratas->count() === 1 ? $fmtSuhu($ratas->first()) : $fmtSuhu($ratas->min()).'–'.$fmtSuhu($ratas->max()))
                    : 'Tercatat';
                $autoMap[$key] = [
                    'nilai' => $sub->count().' menu · '.$ringkas,
                    'status' => $adaDev ? 'deviasi' : 'aman',
                    'sumber' => 'Auto: Tab Suhu Makanan',
                ];
            }
        }

        if ($dist->isNotEmpty()) {
            $adaDev = $dist->contains(fn ($r) => $r->status === 'deviasi');
            $maxDur = $dist->max('durasi_menit');
            $minSuhu = $dist->whereNotNull('suhu_tiba')->min('suhu_tiba');
            $autoMap['distribusi'] = [
                'nilai' => $dist->count().' sekolah'.($maxDur !== null ? ' · maks '.$maxDur.' mnt' : '').($minSuhu !== null ? ' · min '.$fmtSuhu($minSuhu) : ''),
                'status' => $adaDev ? 'deviasi' : 'aman',
                'sumber' => 'Auto: Tab Distribusi',
            ];
        }

        if ($kal->isNotEmpty()) {
            $akurat = $kal->where('hasil', 'akurat')->count();
            $adaTidak = $kal->where('hasil', 'tidak_akurat')->count() > 0;
            $autoMap['kalibrasi'] = [
                'nilai' => $kal->count().' alat dicek ('.$akurat.' akurat)',
                'status' => $adaTidak ? 'deviasi' : 'aman',
                'sumber' => 'Auto: Tab Kalibrasi',
            ];
        }

        if ($smp->isNotEmpty() || $org->isNotEmpty()) {
            $adaTidakAman = $org->contains(fn ($r) => $r->kesimpulan === 'tidak_aman');
            $autoMap['sampel_org'] = [
                'nilai' => $smp->count().' sampel · '.$org->count().' uji organoleptik',
                'status' => $adaTidakAman ? 'deviasi' : 'aman',
                'sumber' => 'Auto: Tab Sampel & Org.',
            ];
        }

        $out = [];
        foreach ($templates as $tpl) {
            $saved = $savedByTpl->get($tpl->id) ?? $savedByName->get(mb_strtolower(trim((string) $tpl->titik_kontrol)));
            $auto = ($tpl->sumber_auto && isset($autoMap[$tpl->sumber_auto])) ? $autoMap[$tpl->sumber_auto] : null;

            $out[] = [
                'template_id' => $tpl->id,
                'kode' => $tpl->kode,
                'titik_kontrol' => $tpl->titik_kontrol,
                'batas' => $tpl->batas,
                'sumber_auto' => $tpl->sumber_auto,
                'auto_sumber_label' => $auto['sumber'] ?? null,
                'saved' => (bool) $saved,
                'log_id' => $saved->id ?? null,
                'nilai' => $saved ? $saved->nilai : ($auto['nilai'] ?? 'Sesuai SOP'),
                'status' => $saved ? $saved->status : ($auto['status'] ?? 'aman'),
                'tindakan' => $saved ? ($saved->tindakan ?? '') : '',
            ];
        }

        return $out;
    }

    /**
     * Mesin Generator Data Lengkap Rencana HACCP 12 Langkah Otomatis (Codex 2022 + Perban BGN 4/2026).
     * Menarik langsung data siklus, menu, bahan, alergen, penerima, PM alergi, dan bukti log nyata dari DB.
     */
    public static function dataRencanaHaccp(?int $siklusId = null, ?string $dari = null, ?string $sampai = null): array
    {
        $siklus = $siklusId ? (DB::table('siklus')->find($siklusId) ?? Siklus::aktif()) : Siklus::aktif();
        $meta = Schema::hasTable('haccp_rencana_meta')
            ? DB::table('haccp_rencana_meta')->where('siklus_id', $siklus->id)->orderByDesc('id')->first()
            : null;

        $dari = $dari ?: ($meta->periode_dari ?? now()->startOfWeek()->toDateString());
        $sampai = $sampai ?: ($meta->periode_sampai ?? now()->startOfWeek()->addDays(max(4, $siklus->jumlah_hari - 1))->toDateString());

        $cfg = Regulasi::config();
        $tim = [];
        if ($meta && ! empty($meta->tim_json)) {
            $decoded = json_decode((string) $meta->tim_json, true);
            if (is_array($decoded)) {
                $tim = $decoded;
            }
        }
        if (empty($tim)) {
            $tim = [
                ['nama' => $cfg['kepala_sppg_nama'] ?: 'Kepala SPPG', 'jabatan' => 'Kepala SPPG / Ketua Tim HACCP', 'tugas' => 'Memimpin penyusunan, penerapan, verifikasi, dan pengesahan Rencana HACCP', 'pelatihan' => ''],
                ['nama' => $cfg['ahli_gizi_nama'] ?: 'Ahli Gizi SPPG', 'jabatan' => 'Ahli Gizi / Sekretaris Tim', 'tugas' => 'Menyusun siklus menu, analisis bahaya bahan, alergen, kecukupan gizi & GGL', 'pelatihan' => ''],
                ['nama' => 'Pengawas HACCP & Dapur', 'jabatan' => 'Pengawas Keamanan Pangan', 'tugas' => 'Memantau CCP 1–6, verifikasi suhu harian, kalibrasi alat ukur, & tindak korektif', 'pelatihan' => ''],
            ];
        }

        $riwayatRevisi = [];
        if ($meta && ! empty($meta->riwayat_revisi_json)) {
            $decRev = json_decode((string) $meta->riwayat_revisi_json, true);
            if (is_array($decRev)) {
                $riwayatRevisi = $decRev;
            }
        }

        // Daftar menu siklus aktif
        $menuHari = DB::table('menu_hari')->where('siklus_id', $siklus->id)->orderBy('hari')->get();
        $menuIds = $menuHari->pluck('id')->all();

        // Daftar bahan unik pada siklus aktif + alergennya
        $bahanRows = empty($menuIds) ? collect() : DB::table('menu_bahan as mb')
            ->join('bahan as b', 'b.id', '=', 'mb.bahan_id')
            ->whereIn('mb.menu_hari_id', $menuIds)
            ->select('b.id', 'b.nama', 'b.kelompok', 'mb.peran')
            ->get();

        $bahanUnik = $bahanRows->unique('id')->values();
        $bahanIds = $bahanUnik->pluck('id')->all();

        $alergenByBahan = empty($bahanIds) ? collect() : DB::table('alergen_bahan as ab')
            ->join('alergen as a', 'a.id', '=', 'ab.alergen_id')
            ->whereIn('ab.bahan_id', $bahanIds)
            ->get(['ab.bahan_id', 'a.nama'])
            ->groupBy('bahan_id');

        $analisisBahan = [];
        $alergenDiMenu = [];
        $jumlahPerluCek = 0;

        foreach ($bahanUnik as $b) {
            $al = $alergenByBahan->get($b->id, collect())->pluck('nama')->unique()->values()->all();
            foreach ($al as $alNama) {
                $alergenDiMenu[$alNama][] = $b->nama;
            }
            $an = self::analisisBahayaBahan($b, $al);
            if ($an['perlu_cek']) {
                $jumlahPerluCek++;
            }
            $analisisBahan[] = $an;
        }
        foreach ($alergenDiMenu as $k => $list) {
            $alergenDiMenu[$k] = array_values(array_unique($list));
        }

        // Kelompok penerima & PM alergi
        $penerimaMap = Belanja::penerimaAktifMap();
        $kategori = Nutrition::allKategori();
        $penerimaRows = [];
        $totalPorsi = 0;
        foreach ($kategori as $k) {
            $jml = (int) ($penerimaMap[$k->id] ?? 0);
            if ($jml > 0) {
                $penerimaRows[] = ['kode' => $k->kode, 'nama' => $k->nama, 'porsi' => $jml];
                $totalPorsi += $jml;
            }
        }

        $pmAlergiSummary = DB::table('alergen_pm as ap')
            ->join('alergen as a', 'a.id', '=', 'ap.alergen_id')
            ->selectRaw('a.nama, COUNT(DISTINCT ap.pm_alergi_id) as jml')
            ->groupBy('a.nama')
            ->orderByDesc('jml')
            ->get();

        // Bukti pelaksanaan nyata dari database (30 hari terakhir)
        $awalBulan = now()->subDays(30)->toDateString();
        $bukti = [
            'haccp_total' => DB::table('haccp_log')->where('tanggal', '>=', $awalBulan)->count(),
            'haccp_deviasi' => DB::table('haccp_log')->where('tanggal', '>=', $awalBulan)->where('status', 'deviasi')->count(),
            'haccp_tertutup' => DB::table('haccp_log')->where('tanggal', '>=', $awalBulan)->where('status', 'aman')->whereNotNull('tindakan')->where('tindakan', '!=', '')->count(),
            'suhu_hari' => Schema::hasTable('suhu_makanan_log') ? DB::table('suhu_makanan_log')->where('tanggal', '>=', $awalBulan)->distinct('tanggal')->count('tanggal') : 0,
            'suhu_masak' => Schema::hasTable('suhu_makanan_log') ? DB::table('suhu_makanan_log')->where('tanggal', '>=', $awalBulan)->where('tahap', 'masak')->count() : 0,
            'suhu_pendinginan' => Schema::hasTable('suhu_makanan_log') ? DB::table('suhu_makanan_log')->where('tanggal', '>=', $awalBulan)->where('tahap', 'pendinginan')->count() : 0,
            'suhu_pemorsian' => Schema::hasTable('suhu_makanan_log') ? DB::table('suhu_makanan_log')->where('tanggal', '>=', $awalBulan)->where('tahap', 'pemorsian')->count() : 0,
            'suhu_ruang' => Schema::hasTable('suhu_ruang_log') ? DB::table('suhu_ruang_log')->where('tanggal', '>=', $awalBulan)->count() : 0,
            'kalibrasi' => Schema::hasTable('kalibrasi_alat_log') ? DB::table('kalibrasi_alat_log')->where('tanggal', '>=', $awalBulan)->count() : 0,
            'sampel' => Schema::hasTable('bank_sampel_log') ? DB::table('bank_sampel_log')->where('tanggal', '>=', $awalBulan)->count() : 0,
            'organoleptik' => Schema::hasTable('organoleptik_log') ? DB::table('organoleptik_log')->where('tanggal', '>=', $awalBulan)->count() : 0,
        ];

        $adaPelatihan = collect($tim)->contains(fn ($t) => trim((string) ($t['pelatihan'] ?? '')) !== '');
        $checklist12 = [
            ['no' => 1, 'judul' => 'Tim HACCP', 'status' => $adaPelatihan ? 'Lengkap' : 'Perlu diisi', 'ket' => $adaPelatihan ? count($tim).' anggota tercatat' : 'Lengkapi catatan pelatihan/keahlian anggota tim'],
            ['no' => 2, 'judul' => 'Deskripsi Produk & Menu', 'status' => 'Lengkap', 'ket' => $menuHari->count().' hari menu · '.count($alergenDiMenu).' jenis alergen terdeteksi'],
            ['no' => 3, 'judul' => 'Penggunaan & Penerima', 'status' => 'Lengkap', 'ket' => number_format($totalPorsi, 0, ',', '.').' porsi · '.$pmAlergiSummary->sum('jml').' catatan PM alergi'],
            ['no' => 4, 'judul' => 'Diagram Alir 14 Tahap', 'status' => 'Lengkap', 'ket' => 'Mencakup 6 CCP, 1 PRP Ketat (Buah), dan 7 PRP'],
            ['no' => 5, 'judul' => 'Konfirmasi Diagram Alir di Dapur', 'status' => ($meta && $meta->diagram_dikonfirmasi_tgl) ? 'Lengkap' : 'Perlu diisi', 'ket' => ($meta && $meta->diagram_dikonfirmasi_tgl) ? 'Dikonfirmasi '.$meta->diagram_dikonfirmasi_tgl : 'Belum dicocokkan langsung di dapur'],
            ['no' => 6, 'judul' => 'Analisis Bahaya (Prinsip 1)', 'status' => $jumlahPerluCek > 0 ? 'Perlu dicek ulang' : 'Lengkap', 'ket' => count($analisisBahan).' bahan & 14 tahap proses'.($jumlahPerluCek ? ' ('.$jumlahPerluCek.' bahan perkiraan otomatis)' : '')],
            ['no' => 7, 'judul' => 'Penetapan CCP (Prinsip 2)', 'status' => 'Lengkap', 'ket' => '6 CCP ditetapkan via pohon keputusan P1–P4 Codex 2022'],
            ['no' => 8, 'judul' => 'Batas Kritis (Prinsip 3)', 'status' => 'Lengkap', 'ket' => 'Mengacu Perban BGN 4/2026, Permenkes 2/2023 & SOP Sept 2026'],
            ['no' => 9, 'judul' => 'Pemantauan CCP (Prinsip 4)', 'status' => 'Lengkap', 'ket' => 'Terhubung langsung ke Log Suhu 4 Tahap & Chiller/Freezer'],
            ['no' => 10, 'judul' => 'Tindakan Perbaikan (Prinsip 5)', 'status' => 'Lengkap', 'ket' => 'Prosedur koreksi & penarikan ≤ 180 menit (SOP #27–#28)'],
            ['no' => 11, 'judul' => 'Validasi & Verifikasi (Prinsip 6)', 'status' => ($meta && $meta->validasi_tgl) ? 'Lengkap' : 'Perlu diisi', 'ket' => ($meta && $meta->validasi_tgl) ? 'Divalidasi '.$meta->validasi_tgl : 'Belum divalidasi Tim HACCP'],
            ['no' => 12, 'judul' => 'Dokumentasi & Catatan (Prinsip 7)', 'status' => ! empty($riwayatRevisi) ? 'Lengkap' : 'Perlu diisi', 'ket' => ! empty($riwayatRevisi) ? count($riwayatRevisi).' catatan revisi' : 'Riwayat revisi dokumen masih kosong'],
        ];

        $tahap14 = [
            ['no' => 1, 'nama' => 'Penerimaan bahan baku', 'status' => 'CCP 1', 'ringkas' => 'Cek suhu dingin ≤ 4 °C, beku ≤ -18 °C, keutuhan kemasan, kedaluwarsa, bebas formalin/boraks.'],
            ['no' => 2, 'nama' => 'Penyimpanan gudang kering', 'status' => 'PRP', 'ringkas' => 'Suhu < 25 °C, tidak menyentuh lantai/dinding, sistem FIFO/FEFO.'],
            ['no' => 3, 'nama' => 'Penyimpanan gudang basah', 'status' => 'PRP', 'ringkas' => 'Sayur & buah terpisah, wadah bersih berlubang, bebas genangan air.'],
            ['no' => 4, 'nama' => 'Penyimpanan dingin & beku', 'status' => 'CCP 2', 'ringkas' => 'Chiller 0–4 °C (maks 5 °C), Freezer ≤ -18 °C, dicatat 2× sehari.'],
            ['no' => 5, 'nama' => 'Thawing (pencairan beku)', 'status' => 'PRP', 'ringkas' => 'Di chiller 2–8 °C dalam wadah tertutup, dilarang di suhu ruang terbuka.'],
            ['no' => 6, 'nama' => 'Persiapan bahan & bumbu', 'status' => 'PRP', 'ringkas' => 'Talenan/pisau berkode warna (Merah daging, Kuning unggas, Hijau sayur).'],
            ['no' => 7, 'nama' => 'Pemasakan', 'status' => 'CCP 3', 'ringkas' => 'Suhu inti ≥ 75 °C (daging/unggas min 74 °C, ikan ≥ 63 °C), ukur 3 titik.'],
            ['no' => 8, 'nama' => 'Pendinginan makanan matang', 'status' => 'CCP 4', 'ringkas' => 'Ruang AC < 20 °C, maks 60 menit, ukur tiap 10 menit hingga siap porsi (63–65 °C).'],
            ['no' => 9, 'nama' => 'Cuci, kupas & potong buah', 'status' => 'PRP Ketat', 'ringkas' => 'Buah tidak dimasak: cuci air mengalir/sanitasi food grade, pisah dari bahan mentah.'],
            ['no' => 10, 'nama' => 'Pemorsian & pelabelan ompreng', 'status' => 'CCP 5', 'ringkas' => 'FIFO, tanpa tangan telanjang, ruang ≤ 30 °C, segel ≥ 7×5 cm + jam batas konsumsi & alergi.'],
            ['no' => 11, 'nama' => 'Pengambilan sampel & organoleptik', 'status' => 'PRP', 'ringkas' => 'Bank sampel ≥ 100 g suhu 2–8 °C selama 3×24 jam + uji organoleptik skor 1–5.'],
            ['no' => 12, 'nama' => 'Distribusi ke sekolah / Posyandu', 'status' => 'CCP 6', 'ringkas' => 'Loading LIFO, radius ~6 km / maks 30 mnt, ompreng tertutup, konsumsi ≤ 4 jam sejak matang.'],
            ['no' => 13, 'nama' => 'Penerimaan & konsumsi di sekolah', 'status' => 'PRP', 'ringkas' => 'Cek suhu & organoleptik oleh guru, tidak dibawa pulang, siswa cuci tangan.'],
            ['no' => 14, 'nama' => 'Pengembalian & pencucian ompreng', 'status' => 'PRP', 'ringkas' => 'Angkut balik sesuai batas Golden Hour, cuci air mengalir + sanitasi & keringkan.'],
        ];

        $ccps = [
            ['kode' => 'CCP 1', 'tahap' => 'Penerimaan Bahan Baku', 'bahaya' => 'Biologis (rantai dingin putus) & Kimia (formalin/boraks pada tahu/ikan)', 'batas' => 'Dingin ≤ 4 °C; Beku ≤ -18 °C (keras); kemasan utuh; tidak kedaluwarsa; pemasok tetap & lolos uji cepat', 'pantau' => 'Termometer tusuk & inspeksi visual setiap pengiriman (Petugas Gudang / Gizi)', 'koreksi' => 'Tolak bahan tidak memenuhi syarat, catat di Form Penerimaan, evaluasi/ganti pemasok'],
            ['kode' => 'CCP 2', 'tahap' => 'Penyimpanan Dingin & Beku', 'bahaya' => 'Biologis (pertumbuhan patogen & toksin tahan panas)', 'batas' => 'Chiller 0–4 °C (maks 5 °C); Freezer ≤ -18 °C; FIFO/FEFO', 'pantau' => 'Catat suhu & foto display 2× sehari di Tab Suhu Ruang & Freezer', 'koreksi' => 'Setel ulang termostat/pintu, pindahkan stok ke unit cadangan/coolbox, musnahkan bila rusak'],
            ['kode' => 'CCP 3', 'tahap' => 'Pemasakan', 'bahaya' => 'Biologis (Salmonella, E. coli, Campylobacter, B. cereus bertahan hidup)', 'batas' => 'Suhu inti masakan matang ≥ 75 °C (unggas/daging min 74 °C, ikan ≥ 63 °C)', 'pantau' => 'Ukur 3 titik berbeda dengan termometer tusuk terkalibrasi setiap batch (Tab Suhu Makanan)', 'koreksi' => 'Lanjutkan pemasakan sampai suhu inti ≥ 75 °C sebelum dipindahkan ke ruang pendinginan'],
            ['kode' => 'CCP 4', 'tahap' => 'Pendinginan Makanan Matang', 'bahaya' => 'Biologis (spora B. cereus & C. perfringens tumbuh di zona bahaya 5–60 °C)', 'batas' => 'Durasi resting ≤ 60 menit; ruang pendingin AC < 20 °C; di atas meja/troli stainless (bukan lantai)', 'pantau' => 'Ukur suhu tiap 10 menit & catat waktu mulai/selesai resting (SOP #22)', 'koreksi' => 'Pindahkan ke wadah dangkal/percepat pemorsian saat 63–65 °C; buang jika > 2 jam di zona bahaya'],
            ['kode' => 'CCP 5', 'tahap' => 'Pemorsian & Pengemasan Ompreng', 'bahaya' => 'Biologis (kontaminasi silang penjamah) & Kimia (porsi alergi tertukar)', 'batas' => 'Penjamah sehat tanpa luka, sarung tangan/penjepit, masker & penutup kepala; ruang ≤ 30 °C; label segel ≥ 7×5 cm + jam batas konsumsi & alergi', 'pantau' => 'Cek suhu pemorsian, cek 3 sampel berat (±5%), cek kelengkapan APD & label (SOP #18)', 'koreksi' => 'Hentikan pemorsian bila APD/ompreng kotor, ganti penjamah sakit, pisahkan ulang porsi alergi'],
            ['kode' => 'CCP 6', 'tahap' => 'Distribusi ke Sekolah / 3B', 'bahaya' => 'Biologis (pertumbuhan bakteri akibat waktu tunggu > 4 jam)', 'batas' => 'Dikonsumsi ≤ 4 jam sejak matang (Golden Hour); durasi antar ≤ 30 menit; ompreng tertutup rapat', 'pantau' => 'Catat waktu berangkat, tiba, & suhu organoleptik guru (Tab Suhu Makanan / Distribusi)', 'koreksi' => 'Sesuaikan jadwal masak Golden Hour; tarik & ganti paket bila lewat batas atau organoleptik gagal (SOP #27)'],
        ];

        $prps = [
            ['no' => 1, 'program' => 'Pemasok & Penerimaan Bahan', 'ringkas' => 'Daftar pemasok terverifikasi, spesifikasi bahan baku & bukti pengiriman (SOP #3–#8).'],
            ['no' => 2, 'program' => 'Penyimpanan Bahan', 'ringkas' => 'Pemisahan kering/basah/dingin/beku, rak ≥ 15 cm dari lantai, FIFO/FEFO.'],
            ['no' => 3, 'program' => 'Kontrol Air Bersih & Es', 'ringkas' => 'Air memenuhi standar air minum Permenkes 2/2023, uji berkala (SOP #31).'],
            ['no' => 4, 'program' => 'Pembersihan & Sanitasi', 'ringkas' => 'Jadwal pembersihan ruangan, meja produksi, peralatan, ompreng, chiller/freezer mingguan pakai baking soda (SOP #32, #34, #36–#38).'],
            ['no' => 5, 'program' => 'Pengendalian Hama (Pest Control)', 'ringkas' => 'Kasa serangga, perangkap tertutup, inspeksi berkala bebas vektor (SOP #33).'],
            ['no' => 6, 'program' => 'Personal Higiene Penjamah', 'ringkas' => 'Cuci tangan 6 langkah, APD lengkap, kuku pendek, bebas penyakit menular, etika batuk/bersin (SOP #29–#30).'],
            ['no' => 7, 'program' => 'Penanganan Buah (PRP Ketat)', 'ringkas' => 'Pencucian air mengalir/food grade, talenan & pisau khusus terpisah dari bahan mentah (SOP #10 & #35).'],
            ['no' => 8, 'program' => 'Pelatihan Keamanan Pangan', 'ringkas' => 'Orientasi higiene sanitasi & HACCP untuk seluruh penjamah & pengawas.'],
            ['no' => 9, 'program' => 'Pengendalian Alergen', 'ringkas' => 'Identifikasi alergen pada siklus menu, pemisahan pengolahan, menu pengganti & label khusus PM alergi.'],
            ['no' => 10, 'program' => 'Manajemen Sampah, Grease Trap & IPAL', 'ringkas' => 'Tempat sampah tertutup berpedal, pembersihan grease trap & pemantauan IPAL rutin (SOP #39–#41).'],
            ['no' => 11, 'program' => 'Kendaraan Pengantar Khusus', 'ringkas' => 'Pemeriksaan kebersihan & kelayakan kendaraan berkala, bebas bahan kimia/non-pangan (SOP #38).'],
            ['no' => 12, 'program' => 'Bank Sampel Makanan', 'ringkas' => 'Simpan sampel ≥ 100 g per menu pada chiller khusus 2–8 °C selama 3 × 24 jam (SOP #23).'],
            ['no' => 13, 'program' => 'Uji Organoleptik Harian', 'ringkas' => 'Uji Warna, Aroma, Rasa, Tekstur (skor 1–5) di SPPG sebelum kirim & di sekolah sebelum makan (SOP #23–#25).'],
            ['no' => 14, 'program' => 'Penarikan & Dugaan Keracunan', 'ringkas' => 'BA pengembalian MBG tidak layak, penelusuran ≤ 180 mnt, pengamanan sampel lab & pelaporan Dinkes/BGN (SOP #27–#28).'],
            ['no' => 15, 'program' => 'Kalibrasi Alat Ukur', 'ringkas' => 'Cek termometer Ice Point 0 °C & akurasi timbangan digital/duduk berkala (SOP #21).'],
            ['no' => 16, 'program' => 'Sertifikasi SLHS', 'ringkas' => 'Sertifikat Laik Higiene Sanitasi wajib aktif (Status saat ini: '.Regulasi::statusSlhs()['label'].').'],
        ];

        $acuanLab = [
            ['kategori' => 'Makanan Matang Siap Santap', 'param' => 'Escherichia coli', 'batas' => '< 3,6 MPN/g atau < 1,1 CFU/g', 'dasar' => 'Permenkes 2/2023 Tabel 23'],
            ['kategori' => 'Makanan Matang Siap Santap', 'param' => 'Salmonella sp.', 'batas' => 'Negatif / 25 g', 'dasar' => 'Permenkes 2/2023 & BPOM 13/2019'],
            ['kategori' => 'Makanan Matang Siap Santap', 'param' => 'Staphylococcus aureus', 'batas' => '< 100 CFU/g', 'dasar' => 'BPOM 13/2019 (std. BPOM 3/2026)'],
            ['kategori' => 'Makanan Matang Siap Santap', 'param' => 'Bacillus cereus', 'batas' => '< 100 CFU/g', 'dasar' => 'BPOM 13/2019'],
            ['kategori' => 'Makanan Matang Siap Santap', 'param' => 'Listeria monocytogenes', 'batas' => 'Negatif / 25 g', 'dasar' => 'BPOM 13/2019'],
            ['kategori' => 'Makanan Matang Siap Santap', 'param' => 'Boraks, Formalin, Methanil Yellow, Rhodamin B', 'batas' => 'Negatif / 25 g', 'dasar' => 'Permenkes 2/2023'],
            ['kategori' => 'Daging Ayam / Unggas Mentah', 'param' => 'ALT / Coliform / S. aureus / Salmonella / Campylobacter', 'batas' => 'ALT ≤ 10^6/g · Coliform ≤ 10^2/g · S. aureus ≤ 10^2/g · Salmonella & Campylobacter Negatif/25 g', 'dasar' => 'SNI 3924:2009 & SNI 7388:2009'],
        ];

        $daftarAcuan = [
            'Codex Alimentarius, General Principles of Food Hygiene CXC 1-1969, rev. 2022 (FAO/WHO, 2023).',
            'SNI CXC 1:1969 (Rev. 2020), Prinsip Umum Higiene Pangan (BSN).',
            'Peraturan BGN No. 4 Tahun 2026 tentang Sistem Penjaminan Keamanan Pangan dan Mutu Pangan di Lingkungan BGN.',
            'Keputusan Kepala BGN No. 401.1 Tahun 2025 tentang Petunjuk Teknis Tata Kelola Penyelenggaraan Program MBG TA 2026.',
            'Lampiran Permenkes No. 2 Tahun 2023 tentang Peraturan Pelaksanaan PP No. 66 Tahun 2014 tentang Kesehatan Lingkungan.',
            'Kumpulan SOP BGN (efektif 4 September 2026): SOP #11 (024/09/2026), SOP #18 (014/09/2026), SOP #19–#20 (031–032/09/2026), SOP #21 (036/09/2026), SOP #22 (015/09/2026), SOP #23 (033/09/2026), SOP #27–#28 (039 & 016/09/2026), SOP #38 (050/09/2026).',
            'WHO, Five Keys to Safer Food Manual.',
            'Food Standards Agency (UK), Cooking Safely & Temperature Guidance.',
        ];

        return [
            'siklus' => $siklus,
            'meta' => $meta,
            'dari' => $dari,
            'sampai' => $sampai,
            'tim' => $tim,
            'riwayatRevisi' => $riwayatRevisi,
            'menuHari' => $menuHari,
            'analisisBahan' => $analisisBahan,
            'alergenDiMenu' => $alergenDiMenu,
            'penerimaRows' => $penerimaRows,
            'totalPorsi' => $totalPorsi,
            'pmAlergiSummary' => $pmAlergiSummary,
            'bukti' => $bukti,
            'checklist12' => $checklist12,
            'tahap14' => $tahap14,
            'ccps' => $ccps,
            'prps' => $prps,
            'acuanLab' => $acuanLab,
            'daftarAcuan' => $daftarAcuan,
        ];
    }
}
