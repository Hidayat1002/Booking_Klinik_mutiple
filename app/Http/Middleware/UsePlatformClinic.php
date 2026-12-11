<?php

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/**
 * Halaman platform yang bekerja di dalam SATU klinik (/platform/klinik/{kid}/akun).
 * Harus berjalan setelah 'superadmin': akun Super Admin sudah terbaca sebelum filter klinik aktif.
 */
class UsePlatformClinic
{
    public function handle(Request $request, Closure $next)
    {
        Tenant::set(Clinic::with('plan')->findOrFail($request->route('kid')));
        $request->route()->forgetParameter('kid');

        return $next($request);
    }
}
