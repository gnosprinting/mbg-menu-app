<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Demo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DemoAndHomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_can_view_home_and_demo_pages(): void
    {
        config(['demo.enabled' => true, 'demo.reset_hours' => 240]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Menu MBG')
            ->assertSee('Penawaran Implementasi')
            ->assertSee('Setup SPPG Starter')
            ->assertSee('Rp 2.550.000')
            ->assertSee('Langganan SPPG Pro')
            ->assertSee('Rp 5.500.000')
            ->assertSee('Yayasan / Custom Domain')
            ->assertSee('Rp 13.900.000')
            ->assertSee('/img/teknobara-logo.svg')
            ->assertDontSee('CV. Teknobara')
            ->assertSee('10 hari (1 siklus)')
            ->assertSee('/demo');

        $this->get('/home')
            ->assertStatus(200)
            ->assertSee('Coba Demo Interaktif');

        $this->get('/demo')
            ->assertStatus(200)
            ->assertSee('Admin SPPG')
            ->assertSee('Ahli Gizi')
            ->assertSee('Petugas Dapur')
            ->assertSee('Pengawas HACCP')
            ->assertSee('Akuntan')
            ->assertSee('10 hari (1 siklus)');
    }

    public function test_authenticated_user_sees_dashboard_and_demo_bar_when_enabled(): void
    {
        config(['demo.enabled' => true]);
        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/')
            ->assertStatus(200)
            ->assertSee('MODE DEMO')
            ->assertSee('Beranda');

        $this->actingAs($admin)
            ->get('/beranda')
            ->assertStatus(200)
            ->assertSee('MODE DEMO');
    }

    public function test_demo_one_click_login_respects_enabled_flag(): void
    {
        config(['demo.enabled' => false]);
        $this->post('/demo/masuk', ['peran' => 'gizi'])
            ->assertRedirect('/login');
        $this->assertGuest();

        config(['demo.enabled' => true]);
        $this->post('/demo/masuk', ['peran' => 'gizi'])
            ->assertRedirect('/beranda');
        $this->assertAuthenticated();
        $this->assertSame('rina@wareg.id', auth()->user()->email);
    }

    public function test_demo_guard_protects_demo_accounts_and_blocks_logo_upload(): void
    {
        config(['demo.enabled' => true, 'demo.max_writes_per_hour' => 60]);
        RateLimiter::clear('mbg-demo-write:127.0.0.1');

        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();
        $gizi = User::where('email', 'rina@wareg.id')->firstOrFail();

        // Akun demo bawaan tidak boleh dinonaktifkan.
        $this->actingAs($admin)
            ->from('/pengguna')
            ->post('/pengguna/'.$gizi->id.'/toggle')
            ->assertRedirect('/pengguna')
            ->assertSessionHas('galat');

        $this->assertTrue((bool) $gizi->fresh()->aktif);

        // Unggah logo diblokir di mode demo.
        $this->actingAs($admin)
            ->from('/pengaturan')
            ->post('/pengaturan/logo', [
                'logo' => UploadedFile::fake()->create('logo.png', 10, 'image/png'),
            ])
            ->assertRedirect('/pengaturan')
            ->assertSessionHas('galat');
    }

    public function test_demo_quota_limit_blocks_excess_rows(): void
    {
        config(['demo.enabled' => true, 'demo.max_writes_per_hour' => 60]);
        RateLimiter::clear('mbg-demo-write:127.0.0.1');

        $admin = User::where('email', 'admin@wareg.id')->firstOrFail();

        // Penuhi kuota tabel alergen (batas 25) lalu coba tambah 1 lagi.
        $existing = DB::table('alergen')->count();
        for ($i = $existing; $i < 25; $i++) {
            DB::table('alergen')->insert([
                'nama' => 'Alergen Uji '.$i,
            ]);
        }

        $this->actingAs($admin)
            ->from('/master-alergen')
            ->post('/alergen', [
                'nama' => 'Alergen Melebihi Batas',
            ])
            ->assertRedirect('/master-alergen')
            ->assertSessionHas('galat');

        $this->assertSame(25, DB::table('alergen')->count());
    }

    public function test_demo_reset_schedule_detection_and_command_guard(): void
    {
        $stampPath = storage_path('app/demo_last_reset.txt');
        $backup = is_file($stampPath) ? file_get_contents($stampPath) : null;

        try {
            config(['demo.enabled' => true, 'demo.reset_hours' => 240]);

            Demo::markResetNow(now());
            $this->assertFalse(Demo::isResetDue());
            $this->assertSame('10 hari (1 siklus)', Demo::resetIntervalLabel());

            // Belum jatuh tempo: mbg:demo-reset tidak mereset database.
            $exitEarly = Artisan::call('mbg:demo-reset');
            $this->assertSame(0, $exitEarly);
            $this->assertStringContainsString('Belum jatuh tempo', Artisan::output());

            // Simulasikan reset terakhir 10 hari + 1 jam yang lalu (lewat 240 jam / hari ke-10).
            file_put_contents($stampPath, now()->subHours(241)->toIso8601String());
            $this->assertTrue(Demo::isResetDue());

            // Saat APP_DEMO=false, command mbg:demo-reset tidak mereset database.
            config(['demo.enabled' => false]);
            $this->assertFalse(Demo::isResetDue());
            $exit = Artisan::call('mbg:demo-reset');
            $this->assertSame(0, $exit);
            $this->assertStringContainsString('Mode demo tidak aktif', Artisan::output());
        } finally {
            if ($backup !== null) {
                file_put_contents($stampPath, $backup);
            } else {
                @unlink($stampPath);
            }
        }
    }
}
