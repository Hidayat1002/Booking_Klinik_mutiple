<?php

namespace App\Support;

/** Jam kerja klinik (default 08.00 - 21.00 WIB, diatur di config/clinic.php atau .env). */
class ClinicHours
{
    public const DAY_NAMES = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /** @return int[] hari libur mingguan klinik aktif (ISO: 7 = Minggu) */
    public static function closedDays(): array
    {
        return array_map('intval', (array) config('clinic.closed_days', []));
    }

    public static function isClosedDay(int $isoDay): bool
    {
        return in_array($isoDay, self::closedDays(), true);
    }

    /** "Minggu" / "Sabtu, Minggu" / "" */
    public static function closedDaysLabel(): string
    {
        return implode(', ', array_map(fn($d) => self::DAY_NAMES[$d] ?? '', self::closedDays()));
    }

    public static function open(): string
    {
        return self::clean(config('clinic.open'), '08:00');
    }

    public static function close(): string
    {
        return self::clean(config('clinic.close'), '21:00');
    }

    /** "08:00 - 21:00 WIB" */
    public static function label(): string
    {
        return self::open() . ' - ' . self::close() . ' WIB';
    }

    /** "08.00 - 21.00 WIB" (gaya penulisan Indonesia, untuk teks pesan) */
    public static function labelDots(): string
    {
        return str_replace(':', '.', self::open()) . ' - ' . str_replace(':', '.', self::close()) . ' WIB';
    }

    /** Jam mulai (HH:MM) berada di dalam jam kerja? Jam tutup tidak ikut (eksklusif). */
    public static function contains(string $time): bool
    {
        $t = substr($time, 0, 5);

        return $t >= self::open() && $t < self::close();
    }

    /** Rentang jam praktik (mulai & selesai) berada di dalam jam kerja? Jam selesai boleh sama dengan jam tutup. */
    public static function containsRange(string $start, string $end): bool
    {
        return substr($start, 0, 5) >= self::open() && substr($end, 0, 5) <= self::close();
    }

    public static function isOpenNow(): bool
    {
        return self::contains(now()->format('H:i'));
    }

    /** Pesan galat standar untuk validasi jam praktik */
    public static function rangeMessage(): string
    {
        return 'Jam praktik harus berada di dalam jam kerja klinik (' . self::label() . ').';
    }

    private static function clean(?string $v, string $fallback): string
    {
        $v = trim((string) $v);

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : $fallback;
    }
}
