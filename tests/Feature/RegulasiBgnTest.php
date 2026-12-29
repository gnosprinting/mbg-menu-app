<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Regulasi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegulasiBgnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_admin_can_toggle_regulation_mode(): void
    {
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        $payload = [
            'mode_regulasi' => 'lama',
            'pagu_kecil' => 8000,
            'pagu_besar' => 10000,
            'pagu_operasional' => 3000,
            'pagu_insentif' => 2000,
            'batas_lemak_max' => 30,
            'batas_natrium_umum' => 1500,
        ];

        $this->actingAs($gizi)->post('/pengaturan/regulasi', $payload)->assertForbidden();
        $this->actingAs($admin)->post('/pengaturan/regulasi', $payload)->assertRedirect()->assertSessionHas('ok');
        $this->assertFalse(Regulasi::isBaru());

        $payload['mode_regulasi'] = 'baru_2026';
        $payload['sppg_id'] = 'SPPG-2026-01';
        $payload['slhs_nomor'] = 'SLHS/2026/099';
        $payload['slhs_berlaku'] = now()->addMonths(6)->toDateString();
        $this->actingAs($admin)->post('/pengaturan/regulasi', $payload)->assertRedirect()->assertSessionHas('ok');
        $this->assertTrue(Regulasi::isBaru());
    }

    public function test_pagu_and_ui_adapt_between_bgn_2026_and_old_mode(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();
        $sd13 = DB::table('kategori')->where('kode', 'SD13')->firstOrFail();
        $smp = DB::table('kategori')->where('kode', 'SMP')->firstOrFail();

        // Mode baru BGN 2026 (default): SD 1–3 Rp 8.000, SMP Rp 10.000
        $this->assertSame(8000, Regulasi::paguBahanPerPorsi($sd13));
        $this->assertSame(10000, Regulasi::paguBahanPerPorsi($smp));

        $this->actingAs($admin)->get('/kebutuhan?kategori='.$sd13->id.'&porsi=100')
            ->assertOk()
            ->assertSee('Rp 8.000 per porsi (BGN 2026)')
            ->assertSee('Komponen Banper SPPG 2026');

        $this->actingAs($admin)->get('/komposisi?kategori='.$sd13->id)
            ->assertOk()
            ->assertSee('Kepatuhan GGL (Perban BGN 5/2026)');

        $this->actingAs($admin)->get('/haccp')
            ->assertOk()
            ->assertSee('Kepatuhan SLHS');

        $this->actingAs($admin)->get('/laporan')
            ->assertOk()
            ->assertSee('Format Laporan Resmi BGN Terbaru');

        // Switch to Mode Lama
        DB::table('pengaturan')->updateOrInsert(['kunci' => 'mode_regulasi'], ['nilai' => 'lama']);
        \App\Services\Memo::flush();
        $this->assertSame(10000, Regulasi::paguBahanPerPorsi($sd13));

        $this->actingAs($admin)->get('/kebutuhan?kategori='.$sd13->id.'&porsi=100')
            ->assertOk()
            ->assertSee('Rp 10.000 per porsi')
            ->assertDontSee('Komponen Banper SPPG 2026');

        $this->actingAs($admin)->get('/laporan')
            ->assertOk()
            ->assertDontSee('Format Laporan Resmi BGN Terbaru')
            ->assertSee('Standar Lama');
    }

    public function test_new_bgn_report_exports_return_200_and_record_history(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        foreach ([
            '/export/harian-sppg.pdf?hari=1',
            '/export/bast.pdf?hari=1',
            '/export/spj-keuangan.pdf?hari=1',
            '/export/spj-keuangan.xlsx?hari=1',
            '/export/pelaksanaan-sppg.pdf',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->assertGreaterThanOrEqual(5, DB::table('riwayat_unduhan')->count());
    }
}
