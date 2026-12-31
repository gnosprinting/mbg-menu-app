<?php

namespace Database\Seeders;

use App\Services\Regulasi;
use App\Services\Siklus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ProductionSeeder — data master bersih & idempoten untuk instalasi klien SPPG baru.
 *
 * Hanya mengisi referensi wajib (pengaturan dasar, 13 kategori AKG 2019 + profil gramasi,
 * 4 cangkang siklus 5/6/10/12 hari, 23 bahan inti, 11 alergen, referensi DBMP & harga acuan,
 * serta 12 template checklist SOP BGN).
 *
 * TIDAK PERNAH memasukkan data contoh demo (sekolah/penerima palsu, menu contoh, stok palsu,
 * akun demo, atau log suhu/penerimaan fiktif) dan aman dijalankan ulang saat update aplikasi.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan dasar (hanya isi kunci yang belum ada agar tidak menimpa profil SPPG klien)
        $defaults = [
            'sppg_nama' => 'SPPG Baru',
            'sppg_yayasan' => '',
            'sppg_telepon' => '',
            'sppg_email' => '',
            'sppg_alamat' => '',
            'target_persen' => '30',
            'buffer_belanja' => '10',
            'natrium_max' => '600',
            'pola_siklus' => Siklus::POLA_LIMA,
            'panjang_siklus' => '10',
            'mode_regulasi' => Regulasi::MODE_BARU,
        ];
        foreach ($defaults as $k => $v) {
            if (! DB::table('pengaturan')->where('kunci', $k)->exists()) {
                DB::table('pengaturan')->insert([
                    'kunci' => $k, 'nilai' => $v,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // 2. 13 Kategori Penerima Manfaat baku (AKG 2019) + profil porsi gramasi awal
        $kategori = [
            ['B06', 'Bayi 6–7 bulan', 800, 15, null, null, 130, 4.5, 1, [30, 15, 10, 15, 20, 1, 0]],
            ['B08', 'Bayi 8–9 bulan', 800, 15, null, null, 185, 6, 2, [45, 20, 15, 20, 30, 1.5, 0]],
            ['B10', 'Bayi 10–11 bulan', 800, 15, null, null, 250, 8, 3, [60, 25, 20, 25, 40, 2, 0.3]],
            ['T12', '1–2 tahun', 1350, 20, 45, 215, null, null, 4, [90, 30, 25, 35, 50, 3, 0.5]],
            ['PAUD', 'PAUD/TK', 1400, 25, 50, 220, null, null, 5, [110, 35, 28, 45, 60, 4, 0.6]],
            ['SD13', 'SD kelas 1–3', 1650, 40, 55, 250, null, null, 6, [145, 45, 35, 60, 70, 5, 0.8]],
            ['SD46', 'SD kelas 4–6', 1950, 52, 65, 280, null, null, 7, [175, 55, 42, 70, 85, 6, 1.0]],
            ['SMP', 'SMP', 2225, 68, 75, 320, null, null, 8, [200, 60, 50, 80, 100, 7, 1.2]],
            ['SMA', 'SMA/SMK', 2375, 70, 85, 370, null, null, 9, [210, 65, 55, 85, 110, 8, 1.2]],
            ['GURU', 'Guru dan Kader', 2450, 63, 75, 360, null, null, 10, [200, 60, 50, 80, 100, 7, 1.2]],
            ['HAMIL', 'Ibu Hamil', 2550, 75, 75, 390, null, null, 11, [200, 65, 50, 90, 90, 5, 1.0]],
            ['MENYUSUI', 'Ibu Menyusui', 2580, 85, 75, 400, null, null, 12, [210, 65, 55, 90, 100, 5, 1.0]],
            ['PRE', 'Ibu Hamil Preeklampsia', 2550, 75, 75, 390, 765, 22.5, 13, [200, 75, 50, 90, 90, 5, 0.5]],
        ];

        foreach ($kategori as [$kode, $nama, $e, $p, $l, $kh, $te, $tp, $urut, $prof]) {
            $katId = DB::table('kategori')->where('kode', $kode)->value('id');
            if (! $katId) {
                $katId = DB::table('kategori')->insertGetId([
                    'kode' => $kode, 'nama' => $nama, 'akg_energi' => $e, 'akg_protein' => $p,
                    'akg_lemak' => $l, 'akg_kh' => $kh, 'target_energi' => $te, 'target_protein' => $tp,
                    'urutan' => $urut, 'khusus' => $kode === 'PRE',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if (! DB::table('profil_porsi')->where('kategori_id', $katId)->exists()) {
                DB::table('profil_porsi')->insert([
                    'kategori_id' => $katId,
                    'nasi' => $prof[0], 'hewani' => $prof[1], 'nabati' => $prof[2],
                    'sayur' => $prof[3], 'buah' => $prof[4], 'minyak' => $prof[5], 'garam' => $prof[6],
                    'susu' => in_array($kode, ['HAMIL', 'MENYUSUI', 'PRE'], true) ? 200 : 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // 3. Cangkang 4 siklus kosong siap diisi Ahli Gizi (5/10 & 6/12 hari)
        foreach ([
            [5, 'Siklus 5 Hari (Mingguan)'],
            [10, 'Siklus 10 Hari (Dua Mingguan)'],
            [6, 'Siklus 6 Hari (Pola Lama)'],
            [12, 'Siklus 12 Hari (Pola 6 Hari)'],
        ] as [$hari, $namaSiklus]) {
            if (! DB::table('siklus')->where('jumlah_hari', $hari)->exists()) {
                DB::table('siklus')->insert([
                    'nama' => $namaSiklus, 'versi' => '1.0', 'jumlah_hari' => $hari,
                    'status' => 'aktif', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // 4. Bahan inti TKPI (termasuk Nasi putih, Beras putih & bumbu wajib untuk konversi belanja)
        $bahanInti = [
            ['Nasi putih', 'Pokok', 180, 3.0, 0.3, 39.8, 1, 0.4, 100, 0, 'kg', '1½ (I)', '1½ centong'],
            ['Beras putih', 'Pokok', 357, 8.4, 1.7, 77.1, 1, 0.3, 100, 14000, 'kg', '—', '—'],
            ['Ayam dada', 'Hewani', 153, 19.0, 8.0, 0, 60, 0, 100, 38000, 'kg', '1 (II)', '1 ptg sdg'],
            ['Telur ayam', 'Hewani', 154, 12.4, 10.8, 0.7, 142, 0, 89, 29000, 'kg', '1 (II)', '1 btr'],
            ['Ikan kembung', 'Hewani', 103, 22.0, 1.0, 0, 62, 0, 80, 32000, 'kg', '1 (II)', '1 ptg sdg'],
            ['Ikan lele', 'Hewani', 84, 16.5, 1.2, 0, 60, 0, 80, 28000, 'kg', '1 (II)', '1 ptg sdg'],
            ['Hati ayam', 'Hewani', 261, 27.0, 16.0, 0, 84, 0, 100, 45000, 'kg', '1 (II)', '1 ptg sdg'],
            ['Tempe', 'Nabati', 201, 20.8, 8.8, 13.5, 9, 1.4, 100, 12000, 'kg', '¾ (III)', '1½ ptg sdg'],
            ['Tahu', 'Nabati', 68, 7.8, 4.6, 1.6, 2, 0.1, 100, 9000, 'kg', '¼ (III)', '¼ bh bsr'],
            ['Kangkung', 'Sayur', 28, 3.0, 0.5, 4.6, 60, 3.2, 70, 8000, 'kg', '½ (IV-B)', '½ gls'],
            ['Bayam', 'Sayur', 36, 3.5, 0.5, 6.5, 79, 2.9, 71, 9000, 'kg', '½ (IV-B)', '½ gls'],
            ['Wortel', 'Sayur', 36, 1.0, 0.6, 7.9, 69, 0.8, 80, 11000, 'kg', '½ (IV-B)', '½ gls'],
            ['Labu siam', 'Sayur', 26, 0.6, 0.1, 5.5, 2, 0.9, 100, 7000, 'kg', '½ (IV-B)', '½ gls'],
            ['Pisang ambon', 'Buah', 99, 1.2, 0.2, 25.8, 1, 0.7, 75, 12000, 'kg', '1½ (V)', '1½ bh kcl'],
            ['Pepaya', 'Buah', 46, 0.5, 0.1, 12.2, 8, 1.6, 75, 8000, 'kg', '1 (V)', '1 ptg sdg'],
            ['Jeruk manis', 'Buah', 45, 0.9, 0.1, 11.2, 2, 0.4, 72, 15000, 'kg', '1½ (V)', '1½ bh kcl'],
            ['Semangka', 'Buah', 32, 0.5, 0.2, 7.2, 1, 0.2, 46, 7000, 'kg', '1 (V)', '½ ptg bsr'],
            ['Melon', 'Buah', 37, 0.5, 0.1, 9.1, 1, 0.4, 60, 10000, 'kg', '1 (V)', '½ ptg bsr'],
            ['Minyak kelapa sawit', 'Minyak', 884, 0, 100, 0, 0, 0, 100, 17000, 'L', '1 (VII)', '1 sdt'],
            ['Kecap manis', 'Bumbu', 46, 0.9, 0, 9.8, 4000, 0, 100, 20000, 'L', '—', '¼ sdm'],
            ['Garam beryodium', 'Bumbu', 0, 0, 0, 0, 39000, 0, 100, 12000, 'kg', '—', '¼ sdt'],
            ['Gula putih', 'Bumbu', 394, 0, 0, 94.0, 1, 0, 100, 17000, 'kg', '1 (VIII)', '1 sdm'],
        ];
        foreach ($bahanInti as $b) {
            if (! DB::table('bahan')->where('nama', $b[0])->exists()) {
                $bid = DB::table('bahan')->insertGetId([
                    'nama' => $b[0], 'kelompok' => $b[1], 'energi' => $b[2], 'protein' => $b[3],
                    'lemak' => $b[4], 'kh' => $b[5], 'natrium' => $b[6], 'serat' => $b[7],
                    'bdd' => $b[8], 'harga' => $b[9], 'satuan' => $b[10],
                    'sp_label' => $b[11], 'urt_label' => $b[12],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if (Schema::hasTable('bahan_versi')) {
                    DB::table('bahan_versi')->insert([
                        'bahan_id' => $bid, 'berlaku_dari' => now()->toDateString(), 'berlaku_sampai' => null,
                        'energi' => $b[2], 'protein' => $b[3], 'lemak' => $b[4], 'kh' => $b[5],
                        'natrium' => $b[6], 'serat' => $b[7], 'vit_a' => 0, 'vit_b' => 0,
                        'bdd' => $b[8], 'harga' => $b[9], 'satuan' => $b[10],
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        // 5. Master 11 Alergen baku
        foreach (['Ikan', 'Telur', 'Ayam', 'Kedelai', 'Susu', 'Kacang', 'Gluten', 'Udang', 'Kerang', 'Wijen', 'Kacang pohon'] as $al) {
            if (! DB::table('alergen')->where('nama', $al)->exists()) {
                DB::table('alergen')->insert(['nama' => $al]);
            }
        }

        // 6. Referensi DBMP & Harga Acuan (hanya jika masih kosong agar tidak menimpa data klien)
        if (Schema::hasTable('dbmp') && DB::table('dbmp')->count() === 0) {
            $this->call(ReferenceSeeder::class);
        }
        if (Schema::hasTable('sumber_data') && ! DB::table('sumber_data')->where('kode', 'DBMP')->exists()) {
            DB::table('sumber_data')->insert([
                'kode' => 'DBMP',
                'nama' => 'Daftar Bahan Makanan Penukar (DBMP)',
                'penerbit' => 'PERSAGI & ASDI',
                'tahun' => 'edisi 5',
                'keterangan' => '8 golongan penukar dengan ukuran rumah tangga (URT) dan gram per satuan penukar.',
                'jumlah_baris' => Schema::hasTable('dbmp') ? DB::table('dbmp')->count() : 8,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // 7. 12 Template Checklist HACCP SOP BGN (termasuk Modul 1)
        SuhuHaccpSeeder::seedChecklistTemplates();
    }
}
