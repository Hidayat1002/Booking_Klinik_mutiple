<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Akun yang datanya belum lengkap (mis. daftar via Google, atau pasien lama sebelum
 * ada kolom NIK) diarahkan ke halaman "Lengkapi data diri" dulu.
 * Pasien: HP + NIK + tanggal lahir + alamat. Petugas/admin: cukup HP.
 */
class EnsureProfileComplete
{
    public function handle(Request $r, Closure $next)
    {
        // Super Admin yang "masuk sebagai" tidak boleh dipaksa mengisi data pribadi orang lain
        if (! \App\Support\Impersonation::active() && $r->user() && $r->user()->needsProfile() && ! $r->routeIs('profile.*', 'logout')) {
            return redirect()->route('profile.form');
        }

        return $next($r);
    }
}
