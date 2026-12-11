<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Setiap baris log otomatis memuat: klinik, user, peran, URL, method, IP -> bug mudah dilacak. */
class AddLogContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        Log::shareContext([
            'clinic'  => Tenant::clinic()?->slug,
            'user_id' => $user?->id,
            'role'    => $user?->role,
            'method'  => $request->method(),
            'url'     => $request->fullUrl(),
            'ip'      => $request->ip(),
        ]);

        return $next($request);
    }
}
