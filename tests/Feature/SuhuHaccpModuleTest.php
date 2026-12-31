<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoldenHour;
use App\Services\SuhuHaccp;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuhuHaccpModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_golden_hour_calculation_and_fifo_lifo_ordering(): void
    {
        // Contoh 1: Sekolah A konsumsi 07:30 + 30 mnt = 08:00 - 4 jam = 04:00
        $res1 = GoldenHour::hitung([
            ['nama_mobil' => 'Mobil 1', 'urutan_antar' => 1, 'nama_kpm' => 'Sekolah A', 'jumlah_porsi' => 120, 'jam_konsumsi' => '07:30'],
        ], 30, 4);

        $this->assertTrue($res1['valid']);
        $this->assertSame('08:00', $res1['batas_konsumsi_akhir']);
        $this->assertSame('04:00', $res1['jam_matang_pertama']);

        // Contoh 2: Multi-mobil (Mobil 1 08:30, Mobil 2 09:30 -> matang pertama 06:00, LIFO loading)
        $res2 = GoldenHour::hitung([
            ['nama_mobil' => 'Mobil 1', 'urutan_antar' => 1, 'nama_kpm' => 'KPM 1', 'jumlah_porsi' => 100, 'jam_konsumsi' => '08:00'],
            ['nama_mobil' => 'Mobil 1', 'urutan_antar' => 2, 'nama_kpm' => 'KPM 2', 'jumlah_porsi' => 100, 'jam_konsumsi' => '08:30'],
            ['nama_mobil' => 'Mobil 2', 'urutan_antar' => 1, 'nama_kpm' => 'KPM B1', 'jumlah_porsi' => 150, 'jam_konsumsi' => '09:00'],
            ['nama_mobil' => 'Mobil 2', 'urutan_antar' => 2, 'nama_kpm' => 'KPM B2', 'jumlah_porsi' => 150, 'jam_konsumsi' => '09:30'],
        ], 30, 4);

        $this->assertSame('10:00', $res2['batas_konsumsi_akhir']);
        $this->assertSame('06:00', $res2['jam_matang_pertama']);
        // LIFO loading Mobil 1: KPM 2 harus dimuat pertama (urutan_muat = 1, paling dalam)
        $m1Loading = $res2['mobil'][0]['lifo_loading'];
        $this->assertSame('KPM 2', $m1Loading[0]['nama_kpm']);
        $this->assertSame(1, $m1Loading[0]['urutan_muat']);
        $this->assertSame('KPM 1', $m1Loading[1]['nama_kpm']);
        $this->assertSame(2, $m1Loading[1]['urutan_muat']);
    }

    public function test_all_six_haccp_tabs_and_label_ompreng_render_cleanly(): void
    {
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();

        foreach (['checklist', 'penerimaan', 'golden', 'suhu', 'ruang', 'kalibrasi', 'rencana'] as $tab) {
            $this->actingAs($gizi)
                ->get('/haccp?tab='.$tab)
                ->assertStatus(200);
        }

        $this->actingAs($gizi)
            ->get('/haccp/label-ompreng')
            ->assertStatus(200)
            ->assertSee('HARUS DIKONSUMSI SEBELUM PUKUL')
            ->assertSee('MAKANAN WAJIB DIKONSUMSI DI TEMPAT');
    }

    public function test_store_suhu_makanan_detects_ccp3_deviation_and_syncs_haccp_log(): void
    {
        $pengawas = User::where('email', 'haccp@wareg.id')->firstOrFail();
        $today = now()->toDateString();

        $beforeDev = DB::table('haccp_log')->where('status', 'deviasi')->count();

        // Suhu masak < 75 °C harus otomatis memicu status deviasi & masuk haccp_log
        $this->actingAs($pengawas)
            ->post('/haccp/suhu-makanan', [
                'tanggal' => $today,
                'kloter' => 1,
                'tahap' => 'masak',
                'kategori_menu' => 'Protein Hewani',
                'nama_menu' => 'Ayam Uji Kurang Matang',
                'waktu_mulai' => '05:00',
                'waktu_selesai' => '05:30',
                'u1_waktu' => '05:30',
                'u1_t1' => 68.0,
                'u1_t2' => 69.0,
                'u1_t3' => 70.0,
            ])
            ->assertRedirect('/haccp?tab=suhu&tanggal='.$today)
            ->assertSessionHas('galat');

        $saved = DB::table('suhu_makanan_log')->where('nama_menu', 'Ayam Uji Kurang Matang')->first();
        $this->assertNotNull($saved);
        $this->assertSame(69.0, (float) $saved->u1_rata);
        $this->assertSame('deviasi', $saved->status);
        $this->assertSame($beforeDev + 1, DB::table('haccp_log')->where('status', 'deviasi')->count());
    }

    public function test_store_ruang_kalibrasi_sampel_organoleptik_and_rencana_rbac(): void
    {
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();
        $dapur = User::where('email', 'sari@wareg.id')->firstOrFail();
        $today = now()->toDateString();

        // Log suhu freezer (libur)
        $this->actingAs($dapur)
            ->post('/haccp/suhu-ruang', [
                'tanggal' => $today,
                'jenis_ruang' => 'freezer',
                'nama_unit' => 'Freezer 1',
                'sesi' => 1,
                'libur' => 1,
            ])
            ->assertRedirect('/haccp?tab=ruang&jenis=freezer');

        // Kalibrasi termometer tidak akurat (selisih 1.2 °C > 0.5 °C)
        $eval = SuhuHaccp::evaluasiKalibrasi('termometer', 0.0, 1.2);
        $this->assertSame('tidak_akurat', $eval['hasil']);

        $this->actingAs($dapur)
            ->post('/haccp/kalibrasi', [
                'tanggal' => $today,
                'jenis_alat' => 'termometer',
                'nama_merek' => 'Termo Uji',
                'nilai_acuan' => 0,
                'nilai_ukur' => 0.2,
            ])
            ->assertRedirect('/haccp?tab=kalibrasi')
            ->assertSessionHas('ok');

        // Bank sampel (otomatis +3 hari)
        $this->actingAs($gizi)
            ->post('/haccp/sampel', [
                'tanggal' => $today,
                'pengantaran_ke' => 1,
                'nama_makanan' => 'Sampel Menu Uji',
                'berat_gram' => 100,
                'suhu_simpan' => 4.0,
            ])
            ->assertRedirect('/haccp?tab=kalibrasi');

        $smp = DB::table('bank_sampel_log')->where('nama_makanan', 'Sampel Menu Uji')->first();
        $this->assertSame(now()->addDays(3)->toDateString(), $smp->disimpan_sampai);

        // Uji organoleptik skor 2 -> otomatis tidak_aman
        $this->actingAs($gizi)
            ->post('/haccp/organoleptik', [
                'tanggal' => $today,
                'tahap' => 'sebelum_antar',
                'nama_makanan' => 'Sayur Asam Uji',
                'skor_warna' => 4,
                'skor_aroma' => 2,
                'skor_rasa' => 4,
                'skor_tekstur' => 4,
            ])
            ->assertRedirect('/haccp?tab=kalibrasi')
            ->assertSessionHas('galat');

        $org = DB::table('organoleptik_log')->where('nama_makanan', 'Sayur Asam Uji')->first();
        $this->assertSame('tidak_aman', $org->kesimpulan);

        // RBAC: dapur tidak boleh mengubah metadata Rencana HACCP; gizi boleh.
        $this->actingAs($dapur)
            ->post('/haccp/rencana-meta', [
                'periode_dari' => $today,
                'periode_sampai' => $today,
            ])
            ->assertStatus(403);

        $this->actingAs($gizi)
            ->post('/haccp/rencana-meta', [
                'periode_dari' => $today,
                'periode_sampai' => $today,
                'diagram_dikonfirmasi_tgl' => $today,
                'diagram_dikonfirmasi_oleh' => 'Rina Nurhaliza',
                'validasi_tgl' => $today,
                'validasi_oleh' => 'Tim HACCP SPPG',
                'revisi_baru' => 'Rev 1.0 Awal',
            ])
            ->assertRedirect('/haccp?tab=rencana');
    }

    public function test_three_official_haccp_pdfs_render_successfully(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        foreach ([
            '/export/penerimaan-bahan.pdf?foto=0',
            '/export/suhu-harian.pdf?foto=0',
            '/export/suhu-ruang.pdf?jenis=freezer&foto=0',
            '/export/suhu-ruang.pdf?jenis=gudang_kering&foto=0',
            '/export/rencana-haccp.pdf',
        ] as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertStatus(200);
            $res->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $res->getContent(), "PDF header missing for {$url}");
        }

        // RBAC: Akuntan tidak boleh mengunduh PDF Penerimaan Bahan (klinis/HACCP)
        $akuntan = User::where('email', 'akuntan@wareg.id')->firstOrFail();
        $this->actingAs($akuntan)->get('/export/penerimaan-bahan.pdf')->assertStatus(403);
    }

    public function test_automatic_checklist_sync_batch_save_and_template_crud(): void
    {
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();
        $dapur = User::where('email', 'sari@wareg.id')->firstOrFail();
        $today = now()->toDateString();

        // 1. Auto-sync harus menghasilkan 12 item SOP BGN dan menarik nilai aktual dari tab suhu/kalibrasi
        $auto = SuhuHaccp::checklistOtomatisHari($today);
        $this->assertCount(12, $auto);
        $ccp3 = collect($auto)->firstWhere('kode', 'CCP 3');
        $this->assertNotNull($ccp3);
        $this->assertSame('Auto: Tab Suhu Makanan', $ccp3['auto_sumber_label']);

        // 2. Simpan batch checklist (upsert — simpan 2x tidak menggandakan baris)
        $payload = [
            'tanggal' => $today,
            'items' => array_map(fn ($row) => [
                'template_id' => $row['template_id'],
                'nilai' => $row['nilai'],
                'status' => $row['kode'] === 'CCP 1' ? 'deviasi' : 'aman',
                'tindakan' => $row['kode'] === 'CCP 1' ? 'Tolak bahan kemasan sobek' : '',
            ], $auto),
        ];

        $this->actingAs($dapur)->post('/haccp/checklist-batch', $payload)
            ->assertRedirect('/haccp?tab=checklist&tanggal='.$today)
            ->assertSessionHas('galat');

        $countFirst = DB::table('haccp_log')->whereDate('tanggal', $today)->whereNotNull('template_id')->count();
        $this->assertSame(12, $countFirst);

        // Simpan ulang tanggal sama harus update (tetap 12 baris, bukan 24)
        $payload['items'][0]['status'] = 'aman';
        $this->actingAs($dapur)->post('/haccp/checklist-batch', $payload)
            ->assertRedirect('/haccp?tab=checklist&tanggal='.$today)
            ->assertSessionHas('ok');
        $this->assertSame(12, DB::table('haccp_log')->whereDate('tanggal', $today)->whereNotNull('template_id')->count());

        // 3. RBAC Template: dapur ditolak (403); gizi/admin/pengawas boleh tambah, edit, toggle
        $this->actingAs($dapur)->post('/haccp/template', [
            'kode' => 'PRP',
            'titik_kontrol' => 'Cek Kendaraan',
            'batas' => 'Bersih & bebas bau',
        ])->assertStatus(403);

        $this->actingAs($gizi)->post('/haccp/template', [
            'kode' => 'PRP',
            'titik_kontrol' => 'Cek Kendaraan Pengantar',
            'batas' => 'Boks bersih & bebas bahan kimia',
        ])->assertRedirect('/haccp?tab=checklist#kelola-template');

        $tpl = DB::table('haccp_checklist_template')->where('titik_kontrol', 'Cek Kendaraan Pengantar')->first();
        $this->assertNotNull($tpl);

        $this->actingAs($gizi)->post('/haccp/template/'.$tpl->id, [
            'urutan' => 13,
            'kode' => 'PRP',
            'titik_kontrol' => 'Cek Kendaraan Pengantar MBG',
            'batas' => 'Boks bersih & suhu terjaga',
        ])->assertRedirect('/haccp?tab=checklist#kelola-template');

        $this->actingAs($gizi)->post('/haccp/template/'.$tpl->id.'/toggle')
            ->assertRedirect('/haccp?tab=checklist#kelola-template');
        $this->assertFalse((bool) DB::table('haccp_checklist_template')->where('id', $tpl->id)->value('aktif'));

        // 4. Input suhu minus dengan koma Indonesia ("-20,1") & Unicode minus ("−18,5") harus tersimpan akurat
        $this->actingAs($dapur)->post('/haccp/suhu-ruang', [
            'tanggal' => $today,
            'jenis_ruang' => 'freezer',
            'nama_unit' => 'Freezer Uji Minus',
            'sesi' => 2,
            'suhu' => '-20,1',
        ])->assertRedirect('/haccp?tab=ruang&jenis=freezer')->assertSessionHas('ok');

        $savedMin = DB::table('suhu_ruang_log')->where('nama_unit', 'Freezer Uji Minus')->first();
        $this->assertNotNull($savedMin);
        $this->assertSame(-20.1, (float) $savedMin->suhu);
        $this->assertSame('aman', $savedMin->status);

        $this->actingAs($dapur)->post('/haccp/kalibrasi', [
            'tanggal' => $today,
            'jenis_alat' => 'termometer',
            'nama_merek' => 'Termo Minus',
            'nilai_acuan' => '0',
            'nilai_ukur' => '−0,2',
        ])->assertRedirect('/haccp?tab=kalibrasi')->assertSessionHas('ok');
        $this->assertSame(-0.2, (float) DB::table('kalibrasi_alat_log')->where('nama_merek', 'Termo Minus')->value('nilai_ukur'));
    }

    public function test_modul1_penerimaan_storage_rh_organoleptik_and_fefo_compliance(): void
    {
        $pengawas = User::where('email', 'haccp@wareg.id')->firstOrFail();
        $dapur = User::where('email', 'sari@wareg.id')->firstOrFail();
        $today = now()->toDateString();

        // 1. CCP 1 auto-sync dari Penerimaan Bahan Modul 1 (data seed)
        $auto = SuhuHaccp::checklistOtomatisHari($today);
        $ccp1 = collect($auto)->firstWhere('kode', 'CCP 1');
        $this->assertNotNull($ccp1);
        $this->assertSame('Auto: Tab Penerimaan M1', $ccp1['auto_sumber_label']);

        // 2. Ikan segar suhu 6,5 °C (> 4 °C) wajib DITOLAK & otomatis sinkron ke deviasi haccp_log (SOP.12)
        $beforeDev = DB::table('haccp_log')->where('status', 'deviasi')->count();
        $this->actingAs($pengawas)->post('/haccp/penerimaan', [
            'tanggal' => $today,
            'komoditas' => 'ikan',
            'nama_bahan' => 'Ikan Kembung Suhu Tinggi',
            'pemasok' => 'Pemasok Ikan Uji',
            'qty' => '15,5',
            'satuan' => 'kg',
            'kondisi_suhu' => 'segar',
            'suhu_terima' => '6,5',
            'organoleptik' => 'baik',
            'sesuai_po' => 1,
            'kemasan_utuh' => 1,
            'halal_ok' => 1,
            'bebas_bahaya_kimia' => 1,
            'wadah_food_grade' => 1,
            'dilaporkan_pemasok' => 1,
        ])->assertRedirect('/haccp?tab=penerimaan')->assertSessionHas('galat');

        $ikan = DB::table('penerimaan_bahan_log')->where('nama_bahan', 'Ikan Kembung Suhu Tinggi')->first();
        $this->assertNotNull($ikan);
        $this->assertSame('ditolak', $ikan->status);
        $this->assertSame($beforeDev + 1, DB::table('haccp_log')->where('status', 'deviasi')->count());

        // 3. Bahan kedaluwarsa atau terindikasi bahaya kimia wajib DITOLAK (Manual 1)
        $evExp = SuhuHaccp::evaluasiPenerimaan([
            'tanggal' => $today,
            'komoditas' => 'olahan_kemasan',
            'kondisi_suhu' => 'ruang',
            'organoleptik' => 'baik',
            'tanggal_kedaluwarsa' => now()->subDay()->toDateString(),
        ]);
        $this->assertSame('ditolak', $evExp['status']);

        $evKim = SuhuHaccp::evaluasiPenerimaan([
            'tanggal' => $today,
            'komoditas' => 'olahan_non_kemasan',
            'kondisi_suhu' => 'chiller',
            'suhu_terima' => 3.0,
            'organoleptik' => 'baik',
            'bebas_bahaya_kimia' => false,
        ]);
        $this->assertSame('ditolak', $evKim['status']);

        // 4. Penerimaan lolos + tautan stok masuk otomatis menambahkan stok & mutasi FEFO
        $stokItem = DB::table('stok_item')->first();
        $this->assertNotNull($stokItem);
        $stokAwal = (float) $stokItem->stok;
        $edTgl = now()->addDays(5)->toDateString();

        $this->actingAs($dapur)->post('/haccp/penerimaan', [
            'tanggal' => $today,
            'komoditas' => 'telur',
            'nama_bahan' => 'Telur Dry Cleaning Uji',
            'pemasok' => 'Peternakan Uji',
            'stok_item_id' => $stokItem->id,
            'qty' => 10,
            'satuan' => $stokItem->satuan,
            'kondisi_suhu' => 'ruang',
            'suhu_terima' => 22.0,
            'organoleptik' => 'baik',
            'tanggal_kedaluwarsa' => $edTgl,
            'sesuai_po' => 1,
            'kemasan_utuh' => 1,
            'halal_ok' => 1,
            'bebas_bahaya_kimia' => 1,
            'wadah_food_grade' => 1,
            'masuk_stok' => 1,
        ])->assertRedirect('/haccp?tab=penerimaan')->assertSessionHas('ok');

        $this->assertSame($stokAwal + 10.0, (float) DB::table('stok_item')->where('id', $stokItem->id)->value('stok'));
        $mut = DB::table('stok_mutasi')->where('stok_item_id', $stokItem->id)->where('tanggal_kedaluwarsa', $edTgl)->first();
        $this->assertNotNull($mut);

        // 5. Aturan Suhu Ruang Modul 1: Chiller > 4 °C deviasi, Gudang Kering RH > 70% deviasi, Sayur/Umbi/UHT valid
        $this->assertSame('deviasi', SuhuHaccp::evaluasiSuhuRuang('chiller', 4.5)['status']);
        $this->assertSame('aman', SuhuHaccp::evaluasiSuhuRuang('chiller_sayur', 6.0)['status']);
        $this->assertSame('deviasi', SuhuHaccp::evaluasiSuhuRuang('chiller_sayur', 9.0)['status']);
        $this->assertSame('aman', SuhuHaccp::evaluasiSuhuRuang('ruang_umbi', 18.0)['status']);
        $this->assertSame('aman', SuhuHaccp::evaluasiSuhuRuang('ruang_uht', 21.0)['status']);
        $this->assertSame('deviasi', SuhuHaccp::evaluasiSuhuRuang('gudang_kering', 24.0, false, 78.0)['status']);

        $this->actingAs($dapur)->post('/haccp/suhu-ruang', [
            'tanggal' => $today,
            'jenis_ruang' => 'gudang_kering',
            'nama_unit' => 'Gudang Kering Uji RH',
            'sesi' => 1,
            'suhu' => '24,0',
            'kelembapan' => '76',
        ])->assertRedirect('/haccp?tab=ruang&jenis=gudang_kering')->assertSessionHas('galat');
        $rhRow = DB::table('suhu_ruang_log')->where('nama_unit', 'Gudang Kering Uji RH')->first();
        $this->assertSame(76.0, (float) $rhRow->kelembapan);
        $this->assertSame('deviasi', $rhRow->status);

        // 6. Uji organoleptik saat_penerimaan & tampilan FEFO di /stok
        $this->actingAs($pengawas)->post('/haccp/organoleptik', [
            'tanggal' => $today,
            'tahap' => 'saat_penerimaan',
            'lokasi_nama' => 'Area Penerimaan SPPG',
            'nama_makanan' => 'Daging Ayam Mentah',
            'skor_warna' => 5,
            'skor_aroma' => 5,
            'skor_rasa' => 5,
            'skor_tekstur' => 5,
        ])->assertRedirect('/haccp?tab=kalibrasi')->assertSessionHas('ok');

        $this->actingAs($dapur)->get('/stok')
            ->assertStatus(200)
            ->assertSee('Pemantauan Batch FEFO')
            ->assertSee('Telur Dry Cleaning Uji');
    }
}
