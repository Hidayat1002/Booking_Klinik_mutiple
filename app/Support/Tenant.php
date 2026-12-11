<?php

namespace App\Support;

use App\Models\Clinic;
use Illuminate\Support\Facades\URL;

/**
 * Klinik (tenant) yang sedang aktif pada request ini.
 * Semua model ber-trait BelongsToClinic otomatis difilter memakai clinic_id dari sini.
 */
class Tenant
{
    private static ?Clinic $clinic = null;
    private static ?array $originalConfig = null;

    public static function set(?Clinic $clinic): void
    {
        self::$originalConfig ??= (array) config('clinic');
        self::$clinic = $clinic;

        if (! $clinic) {
            config(['clinic' => self::$originalConfig]);
            URL::defaults(['clinic' => null]);
            return;
        }

        // route('home') dst. otomatis terisi /{slug-klinik}, view lama tidak perlu diubah
        URL::defaults(['clinic' => $clinic->slug]);

        // config('clinic.name') dst. sekarang mengikuti klinik aktif (laporan, WhatsApp, email)
        config([
            'clinic.name'    => $clinic->name,
            'clinic.address' => (string) $clinic->address,
            'clinic.leader'  => (string) $clinic->leader,
            'clinic.open'    => $clinic->open_time,
            'clinic.close'   => $clinic->close_time,
            'clinic.closed_days' => $clinic->closed_days_list,
        ]);
    }

    public static function clinic(): ?Clinic
    {
        return self::$clinic;
    }

    public static function id(): ?int
    {
        return self::$clinic?->id;
    }
}
