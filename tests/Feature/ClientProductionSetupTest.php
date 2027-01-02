<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientProductionSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_klien_creates_clean_production_database_and_all_pages_render_200(): void
    {
        config(['demo.enabled' => false, 'demo.show_landing' => false, 'plan.active' => 'pro']);

        $exit = Artisan::call('mbg:setup-klien', [
            '--sppg' => 'SPPG Harapan Bangsa',
            '--yayasan' => 'Yayasan Harapan Bangsa',
            '--sppg-id' => 'SPPG-6372-099',
            '--admin-nama' => 'Budi Santoso',
            '--admin-email' => 'admin@harapan.test',
            '--admin-password' => 'SandiKuat123!',
            '--gizi-nama' => 'Siti Rahma',
            '--gizi-email' => 'gizi@harapan.test',
            '--gizi-password' => 'SandiGizi123!',
            '--skip-tkpi' => true,
        ]);

        $this->assertSame(0, $exit);

        // Master wajib tersedia lengkap
        $this->assertSame(13, DB::table('kategori')->count());
        $this->assertSame(13, DB::table('profil_porsi')->count());
        $this->assertSame(4, DB::table('siklus')->count());
        $this->assertSame(11, DB::table('alergen')->count());
        $this->assertSame(12, DB::table('haccp_checklist_template')->count());
        $this->assertSame('SPPG Harapan Bangsa', DB::table('pengaturan')->where('kunci', 'sppg_nama')->value('nilai'));

        // Nol data dummy demo (sekolah palsu, menu contoh, log suhu/penerimaan palsu)
        $this->assertSame(0, DB::table('lokasi')->count());
        $this->assertSame(0, DB::table('penerima_kategori')->count());
        $this->assertSame(0, DB::table('menu_hari')->count());
        $this->assertSame(0, DB::table('stok_item')->count());
        $this->assertSame(0, DB::table('haccp_log')->count());
        $this->assertSame(0, DB::table('penerimaan_bahan_log')->count());
        $this->assertSame(2, DB::table('users')->count());

        $admin = User::where('email', 'admin@harapan.test')->firstOrFail();
        $gizi = User::where('email', 'gizi@harapan.test')->firstOrFail();

        // Seluruh halaman operasional untuk Admin harus lolos HTTP 200 di DB kosong klien baru
        foreach ([
            '/beranda', '/siklus', '/kebutuhan', '/alergi', '/alergi?tab=aturan',
            '/stok', '/sisa', '/master-penerima', '/sumber', '/laporan',
            '/pengguna', '/pengaturan', '/audit',
            '/haccp?tab=checklist', '/haccp?tab=penerimaan', '/haccp?tab=golden',
            '/haccp?tab=suhu', '/haccp?tab=ruang', '/haccp?tab=kalibrasi', '/haccp?tab=rencana',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertStatus(200);
        }

        // Seluruh halaman gizi untuk Ahli Gizi juga lolos HTTP 200 di DB kosong klien baru
        foreach (['/komposisi', '/capaian', '/master-bahan', '/master-kategori', '/master-alergen'] as $url) {
            $this->actingAs($gizi)->get($url)->assertStatus(200);
        }
    }

    public function test_setup_klien_refuses_to_run_in_demo_mode_and_deploy_seed_is_mode_safe(): void
    {
        // Setup klien ditolak bila APP_DEMO=true (tanpa --force)
        config(['demo.enabled' => true]);
        $this->assertSame(1, Artisan::call('mbg:setup-klien', ['--skip-tkpi' => true]));

        // Pada produksi klien (APP_DEMO=false), mbg:deploy-seed hanya menjalankan ProductionSeeder (tanpa data dummy)
        config(['demo.enabled' => false]);
        $this->assertSame(0, Artisan::call('mbg:deploy-seed'));
        $this->assertSame(12, DB::table('haccp_checklist_template')->count());
        $this->assertSame(0, DB::table('penerimaan_bahan_log')->count());
        $this->assertSame(0, DB::table('suhu_makanan_log')->count());

        // Pada server demo (APP_DEMO=true), mbg:deploy-seed mengisi data contoh SuhuHaccpSeeder secara idempoten
        config(['demo.enabled' => true]);
        $this->assertSame(0, Artisan::call('mbg:deploy-seed'));
        $this->assertGreaterThan(0, DB::table('penerimaan_bahan_log')->count());
        $this->assertGreaterThan(0, DB::table('suhu_ruang_log')->where('jenis_ruang', 'gudang_kering')->count());
    }

    public function test_production_root_redirect_and_custom_white_label_behavior(): void
    {
        // Produksi non-white-label (Pro): "/" redirect ke /login, login tidak menampilkan link penawaran
        config(['demo.enabled' => false, 'demo.show_landing' => false, 'plan.active' => 'pro', 'plan.white_label' => null]);
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertDontSee('lihat halaman beranda & penawaran');

        // White-label (Custom): "/", "/home", dan "/demo" semuanya redirect ke /login; nama merek kustom tampil
        config([
            'demo.enabled' => false,
            'demo.show_landing' => false,
            'plan.active' => 'custom',
            'plan.white_label' => null,
            'plan.brand_name' => 'Dapur MBG Nusantara',
        ]);
        $this->assertTrue(Plan::isWhiteLabel());
        $this->get('/')->assertRedirect('/login');
        $this->get('/home')->assertRedirect('/login');
        $this->get('/demo')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Dapur MBG Nusantara');
    }

    public function test_app_plan_starter_vs_pro_vs_demo_feature_gating(): void
    {
        config(['demo.enabled' => false, 'plan.active' => 'starter']);
        Artisan::call('mbg:setup-klien', [
            '--sppg' => 'SPPG Starter Uji',
            '--admin-email' => 'admin@starter.test',
            '--admin-password' => 'SandiKuat123!',
            '--skip-tkpi' => true,
        ]);

        // Isi hingga 5 akun aktif (batas paket Starter)
        for ($i = 2; $i <= 5; $i++) {
            DB::table('users')->insert([
                'name' => 'Staf '.$i,
                'email' => "staf{$i}@starter.test",
                'password' => Hash::make('SandiKuat123!'),
                'peran' => 'dapur',
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $admin = User::where('email', 'admin@starter.test')->firstOrFail();

        // Starter: tambah akun ke-6 ditolak dengan pesan upgrade
        $this->actingAs($admin)->from('/pengguna')->post('/pengguna', [
            'name' => 'Staf Keenam',
            'email' => 'staf6@starter.test',
            'password' => 'SandiKuat123!',
            'peran' => 'dapur',
        ])->assertRedirect('/pengguna')->assertSessionHas('galat');
        $this->assertSame(5, DB::table('users')->where('aktif', true)->count());

        // Starter: saklar regulasi & laporan paket BGN Pro/Custom diblokir (403)
        $this->actingAs($admin)->post('/pengaturan/regulasi', [
            'mode_regulasi' => 'lama',
            'pagu_kecil' => 8000,
            'pagu_besar' => 10000,
            'pagu_operasional' => 3000,
            'pagu_insentif' => 2000,
            'batas_lemak_max' => 30,
            'batas_natrium_umum' => 1500,
        ])->assertForbidden();

        foreach ([
            '/export/harian-sppg.pdf',
            '/export/bast.pdf',
            '/export/spj-keuangan.pdf',
            '/export/pelaksanaan-sppg.pdf',
            '/export/rencana-haccp.pdf',
        ] as $proUrl) {
            $this->actingAs($admin)->get($proUrl)->assertForbidden();
        }

        // Starter: ekspor inti tetap bisa dipakai (200)
        $this->actingAs($admin)->get('/export/penerimaan-bahan.pdf?foto=0')->assertOk();
        $this->actingAs($admin)->get('/export/stok.pdf')->assertOk();

        // Upgrade ke Pro (cukup ubah config/env): akun ke-6 diizinkan & laporan BGN resmi terbuka
        config(['plan.active' => 'pro']);
        $this->actingAs($admin)->from('/pengguna')->post('/pengguna', [
            'name' => 'Staf Keenam Pro',
            'email' => 'staf6@starter.test',
            'password' => 'SandiKuat123!',
            'peran' => 'dapur',
        ])->assertRedirect('/pengguna')->assertSessionHas('ok');
        $this->assertSame(6, DB::table('users')->where('aktif', true)->count());

        $this->actingAs($admin)->get('/export/harian-sppg.pdf')->assertOk();
        $this->actingAs($admin)->get('/export/rencana-haccp.pdf')->assertOk();

        // Saat APP_DEMO=true, walau APP_PLAN=starter, semua fitur otomatis terbuka untuk demo
        config(['plan.active' => 'starter', 'demo.enabled' => true]);
        $this->assertTrue(Plan::allows('laporan_bgn_resmi'));
        $this->assertTrue(Plan::allows('regulasi_toggle'));
        $this->assertTrue(Plan::allows('backup_harian'));
        $this->assertNull(Plan::maxUsers());
    }

    public function test_lokasi_crud_auto_stock_via_po_surat_po_pdf_self_password_and_db_backup(): void
    {
        config(['demo.enabled' => false, 'plan.active' => 'pro']);
        Artisan::call('mbg:setup-klien', [
            '--sppg' => 'SPPG Mandiri Uji',
            '--admin-email' => 'admin@mandiri.test',
            '--admin-password' => 'SandiAdmin123!',
            '--gizi-email' => 'gizi@mandiri.test',
            '--gizi-password' => 'SandiGizi123!',
            '--skip-tkpi' => true,
        ]);

        $admin = User::where('email', 'admin@mandiri.test')->firstOrFail();
        $gizi = User::where('email', 'gizi@mandiri.test')->firstOrFail();

        // 1. Lokasi hanya boleh Sekolah atau Posyandu
        $this->actingAs($admin)->from('/master-penerima')->post('/lokasi', [
            'nama' => 'Kantor Kecamatan',
            'jenis' => 'kantor',
        ])->assertSessionHasErrors('jenis');

        $this->actingAs($admin)->post('/lokasi', [
            'nama' => 'SDN 01 Mandiri',
            'jenis' => 'sekolah',
            'alamat' => 'Jl. Merdeka No. 1',
            'pagu_harian' => 4500000,
        ])->assertRedirect();

        $lok = DB::table('lokasi')->where('nama', 'SDN 01 Mandiri')->first();
        $this->assertNotNull($lok);
        $this->assertSame('sekolah', $lok->jenis);

        $this->actingAs($admin)->post('/lokasi/'.$lok->id, [
            'nama' => 'Posyandu Mawar',
            'jenis' => 'posyandu',
            'alamat' => 'Jl. Mawar No. 5',
            'pagu_harian' => 2000000,
        ])->assertRedirect();
        $this->assertSame('posyandu', DB::table('lokasi')->where('id', $lok->id)->value('jenis'));

        // Hapus lokasi kosong berhasil
        $this->actingAs($admin)->post('/lokasi/'.$lok->id.'/hapus')->assertRedirect()->assertSessionHas('ok');
        $this->assertNull(DB::table('lokasi')->find($lok->id));

        // 2. Gudang kosong -> PO Manual bebas -> Setujui -> Terima PO otomatis membuat stok_item & mutasi masuk!
        $this->assertSame(0, DB::table('stok_item')->count());
        $this->actingAs($admin)->post('/po/manual', [
            'catatan' => 'Pemasok Beras Jaya',
            'items' => [
                ['nama' => 'Beras Medium Klien', 'qty' => 50, 'satuan' => 'kg', 'harga' => 13500],
            ],
        ])->assertRedirect()->assertSessionHas('ok');

        $po = DB::table('po')->orderByDesc('id')->first();
        $this->assertNotNull($po);

        // Cetak PDF Surat PO resmi
        $pdfPo = $this->actingAs($admin)->get('/export/po/'.$po->id.'.pdf');
        $pdfPo->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfPo->getContent());

        // Setujui & terima PO -> stok_item otomatis terbuat dengan stok 50 kg!
        $this->actingAs($admin)->post('/po/'.$po->id.'/setujui')->assertRedirect()->assertSessionHas('ok');
        $this->actingAs($admin)->post('/po/'.$po->id.'/terima')->assertRedirect()->assertSessionHas('ok');

        $stokBaru = DB::table('stok_item')->where('nama', 'Beras Medium Klien')->first();
        $this->assertNotNull($stokBaru);
        $this->assertSame(50.0, (float) $stokBaru->stok);
        $this->assertSame(13500, (int) $stokBaru->harga);
        $this->assertSame($stokBaru->id, (int) DB::table('po_item')->where('po_id', $po->id)->value('stok_item_id'));

        // Tambah item stok operasional + ubah batas minimum
        $this->actingAs($admin)->post('/stok/item', [
            'nama' => 'Gas LPG 12 kg',
            'jenis' => 'operasional',
            'satuan' => 'tabung',
            'stok' => 4,
            'minimum' => 6,
            'harga' => 185000,
        ])->assertRedirect()->assertSessionHas('ok');

        $gas = DB::table('stok_item')->where('nama', 'Gas LPG 12 kg')->first();
        $this->assertNotNull($gas);
        $this->assertSame(4.0, (float) $gas->stok);

        $this->actingAs($admin)->post('/stok/item/'.$gas->id, [
            'nama' => 'Gas LPG 12 kg',
            'jenis' => 'operasional',
            'satuan' => 'tabung',
            'minimum' => 8,
            'harga' => 190000,
        ])->assertRedirect()->assertSessionHas('ok');
        $this->assertSame(8.0, (float) DB::table('stok_item')->where('id', $gas->id)->value('minimum'));

        // 3. Profil & Ubah Kata Sandi Sendiri untuk non-admin (Ahli Gizi)
        $this->actingAs($gizi)->get('/profil')->assertOk()->assertSee('gizi@mandiri.test');

        $this->actingAs($gizi)->from('/profil')->post('/profil/password', [
            'password_lama' => 'SalahPassword',
            'password_baru' => 'SandiBaruKuat99!',
            'password_baru_confirmation' => 'SandiBaruKuat99!',
        ])->assertSessionHasErrors('password_lama');

        $this->actingAs($gizi)->from('/profil')->post('/profil/password', [
            'password_lama' => 'SandiGizi123!',
            'password_baru' => 'SandiBaruKuat99!',
            'password_baru_confirmation' => 'SandiBaruKuat99!',
        ])->assertRedirect('/profil')->assertSessionHas('ok');
        $this->assertTrue(Hash::check('SandiBaruKuat99!', (string) $gizi->fresh()->password));

        // 4. Backup Database Harian (Paket Pro OK, Starter 403, Non-Admin 403, Path Traversal 404)
        $beforeBackups = array_column(\App\Console\Commands\BackupDatabase::listBackups(), 'name');
        try {
            $this->actingAs($admin)->post('/pengaturan/backup')->assertRedirect()->assertSessionHas('ok');
            $afterBackups = array_column(\App\Console\Commands\BackupDatabase::listBackups(), 'name');
            $created = array_values(array_diff($afterBackups, $beforeBackups));
            $this->assertNotEmpty($created, 'Berkas backup .sql.gz baru harus terbentuk');

            $bkFile = $created[0];
            $dl = $this->actingAs($admin)->get('/pengaturan/backup/'.$bkFile);
            $dl->assertOk();
            $rawSql = gzdecode(file_get_contents(\App\Console\Commands\BackupDatabase::backupDir().DIRECTORY_SEPARATOR.$bkFile));
            $this->assertIsString($rawSql);
            $this->assertStringContainsString('BANUR (Banua Nutrition) SPPG Database Backup', $rawSql);

            // Non-admin & Starter diblokir
            $this->actingAs($gizi)->post('/pengaturan/backup')->assertForbidden();
            $this->actingAs($admin)->get('/pengaturan/backup/..%2F.env')->assertStatus(404);

            config(['plan.active' => 'starter']);
            $this->actingAs($admin)->post('/pengaturan/backup')->assertForbidden();
            $this->actingAs($admin)->get('/pengaturan/backup/'.$bkFile)->assertForbidden();
        } finally {
            foreach (\App\Console\Commands\BackupDatabase::listBackups() as $b) {
                if (! in_array($b['name'], $beforeBackups, true)) {
                    @unlink(\App\Console\Commands\BackupDatabase::backupDir().DIRECTORY_SEPARATOR.$b['name']);
                }
            }
        }
    }
}
