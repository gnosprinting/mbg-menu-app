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

        foreach (['checklist', 'golden', 'suhu', 'ruang', 'kalibrasi', 'rencana'] as $tab) {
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
            '/export/suhu-harian.pdf?foto=0',
            '/export/suhu-ruang.pdf?jenis=freezer&foto=0',
            '/export/rencana-haccp.pdf',
        ] as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertStatus(200);
            $res->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $res->getContent(), "PDF header missing for {$url}");
        }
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
}
