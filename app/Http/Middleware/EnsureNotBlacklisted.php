<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pasien yang di-blacklist tidak boleh membuat booking baru. */
class EnsureNotBlacklisted
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user()?->isBlacklisted()) {
            return redirect()->route('home')->with('error', 'Akun Bunda sedang tidak dapat membuat booking baru. Silakan hubungi klinik untuk informasi lebih lanjut.');
        }

        return $next($r);
    }
}
