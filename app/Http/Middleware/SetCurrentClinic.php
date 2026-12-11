<?php

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan klinik dari URL: temubunda.id/{slug-klinik}/...
 * Berjalan paling awal (sebelum route-model binding & pengambilan user dari sesi),
 * jadi semua query setelahnya otomatis terbatas pada klinik ini.
 */
class SetCurrentClinic
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('clinic');

        // Route platform (/, /platform/...) tidak punya klinik
        if ($slug === null) {
            Tenant::set(null);
            return $next($request);
        }

        $clinic = Clinic::with('plan')->where('slug', $slug)->first();
        if (! $clinic) {
            \Illuminate\Support\Facades\Log::warning('Klinik tidak ditemukan', ['slug' => $slug, 'url' => $request->fullUrl()]);
            abort(404, 'Klinik tidak ditemukan.');
        }

        Tenant::set($clinic);

        // Parameter {clinic} sudah dipakai di sini; jangan ikut dikirim ke method controller
        $request->route()->forgetParameter('clinic');

        if (! $clinic->isOperational()) {
            \Illuminate\Support\Facades\Log::notice('Klinik ditolak (tidak aktif)', ['clinic' => $clinic->slug, 'status' => $clinic->effective_status]);
            return response()->view('tenant.inactive', ['clinic' => $clinic], 403);
        }

        return $next($request);
    }
}
