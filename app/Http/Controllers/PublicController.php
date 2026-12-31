<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Demo;
use App\Services\Plan;
use App\Services\Regulasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PublicController — halaman publik (Home/Landing Page & Pintu Masuk Demo Interaktif).
 */
class PublicController extends Controller
{
    /** Root URL: pengguna login langsung ke Beranda; server klien produksi langsung ke /login; server demo/landing menampilkan Home. */
    public function root(Request $r)
    {
        if (Auth::check()) {
            return app(PageController::class)->beranda($r);
        }

        if (! Demo::enabled() && ! config('demo.show_landing', false)) {
            return redirect('/login');
        }

        return $this->home();
    }

    /** Halaman Home publik: penjelasan aplikasi, fitur BGN 2026, penawaran paket, & link demo. */
    public function home()
    {
        if (Plan::isWhiteLabel() && ! Demo::enabled()) {
            return redirect('/login');
        }
        $demoAktif = Demo::enabled();
        $resetHours = Demo::resetHours();
        $resetLabel = Demo::resetIntervalLabel();
        $remaining = $demoAktif ? Demo::remainingHuman() : null;
        $nextReset = $demoAktif ? Demo::nextResetAt()->translatedFormat('j F Y, H:i') : null;
        $wa = config('demo.wa_number', '6282211334545');
        $contactName = config('demo.contact_name', 'Anjar');
        $contactEmail = config('demo.contact_email', 'teknobara.corp@gmail.com');
        $companyName = config('demo.company_name', 'Teknobara');
        $companyUrl = config('demo.company_url', 'https://teknobara.co.id/');
        $totalBahan = 1021;
        $totalKategori = 14;
        $modeBaru = true;
        try {
            if (Schema::hasTable('bahan')) {
                $totalBahan = max(1, (int) DB::table('bahan')->count());
            }
            if (Schema::hasTable('kategori')) {
                $totalKategori = max(1, (int) DB::table('kategori')->count());
            }
            if (Schema::hasTable('pengaturan')) {
                $modeBaru = Regulasi::isBaru();
            }
        } catch (\Throwable) {
        }

        return view('home', compact(
            'demoAktif', 'resetHours', 'resetLabel', 'remaining', 'nextReset',
            'wa', 'contactName', 'contactEmail', 'companyName', 'companyUrl',
            'totalBahan', 'totalKategori', 'modeBaru'
        ));
    }

    /** Halaman pemilih peran Demo Interaktif dengan informasi reset otomatis 1 siklus (10 hari). */
    public function demo()
    {
        if (Plan::isWhiteLabel() && ! Demo::enabled()) {
            return redirect('/login');
        }
        $demoAktif = Demo::enabled();
        $resetHours = Demo::resetHours();
        $resetLabel = Demo::resetIntervalLabel();
        $remaining = $demoAktif ? Demo::remainingHuman() : null;
        $nextReset = $demoAktif ? Demo::nextResetAt()->translatedFormat('j F Y, H:i') : null;
        $accounts = Demo::ACCOUNTS;
        $maxWrites = (int) config('demo.max_writes_per_hour', 60);

        return view('demo', compact('demoAktif', 'resetHours', 'resetLabel', 'remaining', 'nextReset', 'accounts', 'maxWrites'));
    }

    /** Masuk 1-klik ke salah satu akun demo (hanya aktif saat APP_DEMO=true). */
    public function masukDemo(Request $r)
    {
        if (! Demo::enabled()) {
            return redirect('/login')->withErrors(['email' => 'Akses demo 1-klik tidak aktif pada server ini. Silakan masuk menggunakan akun SPPG Anda.']);
        }

        $peran = (string) $r->input('peran', 'admin');
        $akun = Demo::ACCOUNTS[$peran] ?? Demo::ACCOUNTS['admin'];
        $user = User::where('email', $akun['email'])->first();

        if (! $user) {
            // Bila data demo hilang/terhapus, reset otomatis lalu cari ulang.
            Demo::resetNow();
            $user = User::where('email', $akun['email'])->first();
        }

        if (! $user || ! $user->aktif) {
            return redirect('/login')->withErrors(['email' => 'Akun demo sedang disiapkan. Silakan coba beberapa detik lagi.']);
        }

        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/beranda')->with('ok', 'Masuk ke Mode Demo sebagai '.$akun['nama'].' ('.$akun['email'].'). Seluruh inputan akan di-reset otomatis setiap '.Demo::resetIntervalLabel().'.');
    }
}
