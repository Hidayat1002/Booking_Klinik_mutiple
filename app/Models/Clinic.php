<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Clinic extends Model
{
    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'date',
    ];

    /**
     * Awal alamat yang tidak boleh dipakai sebagai slug klinik.
     */
    public const RESERVED_SLUGS = [
        'platform',
        'auth',
        'masuk',
        'daftar',
        'admin',
        'login',
        'logout',
        'up',
        'build',
        'images',
        'storage',
        'api',
        'www',
        'temubunda',
    ];

    public const STATUS_LABELS = [
        'active' => 'Aktif',
        'trial' => 'Uji coba',
        'suspended' => 'Ditangguhkan',
        'expired' => 'Menunggu bayar',
    ];

    protected static function booted(): void
    {
        static::creating(function (Clinic $clinic) {
            if (! $clinic->clinic_code) {
                $clinic->clinic_code = 'TMP-' . bin2hex(random_bytes(8));
            }
        });

        static::created(function (Clinic $clinic) {
            if (str_starts_with($clinic->clinic_code, 'TMP-')) {
                $clinic->updateQuietly([
                    'clinic_code' => 'KLN-' . str_pad((string) $clinic->id, 3, '0', STR_PAD_LEFT),
                ]);
            }

            ReminderRule::createDefaultsFor($clinic->id);
        });
    }

    /**
     * @return int[] nomor hari ISO yang libur tiap minggu
     * 1=Senin, 7=Minggu
     */
    public function getClosedDaysListAttribute(): array
    {
        return array_values(
            array_filter(
                array_map('intval', explode(',', (string) $this->closed_days)),
                fn($d) => $d >= 1 && $d <= 7
            )
        );
    }

    /**
     * Relasi paket klinik.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Relasi langganan klinik.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Status efektif:
     * langganan lewat tanggal = expired
     * walaupun kolom status masih active.
     */
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'suspended') {
            return 'suspended';
        }

        if ($this->expires_at && $this->expires_at->lt(today())) {
            return 'expired';
        }

        return $this->status;
    }

    /**
     * Label status klinik.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->effective_status]
            ?? $this->effective_status;
    }

    /**
     * Klinik boleh dipakai pasien dan petugasnya?
     */
    public function isOperational(): bool
    {
        return in_array(
            $this->effective_status,
            ['active', 'trial'],
            true
        );
    }

    /**
     * Mengecek apakah klinik libur hari ini.
     */
    public function isClosedToday(): bool
    {
        $today = Carbon::now('Asia/Jakarta')->isoWeekday();

        return in_array(
            $today,
            $this->closed_days_list,
            true
        );
    }

    /**
     * Mengecek apakah klinik buka pada hari ini.
     */
    public function isOpenToday(): bool
    {
        return $this->isOperational()
            && ! $this->isClosedToday();
    }

    /**
     * Mengecek apakah klinik sedang buka sekarang.
     */
    public function isOpenNow(): bool
    {
        // Klinik tidak aktif
        if (! $this->isOperational()) {
            return false;
        }

        // Klinik libur hari ini
        if ($this->isClosedToday()) {
            return false;
        }

        // Jam operasional belum diatur
        if (! $this->open_time || ! $this->close_time) {
            return false;
        }

        $now = Carbon::now('Asia/Jakarta');

        $openTime = Carbon::parse(
            $now->format('Y-m-d') . ' ' . $this->open_time,
            'Asia/Jakarta'
        );

        $closeTime = Carbon::parse(
            $now->format('Y-m-d') . ' ' . $this->close_time,
            'Asia/Jakarta'
        );

        return $now->betweenIncluded($openTime, $closeTime);
    }

    /**
     * Label status operasional klinik.
     */
    public function getOpenStatusLabelAttribute(): string
    {
        return $this->isOpenNow()
            ? 'Klinik buka'
            : 'Klinik tutup';
    }

    /**
     * Jumlah hari tersisa untuk langganan.
     */
    public function getDaysLeftAttribute(): ?int
    {
        return $this->expires_at
            ? (int) today()->diffInDays($this->expires_at, false)
            : null;
    }

    /**
     * URL klinik.
     */
    public function getUrlAttribute(): string
    {
        return url('/' . $this->slug);
    }

    // ===== Batas paket =====

    /**
     * Apakah WhatsApp tersedia pada paket?
     */
    public function whatsappEnabled(): bool
    {
        return $this->plan
            ? (bool) $this->plan->whatsapp_enabled
            : true;
    }

    /**
     * Apakah klinik boleh menambah bidan?
     */
    public function canAddPractitioner(): bool
    {
        $max = $this->plan?->max_practitioners;

        return ! $max
            || Practitioner::withoutGlobalScopes()
            ->where('clinic_id', $this->id)
            ->whereNull('deleted_at')
            ->count() < $max;
    }
}
