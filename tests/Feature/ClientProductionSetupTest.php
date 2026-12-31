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
        $this->assertNull(Plan::maxUsers());
    }
}
