<?php

namespace App\Support;

/** Status "Super Admin masuk sebagai akun klinik". Terikat ke akun yang sedang dipakai. */
class Impersonation
{
    public static function active(): bool
    {
        $as = session('impersonation.as');

        return $as !== null && (int) $as === (int) auth()->id();
    }
}
