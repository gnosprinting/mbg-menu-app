<?php

namespace App\Http\Middleware;

use App\Services\Demo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * DemoGuard — penjaga mode demo (aktif hanya bila APP_DEMO=true).
 *
 * 1. Menjalankan fallback auto-reset bila sudah melewati interval reset (default 10 hari / 1 siklus).
 * 2. Melindungi 5 akun demo bawaan agar tidak dinonaktifkan/diubah sandinya oleh pengunjung.
 * 3. Membatasi kuota input & laju tulis (rate limit) agar demo tetap bersih dan responsif.
 */
class DemoGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Demo::enabled()) {
            return $next($request);
        }

        // Lazy auto-reset per 1 siklus (fallback bila cron scheduler hosting tidak berjalan).
        if (! app()->runningUnitTests() && ! $request->is('up') && Demo::isResetDue()) {
            Demo::resetNow();
        }

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $path = trim($request->path(), '/');

        // Izinkan login, logout, dan demo auto-login tanpa batasan kuota tulis.
        if (in_array($path, ['login', 'logout', 'demo/masuk'], true)) {
            return $next($request);
        }

        // Lindungi 5 akun demo bawaan dari ubah sandi / ubah peran / nonaktif.
        if (in_array($routeName, ['pengguna.update', 'pengguna.toggle'], true)) {
            $targetId = (int) $request->route('id');
            $targetEmail = $targetId ? DB::table('users')->where('id', $targetId)->value('email') : null;
            if ($targetEmail && in_array($targetEmail, Demo::protectedEmails(), true)) {
                return back()->with('galat', 'Pada mode demo, akun demo bawaan ('.$targetEmail.') tidak dapat dinonaktifkan atau diubah agar tetap bisa dipakai pengunjung lain.');
            }
        }

        // Cek kuota baris tabel / blokir unggah logo.
        if ($msg = Demo::checkQuota($routeName)) {
            return back()->with('galat', $msg);
        }

        // Batas laju aksi tulis per IP per jam.
        $maxWrites = (int) config('demo.max_writes_per_hour', 60);
        $rateKey = 'mbg-demo-write:'.$request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, $maxWrites)) {
            $detik = RateLimiter::availableIn($rateKey);
            $menit = max(1, (int) ceil($detik / 60));

            return back()->with('galat', 'Batas sementara aksi input pada mode demo tercapai (maks '.$maxWrites.' aksi/jam). Coba lagi dalam '.$menit.' menit.');
        }
        RateLimiter::hit($rateKey, 3600);

        return $next($request);
    }
}
