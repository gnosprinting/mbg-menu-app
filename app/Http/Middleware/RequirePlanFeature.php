<?php

namespace App\Http\Middleware;

use App\Services\Plan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RequirePlanFeature — membatasi rute fitur lanjutan sesuai APP_PLAN (starter/pro/custom).
 * Otomatis mengizinkan seluruh fitur saat APP_DEMO=true.
 */
class RequirePlanFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (! Plan::allows($feature)) {
            $pesan = 'Fitur ini tersedia pada paket Langganan SPPG Pro atau Yayasan / Custom Domain (paket aktif saat ini: '.Plan::label().'). Hubungi Teknobara untuk upgrade tanpa kehilangan data.';

            abort(403, $pesan);
        }

        return $next($request);
    }
}
