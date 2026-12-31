<?php

namespace Database\Seeders;

use App\Services\GoldenHour;
use App\Services\Siklus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SuhuHaccpSeeder — data contoh realistis untuk modul Golden Hour, Pemantauan Suhu 4 Tahap,
 * Log Freezer/Chiller 2x sehari, Kalibrasi Alat Ukur, Bank Sampel, Uji Organoleptik, & Meta HACCP.
 * Bersifat idempoten (hanya mengisi bila tabel masih kosong).
 */
class SuhuHaccpSeeder extends Seeder
{
    public function run(): void
    {
        $today = now()->toDateString();

        // 1. Contoh Jadwal Golden Hour + FIFO/LIFO (2 mobil, 5 KPM)
        if (Schema::hasTable('golden_hour_batch') && DB::table('golden_hour_batch')->count() === 0) {
            $lok = DB::table('lokasi')->orderBy('id')->get();
            $sampleRutes = [
                ['nama_mobil' => 'Mobil 1', 'urutan_antar' => 1, 'lokasi_id' => $lok[0]->id ?? null, 'nama_kpm' => $lok[0]->nama ?? 'SDN 1 KPM 1', 'jumlah_porsi' => 180, 'jam_konsumsi' => '08:00'],
                ['nama_mobil' => 'Mobil 1', 'urutan_antar' => 2, 'lokasi_id' => $lok[1]->id ?? null, 'nama_kpm' => $lok[1]->nama ?? 'SDN 2 KPM 2', 'jumlah_porsi' => 160, 'jam_konsumsi' => '08:30'],
                ['nama_mobil' => 'Mobil 2', 'urutan_antar' => 1, 'lokasi_id' => $lok[2]->id ?? null, 'nama_kpm' => $lok[2]->nama ?? 'SMPN 1 KPM 1', 'jumlah_porsi' => 210, 'jam_konsumsi' => '09:00'],
                ['nama_mobil' => 'Mobil 2', 'urutan_antar' => 2, 'lokasi_id' => null, 'nama_kpm' => 'MTs Harapan KPM 2', 'jumlah_porsi' => 150, 'jam_konsumsi' => '09:30'],
            ];
            $calc = GoldenHour::hitung($sampleRutes, 30, 4);

            $batchId = DB::table('golden_hour_batch')->insertGetId([
                'tanggal' => $today,
                'nama_batch' => 'Batch 1',
                'hari_siklus' => 1,
                'toleransi_menit' => 30,
                'batas_jam_konsumsi' => 4,
                'jam_konsumsi_terakhir' => $calc['jam_konsumsi_terakhir'],
                'batas_konsumsi_akhir' => $calc['batas_konsumsi_akhir'],
                'jam_matang_pertama' => $calc['jam_matang_pertama'],
                'catatan' => 'Patokan KPM terakhir Mobil 2 (09:30 + 30 mnt = 10:00 − 4 jam → matang pertama 06:00).',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($calc['rutes'] as $r) {
                DB::table('golden_hour_rute')->insert([
                    'batch_id' => $batchId,
                    'nama_mobil' => $r['nama_mobil'],
                    'urutan_antar' => $r['urutan_antar'],
                    'urutan_muat' => $r['urutan_muat'],
                    'lokasi_id' => $r['lokasi_id'],
                    'nama_kpm' => $r['nama_kpm'],
                    'jumlah_porsi' => $r['jumlah_porsi'],
                    'jam_konsumsi' => $r['jam_konsumsi'],
                    'batas_konsumsi' => $r['batas_konsumsi'],
                    'batas_angkut_ompreng' => $r['batas_angkut_ompreng'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 2. Contoh Pemantauan Suhu 4 Tahap (Format Pilot Project BGN)
        if (Schema::hasTable('suhu_makanan_log') && DB::table('suhu_makanan_log')->count() === 0) {
            $rows = [
                ['tahap' => 'masak', 'kat' => 'Karbohidrat', 'menu' => 'Nasi putih', 'mulai' => '05:10', 'selesai' => '05:45', 'ruang' => null, 'u1' => ['05:45', 92.4, 93.1, 92.3], 'u2' => ['05:50', 91.8, 92.0, 91.6], 'status' => 'aman', 'cat' => 'Matang merata (≥ 75 °C)'],
                ['tahap' => 'masak', 'kat' => 'Protein Hewani', 'menu' => 'Ayam semur kecap', 'mulai' => '05:15', 'selesai' => '06:00', 'ruang' => null, 'u1' => ['06:00', 96.2, 95.8, 97.1], 'u2' => ['06:05', 94.5, 95.0, 94.8], 'status' => 'aman', 'cat' => 'Suhu inti daging aman (≥ 75 °C)'],
                ['tahap' => 'masak', 'kat' => 'Protein Nabati', 'menu' => 'Tahu bacem', 'mulai' => '05:25', 'selesai' => '06:00', 'ruang' => null, 'u1' => ['06:00', 93.5, 94.1, 93.8], 'u2' => null, 'status' => 'aman', 'cat' => 'Matang sempurna'],
                ['tahap' => 'masak', 'kat' => 'Serat / Sayur', 'menu' => 'Tumis buncis wortel', 'mulai' => '05:45', 'selesai' => '06:05', 'ruang' => null, 'u1' => ['06:05', 89.4, 90.2, 88.9], 'u2' => null, 'status' => 'aman', 'cat' => 'Segar dan matang'],
                ['tahap' => 'pendinginan', 'kat' => 'Protein Hewani', 'menu' => 'Ayam semur kecap', 'mulai' => '06:05', 'selesai' => '06:35', 'ruang' => 18.5, 'u1' => ['06:15', 79.2, 78.8, 79.5], 'u2' => ['06:25', 71.4, 71.0, 71.8], 'u3' => ['06:35', 64.5, 64.2, 64.8], 'status' => 'aman', 'cat' => 'Optimal 64,5 °C — siap pemorsian (30 mnt, AC 18,5 °C)'],
                ['tahap' => 'pemorsian', 'kat' => 'Protein Hewani', 'menu' => 'Ayam semur kecap', 'mulai' => '06:35', 'selesai' => '07:10', 'ruang' => 25.0, 'u1' => ['06:40', 63.8, 63.5, 64.1], 'u2' => ['06:55', 61.9, 62.2, 61.7], 'status' => 'aman', 'cat' => 'Pemorsian FIFO Mobil 1 & 2, segel label terpasang'],
            ];

            foreach ($rows as $r) {
                $u1 = $r['u1'];
                $u2 = $r['u2'] ?? null;
                $u3 = $r['u3'] ?? null;
                DB::table('suhu_makanan_log')->insert([
                    'tanggal' => $today,
                    'kloter' => 1,
                    'tahap' => $r['tahap'],
                    'kategori_menu' => $r['kat'],
                    'nama_menu' => $r['menu'],
                    'waktu_mulai' => $r['mulai'],
                    'waktu_selesai' => $r['selesai'],
                    'durasi_menit' => GoldenHour::diffMinutes($r['mulai'], $r['selesai']),
                    'suhu_ruang' => $r['ruang'],
                    'u1_waktu' => $u1[0], 'u1_t1' => $u1[1], 'u1_t2' => $u1[2], 'u1_t3' => $u1[3], 'u1_rata' => round(($u1[1] + $u1[2] + $u1[3]) / 3, 1),
                    'u2_waktu' => $u2 ? $u2[0] : null, 'u2_t1' => $u2 ? $u2[1] : null, 'u2_t2' => $u2 ? $u2[2] : null, 'u2_t3' => $u2 ? $u2[3] : null, 'u2_rata' => $u2 ? round(($u2[1] + $u2[2] + $u2[3]) / 3, 1) : null,
                    'u3_waktu' => $u3 ? $u3[0] : null, 'u3_t1' => $u3 ? $u3[1] : null, 'u3_t2' => $u3 ? $u3[2] : null, 'u3_t3' => $u3 ? $u3[3] : null, 'u3_rata' => $u3 ? round(($u3[1] + $u3[2] + $u3[3]) / 3, 1) : null,
                    'status' => $r['status'],
                    'catatan' => $r['cat'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('suhu_distribusi_log') && DB::table('suhu_distribusi_log')->count() === 0) {
            $lok = DB::table('lokasi')->orderBy('id')->get();
            DB::table('suhu_distribusi_log')->insert([
                ['tanggal' => $today, 'lokasi_id' => $lok[0]->id ?? null, 'nama_sekolah' => $lok[0]->nama ?? 'SDN 1', 'waktu_berangkat' => '07:20', 'waktu_tiba' => '07:40', 'durasi_menit' => 20, 'suhu_tiba' => 60.4, 'status' => 'aman', 'catatan' => 'Organoleptik guru baik, segel utuh', 'created_at' => now(), 'updated_at' => now()],
                ['tanggal' => $today, 'lokasi_id' => $lok[1]->id ?? null, 'nama_sekolah' => $lok[1]->nama ?? 'SDN 2', 'waktu_berangkat' => '07:20', 'waktu_tiba' => '07:52', 'durasi_menit' => 32, 'suhu_tiba' => 58.6, 'status' => 'peringatan', 'catatan' => 'Tiba > 30 mnt, tetap dikonsumsi sebelum 09:00 (aman Golden Hour)', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Schema::hasTable('haccp_catatan_harian') && DB::table('haccp_catatan_harian')->count() === 0) {
            DB::table('haccp_catatan_harian')->insert([
                'tanggal' => $today,
                'kendala' => 'Distribusi ke KPM ke-2 Mobil 1 sempat tersendat lalu lintas 5 menit, namun seluruh porsi tetap dikonsumsi dalam batas Golden Hour 4 jam.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Contoh Log Suhu Ruang / Freezer 2x sehari (5 hari)
        if (Schema::hasTable('suhu_ruang_log') && DB::table('suhu_ruang_log')->count() === 0) {
            $freezerData = [
                [4, '03:15', -20.1, '07:45', -18.8],
                [3, '03:20', -19.4, '08:10', -18.6],
                [2, '02:58', -21.2, '08:25', -17.6],
                [1, '03:10', -20.4, '08:05', -19.1],
                [0, '03:05', -19.8, '08:00', -18.9],
            ];
            foreach ($freezerData as [$subDays, $j1, $s1, $j2, $s2]) {
                $tgl = now()->subDays($subDays)->toDateString();
                DB::table('suhu_ruang_log')->insert([
                    ['tanggal' => $tgl, 'periode' => 'Periode 1', 'jenis_ruang' => 'freezer', 'nama_unit' => 'Freezer 1 (Protein)', 'sesi' => 1, 'jam' => $j1, 'suhu' => $s1, 'libur' => false, 'status' => $s1 <= -18.0 ? 'aman' : 'peringatan', 'catatan' => null, 'created_at' => now(), 'updated_at' => now()],
                    ['tanggal' => $tgl, 'periode' => 'Periode 1', 'jenis_ruang' => 'freezer', 'nama_unit' => 'Freezer 1 (Protein)', 'sesi' => 2, 'jam' => $j2, 'suhu' => $s2, 'libur' => false, 'status' => $s2 <= -18.0 ? 'aman' : 'peringatan', 'catatan' => $s2 > -18.0 ? 'Pintu sering dibuka saat persiapan, termostat dicek' : null, 'created_at' => now(), 'updated_at' => now()],
                ]);
            }
            // Contoh 1 hari Chiller hari ini
            $hasRh = Schema::hasColumn('suhu_ruang_log', 'kelembapan');
            $chillerRows = [
                ['tanggal' => $today, 'periode' => 'Periode 1', 'jenis_ruang' => 'chiller', 'nama_unit' => 'Chiller 1 (Protein & Bahan)', 'sesi' => 1, 'jam' => '03:10', 'suhu' => 2.8, 'libur' => false, 'status' => 'aman', 'catatan' => 'Stabil 0–4 °C (Modul 1)', 'created_at' => now(), 'updated_at' => now()],
                ['tanggal' => $today, 'periode' => 'Periode 1', 'jenis_ruang' => 'chiller', 'nama_unit' => 'Chiller 1 (Protein & Bahan)', 'sesi' => 2, 'jam' => '08:15', 'suhu' => 3.6, 'libur' => false, 'status' => 'aman', 'catatan' => 'Stabil 0–4 °C (Modul 1)', 'created_at' => now(), 'updated_at' => now()],
            ];
            if ($hasRh) {
                $chillerRows[0]['kelembapan'] = null;
                $chillerRows[1]['kelembapan'] = null;
            }
            DB::table('suhu_ruang_log')->insert($chillerRows);
        }

        // 3a. Contoh Log Gudang Kering (SOP.21 RH ≤ 70%) — idempoten meski tabel suhu_ruang_log sudah terisi freezer/chiller
        if (Schema::hasTable('suhu_ruang_log') && DB::table('suhu_ruang_log')->where('jenis_ruang', 'gudang_kering')->count() === 0) {
            $hasRh = Schema::hasColumn('suhu_ruang_log', 'kelembapan');
            $keringRows = [
                ['tanggal' => $today, 'periode' => 'Periode 1', 'jenis_ruang' => 'gudang_kering', 'nama_unit' => 'Gudang Kering Utama (Rak ≥ 15 cm)', 'sesi' => 1, 'jam' => '03:20', 'suhu' => 23.4, 'libur' => false, 'status' => 'aman', 'catatan' => 'Sesuai SOP.21 (≤ 25 °C & RH ≤ 70%, palet plastik)', 'created_at' => now(), 'updated_at' => now()],
                ['tanggal' => $today, 'periode' => 'Periode 1', 'jenis_ruang' => 'gudang_kering', 'nama_unit' => 'Gudang Kering Utama (Rak ≥ 15 cm)', 'sesi' => 2, 'jam' => '08:20', 'suhu' => 24.1, 'libur' => false, 'status' => 'aman', 'catatan' => 'Sesuai SOP.21 (≤ 25 °C & RH ≤ 70%, palet plastik)', 'created_at' => now(), 'updated_at' => now()],
            ];
            if ($hasRh) {
                $keringRows[0]['kelembapan'] = 58.0;
                $keringRows[1]['kelembapan'] = 62.0;
            }
            DB::table('suhu_ruang_log')->insert($keringRows);
        }

        // 3b. Contoh Log Penerimaan Bahan Baku Modul 1 BGN (SOP.11–SOP.21, SOP.25 & Manual 1)
        if (Schema::hasTable('penerimaan_bahan_log') && DB::table('penerimaan_bahan_log')->count() === 0) {
            DB::table('penerimaan_bahan_log')->insert([
                [
                    'tanggal' => $today, 'waktu' => '04:40', 'po_id' => null, 'stok_item_id' => null,
                    'komoditas' => 'daging_unggas', 'nama_bahan' => 'Daging ayam dada segar tanpa tulang',
                    'pemasok' => 'RPU Halal Sejahtera', 'qty' => 45, 'satuan' => 'kg', 'sesuai_po' => true,
                    'kondisi_suhu' => 'segar', 'suhu_terima' => 2.4, 'organoleptik' => 'baik',
                    'catatan_organoleptik' => 'Warna merah muda cerah, kenyal, tidak bau asam/lendir',
                    'izin_edar' => 'NKV-6372-014', 'halal_ok' => true, 'kemasan_utuh' => true,
                    'bebas_bahaya_kimia' => true, 'wadah_food_grade' => true,
                    'tanggal_produksi' => $today, 'tanggal_kedaluwarsa' => now()->addDays(2)->toDateString(), 'tanggal_buka' => null,
                    'checklist_json' => json_encode(['tidak_dicuci_sebelum_simpan', 'bukan_bekas_beku']),
                    'status' => 'diterima', 'dilaporkan_pemasok' => false, 'foto' => null,
                    'catatan' => 'Sesuai SOP.18 (0–4 °C), langsung masuk chiller tanpa dicuci',
                    'petugas' => 'Pengawas HACCP', 'user_id' => null, 'created_at' => now(), 'updated_at' => now(),
                ],
                [
                    'tanggal' => $today, 'waktu' => '04:55', 'po_id' => null, 'stok_item_id' => null,
                    'komoditas' => 'telur', 'nama_bahan' => 'Telur ayam ras segar',
                    'pemasok' => 'Peternakan Mandiri Banjar', 'qty' => 30, 'satuan' => 'kg', 'sesuai_po' => true,
                    'kondisi_suhu' => 'ruang', 'suhu_terima' => 23.5, 'organoleptik' => 'baik',
                    'catatan_organoleptik' => 'Cangkang utuh, tidak retak/pecah, bebas bau',
                    'izin_edar' => null, 'halal_ok' => true, 'kemasan_utuh' => true,
                    'bebas_bahaya_kimia' => true, 'wadah_food_grade' => true,
                    'tanggal_produksi' => null, 'tanggal_kedaluwarsa' => now()->addDays(12)->toDateString(), 'tanggal_buka' => null,
                    'checklist_json' => json_encode(['dry_cleaning_telur', 'pindah_egg_tray']),
                    'status' => 'diterima', 'dilaporkan_pemasok' => false, 'foto' => null,
                    'catatan' => 'Dry cleaning (tidak dicuci air), dipindah ke egg tray plastik bersih SPPG (SOP.19)',
                    'petugas' => 'Petugas Dapur', 'user_id' => null, 'created_at' => now(), 'updated_at' => now(),
                ],
                [
                    'tanggal' => $today, 'waktu' => '05:10', 'po_id' => null, 'stok_item_id' => null,
                    'komoditas' => 'susu_uht', 'nama_bahan' => 'Susu UHT Full Cream Plain 125 ml',
                    'pemasok' => 'Distributor Pangan Nusantara', 'qty' => 600, 'satuan' => 'kotak', 'sesuai_po' => true,
                    'kondisi_suhu' => 'ruang', 'suhu_terima' => 21.0, 'organoleptik' => 'baik',
                    'catatan_organoleptik' => 'Kemasan tetra pack utuh rapat, tidak menggembung/bocor',
                    'izin_edar' => 'BPOM RI MD 400810012345', 'halal_ok' => true, 'kemasan_utuh' => true,
                    'bebas_bahaya_kimia' => true, 'wadah_food_grade' => true,
                    'tanggal_produksi' => now()->subDays(20)->toDateString(), 'tanggal_kedaluwarsa' => now()->addDays(90)->toDateString(), 'tanggal_buka' => null,
                    'checklist_json' => json_encode(['full_cream_plain']),
                    'status' => 'diterima', 'dilaporkan_pemasok' => false, 'foto' => null,
                    'catatan' => 'Full cream plain sesuai SOP.20, simpan ruang sejuk 18–24 °C (FEFO)',
                    'petugas' => 'Ahli Gizi', 'user_id' => null, 'created_at' => now(), 'updated_at' => now(),
                ],
                [
                    'tanggal' => $today, 'waktu' => '05:20', 'po_id' => null, 'stok_item_id' => null,
                    'komoditas' => 'olahan_non_kemasan', 'nama_bahan' => 'Tahu putih segar',
                    'pemasok' => 'UMKM Tahu Murni Berkah (Tersertifikasi)', 'qty' => 25, 'satuan' => 'kg', 'sesuai_po' => true,
                    'kondisi_suhu' => 'chiller', 'suhu_terima' => 3.2, 'organoleptik' => 'baik',
                    'catatan_organoleptik' => 'Putih alami, aroma kedelai segar, tekstur padat wajar, bebas formalin',
                    'izin_edar' => 'PIRT-2156372010012-26', 'halal_ok' => true, 'kemasan_utuh' => true,
                    'bebas_bahaya_kimia' => true, 'wadah_food_grade' => true,
                    'tanggal_produksi' => $today, 'tanggal_kedaluwarsa' => now()->addDays(3)->toDateString(), 'tanggal_buka' => null,
                    'checklist_json' => json_encode(['pemasok_tertelusur']),
                    'status' => 'diterima', 'dilaporkan_pemasok' => false, 'foto' => null,
                    'catatan' => 'Dipindah ke wadah food grade tertutup berlabel tanggal, simpan chiller 0–4 °C (Manual 1)',
                    'petugas' => 'Pengawas HACCP', 'user_id' => null, 'created_at' => now(), 'updated_at' => now(),
                ],
            ]);
        }

        // 4. Contoh Kalibrasi Alat Ukur (SOP #21)
        if (Schema::hasTable('kalibrasi_alat_log') && DB::table('kalibrasi_alat_log')->count() === 0) {
            DB::table('kalibrasi_alat_log')->insert([
                ['tanggal' => $today, 'waktu' => '05:00', 'jenis_alat' => 'termometer', 'nama_merek' => 'Termometer Tusuk Digital #1 (ThermoPro)', 'kapasitas' => '-50 s/d 300 °C', 'nilai_acuan' => 0.00, 'nilai_ukur' => 0.10, 'selisih' => 0.10, 'batas_toleransi' => 0.50, 'hasil' => 'akurat', 'tindakan' => 'Lolos uji Ice Point (air es 0 °C), siap pakai', 'petugas' => 'Pengawas HACCP', 'created_at' => now(), 'updated_at' => now()],
                ['tanggal' => $today, 'waktu' => '05:05', 'jenis_alat' => 'timbangan_digital', 'nama_merek' => 'Timbangan Porsi Digital #1', 'kapasitas' => '5 kg', 'nilai_acuan' => 500.00, 'nilai_ukur' => 500.50, 'selisih' => 0.50, 'batas_toleransi' => 1.00, 'hasil' => 'akurat', 'tindakan' => 'Dalam batas toleransi ±1 g', 'petugas' => 'Petugas Dapur', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // 5. Contoh Bank Sampel & Uji Organoleptik (SOP #23)
        if (Schema::hasTable('bank_sampel_log') && DB::table('bank_sampel_log')->count() === 0) {
            DB::table('bank_sampel_log')->insert([
                ['tanggal' => $today, 'pengantaran_ke' => 1, 'nama_makanan' => 'Nasi putih + Ayam semur + Tahu bacem + Tumis buncis', 'berat_gram' => 100, 'suhu_simpan' => 3.5, 'disimpan_sampai' => now()->addDays(3)->toDateString(), 'status' => 'tersimpan', 'petugas' => 'Ahli Gizi', 'catatan' => 'Plastik klip steril berlabel tanggal & jam', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Schema::hasTable('organoleptik_log') && DB::table('organoleptik_log')->count() === 0) {
            DB::table('organoleptik_log')->insert([
                ['tanggal' => $today, 'tahap' => 'sebelum_antar', 'lokasi_nama' => 'Dapur SPPG', 'nama_makanan' => 'Ayam semur kecap', 'skor_warna' => 5, 'skor_aroma' => 5, 'skor_rasa' => 5, 'skor_tekstur' => 5, 'kesimpulan' => 'aman', 'petugas' => 'Ahli Gizi', 'keterangan' => 'Cokelat menarik, aroma gurih segar, tekstur empuk', 'created_at' => now(), 'updated_at' => now()],
                ['tanggal' => $today, 'tahap' => 'sebelum_antar', 'lokasi_nama' => 'Dapur SPPG', 'nama_makanan' => 'Tumis buncis wortel', 'skor_warna' => 5, 'skor_aroma' => 5, 'skor_rasa' => 4, 'skor_tekstur' => 5, 'kesimpulan' => 'aman', 'petugas' => 'Ahli Gizi', 'keterangan' => 'Warna cerah, tidak lembek, rasa pas', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // 6. Metadata awal Rencana HACCP 12 Langkah
        if (Schema::hasTable('haccp_rencana_meta') && DB::table('haccp_rencana_meta')->count() === 0) {
            $siklus = Siklus::aktif();
            DB::table('haccp_rencana_meta')->insert([
                'siklus_id' => $siklus->id,
                'periode_dari' => now()->startOfWeek()->toDateString(),
                'periode_sampai' => now()->startOfWeek()->addDays(max(4, $siklus->jumlah_hari - 1))->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 7. Template 12 Titik Checklist Otomatis HACCP (SOP BGN 2026 & Perban BGN 4/2026)
        self::seedChecklistTemplates();
    }

    /** Isi 12 template baku checklist HACCP SOP BGN secara idempoten (dipakai Demo maupun Produksi). */
    public static function seedChecklistTemplates(): void
    {
        if (! Schema::hasTable('haccp_checklist_template') || DB::table('haccp_checklist_template')->count() > 0) {
            return;
        }

        $templates = [
            [1, 'CCP 1', 'Penerimaan Bahan Baku', 'Segar/Chiller 0–4 °C, Beku ≤ -18 °C, UHT plain 18–24 °C, BPOM/PIRT & Halal, kemasan utuh, bebas formalin/boraks/Rhodamin B (Modul 1 BGN)', 'penerimaan'],
            [2, 'CCP 2', 'Penyimpanan Chiller & Freezer', 'Chiller 0–4 °C, Freezer ≤ -18 °C, Sayur daun 5–7 °C, Umbi 15–21 °C, Gudang kering ≤ 25 °C & RH ≤ 70% (rak ≥ 15 cm non-kayu), FIFO/FEFO', 'suhu_ruang'],
            [3, 'CCP 3', 'Pemasakan (Suhu Inti)', 'Suhu inti masakan matang ≥ 75 °C (unggas/daging min 74 °C, ikan ≥ 63 °C)', 'suhu_masak'],
            [4, 'CCP 4', 'Pendinginan Makanan (Resting)', 'Ruang AC < 20 °C, durasi ≤ 60 mnt, siap porsi di 63–65 °C', 'suhu_pendinginan'],
            [5, 'CCP 5', 'Pemorsian & Pelabelan Ompreng', 'Suhu ≥ 60 °C, ruang ≤ 30 °C, APD lengkap, segel ≥ 7×5 cm + jam batas & alergi', 'suhu_pemorsian'],
            [6, 'CCP 6', 'Distribusi & Golden Hour (4 Jam)', 'Durasi antar ≤ 30 mnt, ompreng tertutup rapat, konsumsi ≤ 4 jam sejak matang', 'distribusi'],
            [7, 'PRP Ketat', 'Penanganan Buah Segar', 'Cuci air mengalir / sanitasi food grade, pisau & talenan terpisah dari bahan mentah', null],
            [8, 'PRP', 'Personal Higiene & APD Penjamah', 'Cuci tangan 6 langkah, masker, penutup kepala, sarung tangan/penjepit, bebas luka', null],
            [9, 'PRP', 'Pemisahan Talenan & Pisau (Kode Warna)', 'Merah daging, Kuning unggas, Hijau sayur/buah, Biru ikan (SOP #35)', null],
            [10, 'PRP', 'Sanitasi Dapur, Air Bersih & Pest Control', 'Air layak, meja/alat bersih, bebas hama, tempat sampah tertutup (SOP #31–#39)', null],
            [11, 'PRP', 'Kalibrasi Alat Ukur (SOP #21)', 'Termometer uji Ice Point 0 °C (±0,5 °C) & timbangan akurat (±1 g / ±5 g)', 'kalibrasi'],
            [12, 'PRP', 'Bank Sampel & Uji Organoleptik (SOP #23)', 'Bank sampel ≥ 100 g (2–8 °C, 3 hari) & uji organoleptik skor ≥ 3 sebelum kirim', 'sampel_org'],
        ];

        foreach ($templates as [$urut, $kode, $titik, $batas, $auto]) {
            DB::table('haccp_checklist_template')->insert([
                'urutan' => $urut,
                'kode' => $kode,
                'titik_kontrol' => $titik,
                'batas' => $batas,
                'sumber_auto' => $auto,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
