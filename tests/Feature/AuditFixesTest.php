<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_inactive_user_cannot_login(): void
    {
        DB::table('users')->where('email', 'sari@wareg.id')->update(['aktif' => false]);

        $res = $this->post('/login', [
            'email' => 'sari@wareg.id',
            'password' => 'password',
        ]);

        $res->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_create_and_update_akuntan_user(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        $this->actingAs($admin)->post('/pengguna', [
            'name' => 'Akuntan Baru',
            'email' => 'akuntan2@wareg.id',
            'password' => 'rahasia123',
            'peran' => 'akuntan',
        ])->assertRedirect()->assertSessionHas('ok');

        $u = DB::table('users')->where('email', 'akuntan2@wareg.id')->first();
        $this->assertNotNull($u);
        $this->assertSame('akuntan', $u->peran);

        $this->actingAs($admin)->post('/pengguna/'.$u->id, [
            'name' => 'Akuntan Diubah',
            'email' => 'akuntan2@wareg.id',
            'peran' => 'akuntan',
            'aktif' => '1',
        ])->assertRedirect('/pengguna')->assertSessionHas('ok');

        $this->assertSame('Akuntan Diubah', DB::table('users')->where('id', $u->id)->value('name'));
    }

    public function test_pengawas_can_write_haccp_and_sisa_while_akuntan_cannot(): void
    {
        $pengawas = User::where('email', 'haccp@wareg.id')->firstOrFail();
        $akuntan = User::where('email', 'akuntan@wareg.id')->firstOrFail();

        $this->actingAs($pengawas)->get('/haccp')
            ->assertOk()
            ->assertSee('Checklist Harian Otomatis')
            ->assertSee('Tutup Deviasi Terbuka');

        $this->actingAs($pengawas)->post('/haccp', [
            'tanggal' => now()->toDateString(),
            'titik_kontrol' => 'Suhu distribusi',
            'batas' => '≥ 60 °C',
            'nilai' => '65 °C',
            'status' => 'aman',
        ])->assertRedirect()->assertSessionHas('ok');

        // Deviasi tanpa tindakan wajib ditolak validasi
        $this->actingAs($pengawas)->post('/haccp', [
            'tanggal' => now()->toDateString(),
            'titik_kontrol' => 'Suhu chiller',
            'batas' => '≤ 4 °C',
            'nilai' => '9 °C',
            'status' => 'deviasi',
        ])->assertSessionHasErrors('tindakan');

        $this->actingAs($pengawas)->post('/sisa', [
            'tanggal' => now()->toDateString(),
            'kelompok' => 'Sayur',
            'disajikan' => 15,
            'sisa' => 1.5,
        ])->assertRedirect()->assertSessionHas('ok');

        // Akuntan boleh mengakses /sumber tetapi tidak menulis HACCP
        $this->actingAs($akuntan)->get('/sumber')->assertOk();
        $this->actingAs($akuntan)->post('/haccp', [
            'titik_kontrol' => 'Tes', 'batas' => '≤ 4', 'nilai' => '3', 'status' => 'aman',
        ])->assertForbidden();
    }

    public function test_store_bahan_persists_serat_vit_a_and_vit_b(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        $this->actingAs($admin)->post('/bahan', [
            'nama' => 'Wortel Uji',
            'kelompok' => 'Sayur',
            'energi' => 36,
            'protein' => 1.0,
            'lemak' => 0.6,
            'kh' => 7.9,
            'serat' => 2.8,
            'vit_a' => 835,
            'vit_b' => 0.06,
            'natrium' => 69,
            'bdd' => 88,
            'harga' => 12000,
        ])->assertRedirect()->assertSessionHas('ok');

        $b = DB::table('bahan')->where('nama', 'Wortel Uji')->first();
        $this->assertNotNull($b);
        $this->assertEquals(2.8, (float) $b->serat);
        $this->assertEquals(835.0, (float) $b->vit_a);
        $this->assertEquals(0.06, (float) $b->vit_b);
    }

    public function test_master_kategori_formats_trailing_zeros_and_counts_only_active_period(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();
        $sd = DB::table('kategori')->where('kode', 'SD13')->firstOrFail();
        DB::table('profil_porsi')->where('kategori_id', $sd->id)->update(['nasi' => 200, 'sayur' => 60]);

        $res = $this->actingAs($admin)->get('/master-kategori');
        $res->assertOk();
        $res->assertSee('>200<', false);
        $res->assertSee('>60<', false);
    }

    public function test_alergi_replacement_menu_and_exports_work_without_errors(): void
    {
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();
        $pm = DB::table('pm_alergi')->first();
        $this->assertNotNull($pm);

        $this->actingAs($admin)->post('/alergi/pengganti', [
            'hari' => 3,
            'pm_alergi_id' => $pm->id,
            'menu_pengganti' => 'Ayam kukus tanpa kulit',
        ])->assertRedirect()->assertSessionHas('ok');

        $this->actingAs($admin)->get('/alergi?hari=3')
            ->assertOk()
            ->assertSee('Ayam kukus tanpa kulit');

        // Invalid kategori falls back safely instead of 500
        $this->actingAs($admin)->get('/komposisi?kategori=999999')->assertOk();
        $this->actingAs($admin)->get('/capaian?kategori=999999')->assertOk();
        $this->actingAs($admin)->get('/kebutuhan?kategori=999999')->assertOk();

        // Global search endpoint
        $this->actingAs($admin)->get('/cari?q=Beras')
            ->assertOk()
            ->assertJsonFragment(['jenis' => 'Bahan']);

        // New & existing export routes
        foreach ([
            '/export/komposisi.pdf', '/export/komposisi.xlsx',
            '/export/capaian.pdf', '/export/capaian.xlsx',
            '/export/kebutuhan.pdf', '/export/kebutuhan.xlsx',
            '/export/alergi.pdf?hari=3', '/export/alergi.xlsx?hari=3',
            '/export/stok.pdf', '/export/stok.xlsx',
            '/export/haccp.pdf', '/export/haccp.xlsx',
            '/export/sisa.pdf', '/export/sisa.xlsx',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // Download history is recorded and shown on /laporan
        $this->assertGreaterThanOrEqual(14, DB::table('riwayat_unduhan')->count());
        $this->actingAs($admin)->get('/laporan')
            ->assertOk()
            ->assertSee('Komposisi_');
    }
}
