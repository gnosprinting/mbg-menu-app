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
        'freezer' => ['label' => 'Freezer (Beku)', 'batas_label' => '≤ -18 °C', 'min' => null, 'max' => -18.0, 'warn_max' => -16.0, 'max_rh' => null],
        'chiller' => ['label' => 'Chiller Protein / Umum', 'batas_label' => '0 – 4 °C', 'min' => 0.0, 'max' => 4.0, 'warn_max' => 4.0, 'max_rh' => null],
        'chiller_sayur' => ['label' => 'Chiller Sayur Daun (SOP.11)', 'batas_label' => '5 – 7 °C', 'min' => 5.0, 'max' => 7.0, 'warn_max' => 7.0, 'max_rh' => null],
        'ruang_umbi' => ['label' => 'Penyimpanan Umbi & Akar (SOP.11)', 'batas_label' => '15 – 21 °C', 'min' => 15.0, 'max' => 21.0, 'warn_max' => 21.0, 'max_rh' => null],
        'ruang_uht' => ['label' => 'Gudang Susu UHT (SOP.20)', 'batas_label' => '18 – 24 °C', 'min' => 18.0, 'max' => 24.0, 'warn_max' => 24.0, 'max_rh' => null],
        'gudang_kering' => ['label' => 'Gudang Bahan Kering (SOP.21)', 'batas_label' => '≤ 25 °C & RH ≤ 70%', 'min' => null, 'max' => 25.0, 'warn_max' => 24.0, 'max_rh' => 70.0],
        'ruang_pendingin' => ['label' => 'Ruang Pendingin AC (SOP #22)', 'batas_label' => '< 20 °C', 'min' => null, 'max' => 20.0, 'warn_max' => 19.0, 'max_rh' => null],
    ];

    /**
     * 9 Kategori Komoditas Baku sesuai Paparan Kepatuhan SOP SPPG — Modul 1 BGN (Desember 2026):
     * Penerimaan dan Penyimpanan Bahan Baku (SOP.11, SOP.12, SOP.18, SOP.19, SOP.20, SOP.21, SOP.25 & Manual 1).
     */
    public const MODUL1_KOMODITAS = [
        'buah_sayur' => [
            'label' => 'Buah & Sayuran',
            'sop' => 'SOP 011/05/00/SOP.11',
            'suhu_hint' => 'Sayur daun 5–7 °C · Umbi/akar 15–21 °C · Buah suhu ruang/chiller',
            'default_kondisi' => 'segar',
            'wajib_suhu' => false,
            'wajib_izin_halal' => false,
            'wajib_ed' => false,
            'harus' => [
                'Periksa kesegaran dan lakukan sortir bahan sebelum masuk penyimpanan.',
                'Pastikan kuantitas & kualitas sesuai spesifikasi PO (bila tidak sesuai, catat dan kabari pemasok).',
                'Pindahkan dari kemasan pemasok ke wadah bersih, kering, food grade, dan tertutup.',
                'Simpan sesuai suhu: sayur daun 5–7 °C, umbi/akar 15–21 °C, buah suhu ruang/chiller; terapkan FIFO.',
            ],
            'larangan' => [
                'Menggabungkan tempat pencucian (sink) buah/sayur dengan bahan hewani.',
                'Menerima bahan tidak sesuai spesifikasi PO tanpa pencatatan & laporan ke pemasok.',
                'Menyimpan buah/sayur dalam kondisi masih berada di dalam kemasan pembelian.',
            ],
            'opsi_khusus' => [
                'sortir_kesegaran' => 'Sudah disortir kesegaran & bebas busuk/ulat',
                'sink_terpisah_nabati' => 'Area cuci & simpan terpisah dari bahan hewani',
            ],
        ],
        'telur' => [
            'label' => 'Telur',
            'sop' => 'SOP 019 & SOP 025',
            'suhu_hint' => 'Gudang kering sejuk (≤ 25 °C · RH ≤ 70%), JANGAN dicuci saat diterima',
            'default_kondisi' => 'ruang',
            'wajib_suhu' => false,
            'wajib_izin_halal' => false,
            'wajib_ed' => false,
            'harus' => [
                'Bersihkan kotoran pada cangkang telur dengan metode dry cleaning (lap kering).',
                'Pindahkan telur dari egg tray kardus pemasok ke wadah / egg tray bersih SPPG.',
                'Simpan telur di gudang kering yang bersih dan kering (pencucian air hanya saat persiapan — SOP.25).',
            ],
            'larangan' => [
                'Mencuci telur dengan air saat penerimaan maupun sebelum penyimpanan.',
                'Menyimpan telur dalam egg tray kardus bawaan pemasok.',
                'Menerima telur retak, pecah, berbau, atau menyimpan dalam keadaan kotor.',
            ],
            'opsi_khusus' => [
                'dry_cleaning_telur' => 'Dibebaskan dari kotoran metode dry cleaning (TIDAK dicuci air)',
                'pindah_egg_tray' => 'Dipindahkan ke egg tray bersih SPPG (bukan kardus pemasok)',
            ],
        ],
        'ikan' => [
            'label' => 'Ikan & Produk Perikanan',
            'sop' => 'SOP 012/05/00/SOP.12',
            'suhu_hint' => 'Segar 0–4 °C · Beku ≤ -18 °C (WAJIB ukur termometer)',
            'default_kondisi' => 'segar',
            'wajib_suhu' => true,
            'wajib_izin_halal' => false,
            'wajib_ed' => false,
            'harus' => [
                'Periksa & catat suhu penerimaan: ikan segar 0–4 °C, ikan beku ≤ -18 °C.',
                'Segera simpan ikan segar di chiller (0–4 °C) dalam wadah tertutup, beku di freezer (≤ -18 °C).',
                'Gunakan pisau dan talenan khusus warna biru untuk bahan ikan/perikanan.',
                'Terapkan FIFO dan catat suhu chiller/freezer secara rutin.',
            ],
            'larangan' => [
                'Menerima ikan dengan suhu > 4 °C, berbau busuk, atau berlendir berlebih.',
                'Meletakkan ikan di rak atas bahan lain atau mencuci di sink khusus bahan nabati.',
                'Mencampur bahan ditolak dengan bahan layak, atau menunda penyimpanan ke chiller/freezer.',
            ],
            'opsi_khusus' => [
                'talenan_biru_ikan' => 'Disiapkan dengan pisau & talenan khusus warna BIRU',
                'rak_bawah_tertutup' => 'Disimpan wadah food grade tertutup di rak bawah (tidak menetes)',
            ],
        ],
        'daging_unggas' => [
            'label' => 'Daging & Unggas',
            'sop' => 'SOP 018/05/00/SOP.18',
            'suhu_hint' => 'Segar 0–4 °C · Beku ≤ -18 °C (WAJIB ukur & JANGAN dicuci sebelum simpan)',
            'default_kondisi' => 'segar',
            'wajib_suhu' => true,
            'wajib_izin_halal' => true,
            'wajib_ed' => false,
            'harus' => [
                'Lakukan uji organoleptik (warna, bau, tekstur) saat diterima lalu catat hasilnya.',
                'Pastikan daging/unggas sesuai spesifikasi PO (kuantitas & kualitas) dan bersertifikat halal.',
                'Cek suhu penerimaan: segar 0–4 °C, beku ≤ -18 °C, lalu segera simpan ke chiller/freezer.',
            ],
            'larangan' => [
                'Menerima daging/unggas bersuhu > 4 °C, bau asam/busuk, berlendir, atau tekstur lembek.',
                'Menerima kemasan beku bocor/sobek atau daging "segar" yang berair/lembek (bekas beku).',
                'Mencuci daging atau unggas mentah sebelum disimpan, atau membiarkannya lama di suhu ruang.',
            ],
            'opsi_khusus' => [
                'tidak_dicuci_sebelum_simpan' => 'TIDAK dicuci sebelum disimpan (langsung masuk chiller 0–4 °C / freezer ≤ -18 °C)',
                'bukan_bekas_beku' => 'Daging segar tidak berair/lembek (bukan daging bekas beku/refreeze)',
            ],
        ],
        'susu_pasteurisasi' => [
            'label' => 'Susu Pasteurisasi',
            'sop' => 'SOP 020/05/00/SOP.20',
            'suhu_hint' => 'Wajib ≤ 4 °C saat terima & simpan (di suhu 20–25 °C maks 2–4 jam)',
            'default_kondisi' => 'chiller',
            'wajib_suhu' => true,
            'wajib_izin_halal' => true,
            'wajib_ed' => true,
            'harus' => [
                'Pastikan produk sesuai spesifikasi PO, cek tanggal kedaluwarsa, BPOM & sertifikat halal.',
                'Periksa & catat suhu penerimaan wajib ≤ 4 °C serta lakukan uji organoleptik.',
                'Segera simpan pada chiller ≤ 4 °C (di suhu ruang 20–25 °C batas konsumsi hanya 2–4 jam).',
            ],
            'larangan' => [
                'Menerima produk kedaluwarsa, kemasan rusak/bocor, atau suhu terima > 4 °C.',
                'Membiarkan susu pasteurisasi terlalu lama di suhu ruang.',
                'Menerima susu berbau asam, menggumpal, berlendir, atau berjamur.',
            ],
            'opsi_khusus' => [
                'rantai_dingin_4c' => 'Rantai dingin terjaga ≤ 4 °C dari pemasok hingga chiller',
            ],
        ],
        'susu_uht' => [
            'label' => 'Susu UHT / Steril',
            'sop' => 'SOP 020/05/00/SOP.20',
            'suhu_hint' => 'Simpan kering sejuk 18–24 °C · WAJIB Full Cream Plain (tanpa perisa)',
            'default_kondisi' => 'ruang',
            'wajib_suhu' => false,
            'wajib_izin_halal' => true,
            'wajib_ed' => true,
            'harus' => [
                'Pastikan produk susu UHT Full Cream Plain (tanpa perisa) sesuai spesifikasi BGN.',
                'Periksa keutuhan kemasan (utuh, rapat, tidak penyok/menggembung) dan tanggal kedaluwarsa.',
                'Simpan di tempat kering dan sejuk pada suhu 18–24 °C; habiskan segera setelah dibuka.',
            ],
            'larangan' => [
                'Menerima kemasan rusak, menggembung, bocor, kedaluwarsa, atau susu UHT berperisa.',
                'Menyimpan di ruang lembab/panas atau menyimpan kembali kemasan yang sudah dibuka.',
            ],
            'opsi_khusus' => [
                'full_cream_plain' => 'Terkonfirmasi susu UHT Full Cream PLAIN (bukan berperisa)',
            ],
        ],
        'bahan_kering' => [
            'label' => 'Bahan Baku Kering',
            'sop' => 'SOP 021/05/00/SOP.21',
            'suhu_hint' => 'Gudang kering ≤ 25 °C & RH ≤ 70% · Rak/palet ≥ 15 cm (non-kayu/non-triplek)',
            'default_kondisi' => 'ruang',
            'wajib_suhu' => false,
            'wajib_izin_halal' => false,
            'wajib_ed' => true,
            'harus' => [
                'Simpan di gudang kering yang bersih dan catat langsung ke kartu stok/mutasi.',
                'Letakkan di atas rak/palet berjarak minimal 15 cm dari lantai (bahan plastik/stainless).',
                'Jaga suhu gudang ≤ 25 °C dan kelembapan ≤ 70%, beri label tgl datang & kedaluwarsa (FIFO/FEFO).',
            ],
            'larangan' => [
                'Mencampur bahan baku pangan dengan bahan kimia/pembersih.',
                'Meletakkan langsung di lantai atau memakai palet kayu maupun triplek.',
                'Menerima bahan berjamur/berhama atau tidak memperbarui kartu stok.',
            ],
            'opsi_khusus' => [
                'rak_15cm_non_kayu' => 'Disimpan di rak/palet ≥ 15 cm dari lantai (BUKAN palet kayu/triplek)',
                'pisah_bahan_kimia' => 'Terpisah total dari bahan kimia/pembersih & berlabel FIFO/FEFO',
            ],
        ],
        'olahan_kemasan' => [
            'label' => 'Bahan Olahan Kemasan',
            'sop' => 'Manual 1 BGN',
            'suhu_hint' => 'Frozen ≤ -18 °C · Chill 0–4 °C · Kering ≤ 25 °C (wajib BPOM/PIRT, Halal & label tgl buka)',
            'default_kondisi' => 'ruang',
            'wajib_suhu' => false,
            'wajib_izin_halal' => true,
            'wajib_ed' => true,
            'harus' => [
                'Pastikan izin edar (BPOM/PIRT), sertifikat halal, dan label lengkap (komposisi, tgl produksi, kedaluwarsa).',
                'Periksa keutuhan kemasan (tersegel, tidak menggembung/berembun), organoleptik, serta suhu (frozen ≤ -18 °C, chill 0–4 °C).',
                'Simpan sesuai petunjuk label (atau gudang kering ≤ 25 °C), terapkan FIFO/FEFO & beri label tanggal buka.',
                'Catat potensi alergen pada komposisi dan cocokkan dengan daftar PM alergi SPPG.',
            ],
            'larangan' => [
                'Menerima bahan kedaluwarsa, kemasan rusak, berjamur, menggumpal, atau berbau tengik.',
                'Menerima produk tanpa label/izin edar/tgl kedaluwarsa atau bahan curah tanpa identitas.',
                'Membiarkan kemasan tetap terbuka atau mengambil isi dengan alat basah/bekas bahan lain.',
            ],
            'opsi_khusus' => [
                'label_lengkap_tgl_buka' => 'Label komposisi/produksi/ED lengkap & siap diberi label tanggal buka',
                'alergen_dicatat' => 'Potensi alergen komposisi sudah dicek terhadap daftar PM alergi',
            ],
        ],
        'olahan_non_kemasan' => [
            'label' => 'Bahan Olahan Non-Kemasan (Tahu/Tempe/Bakso/Mie)',
            'sop' => 'Manual 1 BGN',
            'suhu_hint' => 'Simpan Chiller 0–4 °C · WAJIB pemasok tertelusur, BPOM/PIRT, Halal & bebas formalin/boraks/Rhodamin B',
            'default_kondisi' => 'chiller',
            'wajib_suhu' => false,
            'wajib_izin_halal' => true,
            'wajib_ed' => false,
            'harus' => [
                'Hanya terima dari pemasok jelas, tercatat, tertelusur, memiliki izin BPOM/PIRT & sertifikat halal.',
                'Lakukan uji organoleptik (warna alami, aroma khas, tekstur normal) dan pastikan bebas formalin/boraks/Rhodamin B.',
                'Pindahkan dari wadah pemasok ke wadah food grade bersih tertutup, beri label nama & tanggal terima/pembuatan.',
                'Simpan di chiller 0–4 °C, terapkan FIFO, dan olah segera.',
            ],
            'larangan' => [
                'Menerima bahan dengan warna/tekstur tidak wajar (indikasi formalin, boraks, Rhodamin B).',
                'Mencampur bahan baru dengan sisa bahan lama.',
                'Menerima bahan berlendir, asam, busuk, bau amonia, berjamur, air keruh, atau menyimpan dalam wadah pemasok.',
            ],
            'opsi_khusus' => [
                'pemasok_tertelusur' => 'Pemasok terverifikasi, tertelusur, dan tidak dicampur sisa stok lama',
            ],
        ],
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

    /** Evaluasi suhu & kelembapan ruang / chiller / freezer sesuai Modul 1 BGN (SOP.11, SOP.20, SOP.21) & SOP #22/#38. */
    public static function evaluasiSuhuRuang(string $jenisRuang, ?float $suhu, bool $libur = false, ?float $kelembapan = null): array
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
                return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai Modul 1 & CCP 2 (≤ -18 °C)'];
            }
            if ($suhu <= -16.0) {
                return ['status' => 'peringatan', 'badge' => 'orange', 'pesan' => 'Sedikit hangat (> -18 °C), cek pintu & termostat'];
            }

            return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Deviasi Freezer (> -16 °C), segera pindahkan stok beku'];
        }

        if ($jenisRuang === 'chiller') {
            if ($suhu >= 0.0 && $suhu <= 4.0) {
                return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai Modul 1 & CCP 2 (0–4 °C)'];
            }

            return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Di luar rentang Chiller 0–4 °C (Modul 1 BGN)'];
        }

        if (in_array($jenisRuang, ['chiller_sayur', 'ruang_umbi', 'ruang_uht'], true)) {
            if ($r['min'] !== null && $r['max'] !== null && $suhu >= $r['min'] && $suhu <= $r['max']) {
                return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai Modul 1 BGN ('.$r['batas_label'].')'];
            }

            return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Di luar standar '.$r['label'].' ('.$r['batas_label'].')'];
        }

        if ($jenisRuang === 'gudang_kering') {
            $isu = [];
            if ($suhu > 25.0) {
                $isu[] = 'suhu > 25 °C';
            }
            if ($kelembapan !== null && $kelembapan > 70.0) {
                $isu[] = 'kelembapan RH > 70%';
            }
            if (! empty($isu)) {
                return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Deviasi Gudang Kering (SOP.21): '.implode(' & ', $isu).' — batas ≤ 25 °C & RH ≤ 70%'];
            }
            $rhTxt = $kelembapan !== null ? ' · RH '.number_format($kelembapan, 0, ',', '.').'%' : '';

            return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai SOP.21 (≤ 25 °C & RH ≤ 70%'.$rhTxt.')'];
        }

        if ($r['max'] !== null && $suhu >= $r['max']) {
            return ['status' => 'deviasi', 'badge' => 'red', 'pesan' => 'Melebihi batas ('.$r['batas_label'].')'];
        }

        return ['status' => 'aman', 'badge' => 'green', 'pesan' => 'Sesuai standar ('.$r['batas_label'].')'];
    }

    /**
     * Evaluator Kepatuhan Penerimaan Bahan Baku (Modul 1 BGN: SOP.11–SOP.21, SOP.25 & Manual 1).
     * Menentukan otomatis status DITERIMA / PERINGATAN / DITOLAK beserta daftar temuan.
     *
     * @return array{status:string, badge:string, pesan:string, isu:array<int,string>}
     */
    public static function evaluasiPenerimaan(array $in): array
    {
        $kom = (string) ($in['komoditas'] ?? 'bahan_kering');
        $meta = self::MODUL1_KOMODITAS[$kom] ?? self::MODUL1_KOMODITAS['bahan_kering'];
        $kondisi = (string) ($in['kondisi_suhu'] ?? $meta['default_kondisi']);
        $suhu = isset($in['suhu_terima']) && $in['suhu_terima'] !== '' && $in['suhu_terima'] !== null
            ? (float) $in['suhu_terima']
            : null;
        $tgl = (string) ($in['tanggal'] ?? now()->toDateString());
        $ed = ! empty($in['tanggal_kedaluwarsa']) ? (string) $in['tanggal_kedaluwarsa'] : null;

        $tolak = [];
        $warn = [];

        // 1. Cek kedaluwarsa (FEFO)
        if ($ed !== null) {
            if ($ed <= $tgl) {
                $tolak[] = 'Bahan sudah kedaluwarsa (ED '.$ed.') — WAJIB DITOLAK';
            } else {
                $sisaHari = (int) Carbon::parse($tgl)->diffInDays(Carbon::parse($ed), false);
                if ($sisaHari <= 7) {
                    $warn[] = 'Mendekati kedaluwarsa (sisa '.$sisaHari.' hari, prioritaskan FEFO)';
                }
            }
        }

        // 2. Cek bahaya kimia (formalin, boraks, Rhodamin B)
        if (array_key_exists('bebas_bahaya_kimia', $in) && ! $in['bebas_bahaya_kimia']) {
            $tolak[] = 'Terindikasi bahaya kimia (formalin/boraks/Rhodamin B) — WAJIB DITOLAK';
        }

        // 3. Cek organoleptik penerimaan
        $org = (string) ($in['organoleptik'] ?? 'baik');
        if ($org === 'tolak') {
            $tolak[] = 'Gagal uji organoleptik (busuk/asam/lendir/berjamur/bau menyimpang)';
        } elseif ($org === 'kurang') {
            $warn[] = 'Mutu organoleptik kurang optimal — sortir ketat / lapor pemasok';
        }

        // 4. Cek keutuhan kemasan / cangkang
        if (array_key_exists('kemasan_utuh', $in) && ! $in['kemasan_utuh']) {
            $tolak[] = $kom === 'telur'
                ? 'Telur retak/pecah/kotor berat — WAJIB DITOLAK (SOP.19)'
                : 'Kemasan rusak/bocor/sobek/menggembung — WAJIB DITOLAK';
        }

        // 5. Cek sertifikat halal & izin edar BPOM/PIRT
        if (! empty($meta['wajib_izin_halal']) && array_key_exists('halal_ok', $in) && ! $in['halal_ok']) {
            $tolak[] = 'Tidak memiliki jaminan/sertifikat Halal (wajib Modul 1 BGN)';
        }
        if (in_array($kom, ['olahan_kemasan', 'olahan_non_kemasan'], true) && trim((string) ($in['izin_edar'] ?? '')) === '') {
            $warn[] = 'Nomor izin edar BPOM/PIRT belum dicatat (Manual 1 BGN)';
        }

        // 6. Cek suhu penerimaan sesuai komoditas & kondisi
        if (in_array($kom, ['ikan', 'daging_unggas'], true)) {
            if ($suhu === null) {
                $warn[] = 'Suhu terima belum diukur (wajib termometer: segar 0–4 °C, beku ≤ -18 °C)';
            } elseif ($kondisi === 'beku') {
                if ($suhu > -18.0) {
                    $tolak[] = 'Suhu terima beku '.number_format($suhu, 1, ',', '.').' °C (> -18 °C) — rantai dingin putus';
                }
            } else {
                if ($suhu > 4.0) {
                    $tolak[] = 'Suhu terima segar '.number_format($suhu, 1, ',', '.').' °C (> 4 °C) — WAJIB DITOLAK ('.$meta['sop'].')';
                } elseif ($suhu < 0.0) {
                    $warn[] = 'Suhu segar < 0 °C (cek apakah bekas beku/refreeze)';
                }
            }
        } elseif ($kom === 'susu_pasteurisasi') {
            if ($suhu === null) {
                $warn[] = 'Suhu susu pasteurisasi belum diukur (wajib ≤ 4 °C per SOP.20)';
            } elseif ($suhu > 4.0) {
                $tolak[] = 'Suhu susu pasteurisasi '.number_format($suhu, 1, ',', '.').' °C (> 4 °C) — WAJIB DITOLAK (SOP.20)';
            }
        } elseif ($kom === 'susu_uht') {
            if ($suhu !== null && ($suhu < 18.0 || $suhu > 24.0)) {
                $warn[] = 'Suhu susu UHT '.number_format($suhu, 1, ',', '.').' °C (standar simpan sejuk 18–24 °C)';
            }
        } elseif ($kom === 'bahan_kering') {
            if ($suhu !== null && $suhu > 25.0) {
                $warn[] = 'Suhu bahan kering '.number_format($suhu, 1, ',', '.').' °C (> 25 °C batas gudang kering SOP.21)';
            }
        } elseif ($kom === 'olahan_kemasan' && $suhu !== null) {
            if ($kondisi === 'beku' && $suhu > -18.0) {
                $tolak[] = 'Olahan kemasan beku '.number_format($suhu, 1, ',', '.').' °C (> -18 °C) — WAJIB DITOLAK';
            } elseif (in_array($kondisi, ['segar', 'chiller'], true) && $suhu > 4.0) {
                $tolak[] = 'Olahan kemasan dingin '.number_format($suhu, 1, ',', '.').' °C (> 4 °C) — WAJIB DITOLAK';
            }
        } elseif ($kom === 'olahan_non_kemasan' && $suhu !== null && $suhu > 4.0) {
            $tolak[] = 'Olahan non-kemasan '.number_format($suhu, 1, ',', '.').' °C (> 4 °C batas chiller Manual 1)';
        }

        // 7. Kesesuaian PO & pemindahan ke wadah food grade
        if (array_key_exists('sesuai_po', $in) && ! $in['sesuai_po']) {
            $warn[] = 'Tidak sesuai spesifikasi PO — wajib catat & kabari pemasok';
        }
        if (array_key_exists('wadah_food_grade', $in) && ! $in['wadah_food_grade']) {
            $warn[] = 'Belum dipindahkan ke wadah food grade bersih (dilarang simpan dalam kemasan/kardus pemasok)';
        }

        if (! empty($tolak)) {
            return [
                'status' => 'ditolak',
                'badge' => 'red',
                'pesan' => implode('; ', array_merge($tolak, $warn)),
                'isu' => array_merge($tolak, $warn),
            ];
        }

        if (! empty($warn)) {
            return [
                'status' => 'peringatan',
                'badge' => 'orange',
                'pesan' => implode('; ', $warn),
                'isu' => $warn,
            ];
        }

        return [
            'status' => 'diterima',
            'badge' => 'green',
            'pesan' => 'Memenuhi standar '.$meta['sop'].' (Modul 1 BGN)',
            'isu' => [],
        ];
    }

    /** Agregasi data Log Penerimaan Bahan Baku (Modul 1 BGN) untuk Tab UI & PDF resmi. */
    public static function dataLaporanPenerimaan(string $dari, string $sampai, bool $includeFoto = true, ?string $komoditas = null): array
    {
        if (! Schema::hasTable('penerimaan_bahan_log')) {
            return ['dari' => $dari, 'sampai' => $sampai, 'komoditas' => $komoditas, 'rows' => collect(), 'ringkas' => ['total' => 0, 'diterima' => 0, 'peringatan' => 0, 'ditolak' => 0]];
        }

        $q = DB::table('penerimaan_bahan_log as p')
            ->leftJoin('po', 'po.id', '=', 'p.po_id')
            ->whereBetween('p.tanggal', [$dari, $sampai]);

        if ($komoditas && array_key_exists($komoditas, self::MODUL1_KOMODITAS)) {
            $q->where('p.komoditas', $komoditas);
        }

        $rows = $q->orderByDesc('p.tanggal')->orderByDesc('p.id')
            ->get(['p.*', 'po.nomor as po_nomor'])
            ->map(function ($r) use ($includeFoto) {
                $r->komoditas_label = self::MODUL1_KOMODITAS[$r->komoditas]['label'] ?? ucfirst(str_replace('_', ' ', (string) $r->komoditas));
                $r->komoditas_sop = self::MODUL1_KOMODITAS[$r->komoditas]['sop'] ?? 'Modul 1';
                $r->foto_src = ($includeFoto && ! empty($r->foto)) ? self::fotoBase64($r->foto) : null;

                return $r;
            });

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'komoditas' => $komoditas,
            'rows' => $rows,
            'ringkas' => [
                'total' => $rows->count(),
                'diterima' => $rows->where('status', 'diterima')->count(),
                'peringatan' => $rows->where('status', 'peringatan')->count(),
                'ditolak' => $rows->where('status', 'ditolak')->count(),
            ],
        ];
    }

    /** Daftar batch bahan ber-tanggal kedaluwarsa diurutkan paling cepat habis (FEFO — Modul 1 SOP.21 & Manual 1). */
    public static function fefoAlerts(int $limit = 15): array
    {
        $today = now()->toDateString();
        $batasSegera = now()->addDays(7)->toDateString();
        $list = [];

        if (Schema::hasTable('penerimaan_bahan_log')) {
            $pRows = DB::table('penerimaan_bahan_log')
                ->whereNotNull('tanggal_kedaluwarsa')
                ->where('status', '!=', 'ditolak')
                ->orderBy('tanggal_kedaluwarsa')
                ->limit($limit)
                ->get();
            foreach ($pRows as $r) {
                $list[] = [
                    'sumber' => 'Penerimaan M1',
                    'nama' => $r->nama_bahan,
                    'pemasok' => $r->pemasok ?: '—',
                    'qty' => $r->qty ? rtrim(rtrim(number_format((float) $r->qty, 2, ',', '.'), '0'), ',').' '.($r->satuan ?: '') : '—',
                    'tanggal_terima' => $r->tanggal,
                    'tanggal_buka' => $r->tanggal_buka,
                    'tanggal_kedaluwarsa' => $r->tanggal_kedaluwarsa,
                    'komoditas' => self::MODUL1_KOMODITAS[$r->komoditas]['label'] ?? $r->komoditas,
                ];
            }
        }

        if (Schema::hasTable('stok_mutasi') && Schema::hasColumn('stok_mutasi', 'tanggal_kedaluwarsa')) {
            $mRows = DB::table('stok_mutasi as m')
                ->join('stok_item as i', 'i.id', '=', 'm.stok_item_id')
                ->whereNotNull('m.tanggal_kedaluwarsa')
                ->where('m.jenis', 'masuk')
                ->orderBy('m.tanggal_kedaluwarsa')
                ->limit($limit)
                ->get(['m.*', 'i.nama as item_nama', 'i.satuan']);
            foreach ($mRows as $m) {
                $list[] = [
                    'sumber' => 'Mutasi Stok',
                    'nama' => $m->item_nama,
                    'pemasok' => $m->pemasok ?: '—',
                    'qty' => rtrim(rtrim(number_format((float) $m->qty, 2, ',', '.'), '0'), ',').' '.$m->satuan,
                    'tanggal_terima' => $m->tanggal,
                    'tanggal_buka' => $m->tanggal_buka,
                    'tanggal_kedaluwarsa' => $m->tanggal_kedaluwarsa,
                    'komoditas' => 'Gudang / Stok',
                ];
            }
        }

        usort($list, fn ($a, $b) => strcmp($a['tanggal_kedaluwarsa'], $b['tanggal_kedaluwarsa']));
        $list = array_slice($list, 0, $limit);

        $expired = 0;
        $segera = 0;
        foreach ($list as &$it) {
            $sisa = (int) Carbon::parse($today)->diffInDays(Carbon::parse($it['tanggal_kedaluwarsa']), false);
            $it['sisa_hari'] = $sisa;
            if ($it['tanggal_kedaluwarsa'] <= $today) {
                $it['level'] = 'expired';
                $it['badge'] = 'red';
                $it['label'] = $sisa < 0 ? 'KEDALUWARSA ('.abs($sisa).' hr lalu)' : 'KEDALUWARSA HARI INI';
                $expired++;
            } elseif ($it['tanggal_kedaluwarsa'] <= $batasSegera) {
                $it['level'] = 'segera';
                $it['badge'] = 'orange';
                $it['label'] = 'FEFO · '.$sisa.' hari lagi';
                $segera++;
            } else {
                $it['level'] = 'aman';
                $it['badge'] = 'green';
                $it['label'] = 'Aman · '.$sisa.' hari';
            }
        }
        unset($it);

        return [
            'items' => $list,
            'expired' => $expired,
            'segera' => $segera,
            'total' => count($list),
        ];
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
        $penerimaan = Schema::hasTable('penerimaan_bahan_log')
            ? DB::table('penerimaan_bahan_log')->whereDate('tanggal', $tanggal)->get()
            : collect();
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

        if ($penerimaan->isNotEmpty()) {
            $tolak = $penerimaan->where('status', 'ditolak')->count();
            $ok = $penerimaan->where('status', 'diterima')->count();
            $autoMap['penerimaan'] = [
                'nilai' => $penerimaan->count().' batch ('.$ok.' diterima'.($tolak > 0 ? ', '.$tolak.' ditolak' : '').')',
                'status' => $tolak > 0 ? 'deviasi' : 'aman',
                'sumber' => 'Auto: Tab Penerimaan M1',
            ];
        }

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
            'penerimaan' => Schema::hasTable('penerimaan_bahan_log') ? DB::table('penerimaan_bahan_log')->where('tanggal', '>=', $awalBulan)->count() : 0,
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
            ['no' => 1, 'nama' => 'Penerimaan bahan baku', 'status' => 'CCP 1', 'ringkas' => 'Segar/chiller 0–4 °C, beku ≤ -18 °C, UHT full cream plain 18–24 °C, cek PO, BPOM/PIRT & Halal, dry cleaning telur (jangan cuci), jangan cuci daging mentah, bebas formalin/boraks/Rhodamin B.'],
            ['no' => 2, 'nama' => 'Penyimpanan gudang kering', 'status' => 'PRP', 'ringkas' => 'Suhu ≤ 25 °C & RH ≤ 70%, rak/palet ≥ 15 cm dari lantai (non-kayu/triplek), pisah bahan kimia, FIFO/FEFO & kartu stok (SOP.21).'],
            ['no' => 3, 'nama' => 'Penyimpanan gudang basah / nabati', 'status' => 'PRP', 'ringkas' => 'Pindah ke wadah food grade tertutup; sayur daun 5–7 °C, umbi/akar 15–21 °C, buah suhu ruang/chiller; sink cuci terpisah dari hewani (SOP.11).'],
            ['no' => 4, 'nama' => 'Penyimpanan dingin & beku', 'status' => 'CCP 2', 'ringkas' => 'Chiller 0–4 °C (ikan/daging/susu pasteurisasi/olahan non-kemasan), Freezer ≤ -18 °C, dicatat 2× sehari & FIFO/FEFO.'],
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
            ['kode' => 'CCP 1', 'tahap' => 'Penerimaan Bahan Baku (Modul 1)', 'bahaya' => 'Biologis (rantai dingin putus, kontaminasi) & Kimia (formalin/boraks/Rhodamin B, tanpa izin edar)', 'batas' => 'Segar/Chiller 0–4 °C; Beku ≤ -18 °C; UHT full cream plain 18–24 °C; kemasan utuh; tidak kedaluwarsa; BPOM/PIRT & Halal; bebas formalin/boraks/Rhodamin B', 'pantau' => 'Termometer tusuk, uji organoleptik & inspeksi Modul 1 di Tab Penerimaan Bahan Baku setiap pengiriman', 'koreksi' => 'Tolak bahan tidak memenuhi syarat, catat di Log Penerimaan Modul 1, lapor & evaluasi pemasok'],
            ['kode' => 'CCP 2', 'tahap' => 'Penyimpanan Dingin, Beku & Gudang', 'bahaya' => 'Biologis (pertumbuhan patogen, jamur, toksin tahan panas)', 'batas' => 'Chiller 0–4 °C; Freezer ≤ -18 °C; Sayur daun 5–7 °C; Umbi 15–21 °C; UHT 18–24 °C; Gudang kering ≤ 25 °C & RH ≤ 70% (rak ≥ 15 cm non-kayu); FIFO/FEFO', 'pantau' => 'Catat suhu, kelembapan (RH) & foto display 2× sehari di Tab Suhu Ruang & Freezer', 'koreksi' => 'Setel ulang termostat/pintu/ventilasi, pindahkan stok ke unit cadangan/coolbox, musnahkan bila rusak'],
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
            'Paparan Kepatuhan SOP SPPG — Modul 1: Penerimaan dan Penyimpanan Bahan Baku (Direktorat Tata Kelola Pemenuhan Gizi, BGN, Desember 2026): SOP.11, SOP.12, SOP.18, SOP.19, SOP.20, SOP.21, SOP.25 & Manual 1.',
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
