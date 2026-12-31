<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Belanja;
use App\Services\SuhuHaccp;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaunchHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_daily_temp_pdf_reports_real_beneficiary_count_not_one(): void
    {
        $expected = (int) (Belanja::totalPenerima()['total'] ?? 0);
        $this->assertGreaterThan(100, $expected);

        $laporan = SuhuHaccp::dataLaporanHarian(now()->toDateString(), false);
        $this->assertSame($expected, $laporan['totalPm']);
    }

    public function test_belanja_per_kategori_matches_actual_registered_porsi(): void
    {
        $expected = (int) (Belanja::totalPenerima()['total'] ?? 0);
        $belanja = Belanja::perKategoriHariIni(1);
        $sumBelanjaPorsi = (int) collect($belanja['rows'])->sum('porsi');

        $this->assertSame($expected, $sumBelanjaPorsi);
    }

    public function test_xlsx_neutralizes_excel_formula_injection_and_leaves_no_temp_files(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        DB::table('haccp_log')->insert([
            'tanggal' => now()->toDateString(),
            'titik_kontrol' => '=CMD|\' /C calc\'!A0',
            'batas' => '+SUM(A1:A5)',
            'nilai' => '@HYPERLINK("http://evil.test")',
            'status' => 'aman',
            'tindakan' => '-1+1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $beforeCount = count(glob(storage_path('app/exp_*.xlsx')) ?: []);
        $res = $this->actingAs($admin)->get('/export/haccp.xlsx?rentang=hari');
        $res->assertOk();
        $afterCount = count(glob(storage_path('app/exp_*.xlsx')) ?: []);
        $this->assertSame($beforeCount, $afterCount, 'XLSX export must not leave temp files on disk');

        $tmp = tempnam(sys_get_temp_dir(), 'mbg_test_xlsx_');
        file_put_contents($tmp, $res->getContent());
        try {
            $spreadsheet = IOFactory::load($tmp);
            $sheet = $spreadsheet->getActiveSheet();
            $foundSanitized = false;
            foreach ($sheet->toArray(null, false, false, false) as $row) {
                if (isset($row[1]) && str_contains((string) $row[1], '=CMD|')) {
                    $this->assertStringStartsWith("'", (string) $row[1]);
                    $this->assertStringStartsWith("'", (string) $row[2]);
                    $this->assertStringStartsWith("'", (string) $row[3]);
                    $this->assertStringStartsWith("'", (string) $row[5]);
                    $foundSanitized = true;
                }
            }
            $this->assertTrue($foundSanitized, 'Expected injected HACCP row in XLSX');
        } finally {
            @unlink($tmp);
        }
    }

    public function test_security_headers_are_present(): void
    {
        $res = $this->get('/home');
        $res->assertOk();
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $res->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
    }

    public function test_deactivated_user_is_immediately_logged_out_on_next_request(): void
    {
        $dapur = User::where('email', 'sari@wareg.id')->firstOrFail();
        $this->actingAs($dapur)->get('/beranda')->assertOk();

        DB::table('users')->where('id', $dapur->id)->update(['aktif' => false]);
        $dapur->refresh();

        $this->actingAs($dapur)->get('/beranda')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_export_and_haccp_rbac_blocks_unauthorized_roles(): void
    {
        $dapur = User::where('email', 'sari@wareg.id')->firstOrFail();
        $akuntan = User::where('email', 'akuntan@wareg.id')->firstOrFail();
        $pengawas = User::where('email', 'haccp@wareg.id')->firstOrFail();

        // Dapur tidak boleh mengunduh SPJ Keuangan, Lampiran XVI (berisi email staf), atau menghapus riwayat unduhan.
        $this->actingAs($dapur)->get('/export/spj-keuangan.pdf')->assertForbidden();
        $this->actingAs($dapur)->get('/export/spj-keuangan.xlsx')->assertForbidden();
        $this->actingAs($dapur)->get('/export/pelaksanaan-sppg.pdf')->assertForbidden();
        $this->actingAs($dapur)->post('/laporan/riwayat/bersihkan')->assertForbidden();

        // Dapur tidak boleh menutup deviasi HACCP sendiri (harus Pengawas / Gizi / Admin).
        $logId = DB::table('haccp_log')->value('id');
        $this->actingAs($dapur)->post('/haccp/'.$logId.'/tutup', ['tindakan' => 'Ditutup sendiri'])->assertForbidden();
        $this->actingAs($pengawas)->post('/haccp/'.$logId.'/tutup', ['tindakan' => 'Diverifikasi pengawas'])->assertRedirect();

        // Akuntan boleh SPJ Keuangan & Lampiran XVI, tetapi tidak boleh data alergi PM & PDF suhu/HACCP.
        $this->actingAs($akuntan)->get('/export/spj-keuangan.pdf')->assertOk();
        $this->actingAs($akuntan)->get('/export/pelaksanaan-sppg.pdf')->assertOk();
        $this->actingAs($akuntan)->get('/export/alergi.pdf')->assertForbidden();
        $this->actingAs($akuntan)->get('/export/suhu-harian.pdf')->assertForbidden();
    }

    public function test_invalid_date_query_params_do_not_crash_with_500(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        $this->actingAs($admin)->get('/haccp?tab=suhu&tanggal=bukan-tanggal')->assertOk();
        $this->actingAs($admin)->get('/haccp?tab=ruang&dari=xxx&sampai=yyy')->assertOk();
        $this->actingAs($admin)->get('/export/suhu-harian.pdf?tanggal=../../evil&foto=0')->assertOk();
        $this->actingAs($admin)->get('/export/suhu-ruang.pdf?dari=abc&sampai=xyz&foto=0')->assertOk();
    }

    public function test_adversarial_extreme_inputs_rejected_with_indonesian_validation(): void
    {
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();
        $menuId = DB::table('menu_hari')->value('id');
        $bahanId = DB::table('bahan')->value('id');
        $stokId = DB::table('stok_item')->value('id');

        // Gramasi ekstrem 999999 ditolak dengan pesan Bahasa Indonesia (bukan raw key).
        $resGram = $this->actingAs($gizi)->from('/siklus')->post('/menu-bahan', [
            'menu_hari_id' => $menuId,
            'bahan_id' => $bahanId,
            'peran' => 'pokok',
            'gram' => 999999,
        ]);
        $resGram->assertSessionHasErrors('gram');
        $msgGram = session('errors')->first('gram');
        $this->assertStringNotContainsString('validation.', $msgGram);

        // Mutasi stok negatif ditolak.
        $this->actingAs($gizi)->from('/stok')->post('/stok/mutasi', [
            'stok_item_id' => $stokId,
            'jenis' => 'masuk',
            'qty' => -50,
        ])->assertSessionHasErrors('qty');

        // Suhu ekstrem 999999 ditolak dengan pesan Bahasa Indonesia.
        $resSuhu = $this->actingAs($gizi)->from('/haccp?tab=suhu')->post('/haccp/suhu-makanan', [
            'tanggal' => now()->toDateString(),
            'tahap' => 'masak',
            'kategori_menu' => 'Protein Hewani',
            'nama_menu' => 'Ayam Uji',
            'u1_t1' => 999999,
        ]);
        $resSuhu->assertSessionHasErrors('u1_t1');
        $this->assertStringNotContainsString('validation.', session('errors')->first('u1_t1'));
    }

    public function test_admin_is_blocked_from_menu_creation_and_nutrition_calculation(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();
        $menuId = DB::table('menu_hari')->value('id');
        $bahanId = DB::table('bahan')->value('id');

        // Admin tidak boleh membuka halaman perhitungan gizi & master gizi.
        foreach (['/komposisi', '/capaian', '/master-bahan', '/master-kategori', '/master-alergen'] as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }

        // Admin tidak boleh membuat/mengubah menu, komposisi bahan, pola siklus, atau master bahan/kategori.
        $this->actingAs($admin)->post('/menu', ['hari' => 1, 'nama' => 'Menu Admin'])->assertForbidden();
        $this->actingAs($admin)->post('/menu-bahan', ['menu_hari_id' => $menuId, 'bahan_id' => $bahanId, 'peran' => 'pokok', 'gram' => 100])->assertForbidden();
        $this->actingAs($admin)->post('/pengaturan/siklus', ['pola_siklus' => '5/10', 'panjang_siklus' => 10])->assertForbidden();
        $this->actingAs($admin)->post('/bahan', ['nama' => 'Bahan Admin', 'kelompok' => 'Sayur', 'energi' => 20, 'protein' => 1, 'lemak' => 0, 'kh' => 4, 'bdd' => 100, 'harga' => 5000])->assertForbidden();

        // Sidebar & halaman /siklus Admin tidak menampilkan tombol Buat Menu maupun link Komposisi/Capaian.
        $this->actingAs($admin)->get('/siklus')
            ->assertOk()
            ->assertDontSee('Buat Menu')
            ->assertDontSee('Tambah / ubah menu')
            ->assertDontSee('/komposisi')
            ->assertDontSee('/capaian');

        // Ahli Gizi tetap memiliki akses penuh untuk buat menu & perhitungan gizi serta cetak Capaian PDF portrait.
        $this->actingAs($gizi)->get('/komposisi')->assertOk();
        $this->actingAs($gizi)->get('/capaian')->assertOk();
        $pdfRes = $this->actingAs($gizi)->get('/export/capaian.pdf');
        $pdfRes->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }

    public function test_admin_cannot_self_lockout_and_demo_hides_credentials_when_disabled(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        // Admin tidak bisa menurunkan peran atau menonaktifkan dirinya sendiri lewat updateUser.
        $this->actingAs($admin)->from('/pengguna/'.$admin->id)->post('/pengguna/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'peran' => 'dapur',
            'aktif' => '1',
        ])->assertSessionHas('galat');
        $this->assertSame('admin', $admin->fresh()->peran);

        $this->actingAs($admin)->from('/pengguna/'.$admin->id)->post('/pengguna/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'peran' => 'admin',
            'aktif' => '0',
        ])->assertSessionHas('galat');
        $this->assertTrue((bool) $admin->fresh()->aktif);

        // Saat APP_DEMO=false, /demo tidak menampilkan email akun maupun kata sandi default.
        config(['demo.enabled' => false]);
        $this->get('/demo')
            ->assertOk()
            ->assertDontSee('admin@wareg.id')
            ->assertDontSee('Kata sandi manual semua akun demo');
    }

    public function test_demo_guard_blocks_vandalism_and_disk_photo_storage(): void
    {
        Storage::fake('public');
        config(['demo.enabled' => true, 'demo.max_writes_per_hour' => 60]);
        RateLimiter::clear('mbg-demo-write:127.0.0.1');

        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();
        $menuId = DB::table('menu_hari')->value('id');

        // Vandalisme KOP, regulasi, hapus menu seed, dan tarik harga eksternal diblokir di mode demo.
        $this->actingAs($admin)->from('/pengaturan')->post('/pengaturan', ['sppg_nama' => 'Hacked'])->assertSessionHas('galat');
        $this->actingAs($admin)->from('/pengaturan')->post('/pengaturan/regulasi', ['mode_regulasi' => 'lama'])->assertSessionHas('galat');
        $this->actingAs($gizi)->from('/siklus')->post('/menu/'.$menuId.'/hapus')->assertSessionHas('galat');
        $this->actingAs($admin)->from('/sumber')->post('/harga-acuan/tarik')->assertSessionHas('galat');

        // Upload foto di mode demo tetap mengizinkan pencatatan suhu, tetapi tidak menulis file foto ke disk.
        $this->actingAs($admin)->post('/haccp/suhu-makanan', [
            'tanggal' => now()->toDateString(),
            'tahap' => 'masak',
            'kategori_menu' => 'Protein Hewani',
            'nama_menu' => 'Demo Foto Tidak Penuhi Disk',
            'u1_t1' => 82.0,
            'u1_foto' => UploadedFile::fake()->image('termo.jpg', 100, 100),
        ])->assertRedirect();

        $saved = DB::table('suhu_makanan_log')->where('nama_menu', 'Demo Foto Tidak Penuhi Disk')->first();
        $this->assertNotNull($saved);
        $this->assertNull($saved->u1_foto);
    }
}
