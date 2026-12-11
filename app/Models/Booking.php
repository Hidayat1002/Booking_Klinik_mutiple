<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes, BelongsToClinic;
    protected $guarded = [];
    protected $casts = ['booking_date' => 'date', 'reminder_sent_at' => 'datetime'];
    // checked_in = pasien sudah tiba & sedang dilayani; no_show = sudah dikonfirmasi tapi tidak datang
    const LABELS = ['pending' => 'Menunggu konfirmasi', 'confirmed' => 'Dikonfirmasi', 'cancelled' => 'Dibatalkan', 'checked_in' => 'Sedang dilayani', 'done' => 'Selesai', 'no_show' => 'Tidak datang'];
    protected static function booted(): void
    {
        // Harga = harga layanan saat booking dibuat (snapshot). Kalau layanan diganti
        // sebelum selesai, harga ikut layanan baru; booking "selesai" tidak berubah lagi.
        static::creating(function (Booking $b) {
            if (! $b->price && $b->service_id) {
                $b->price = (int) Service::withTrashed()->whereKey($b->service_id)->value('price');
            }
        });
        static::updating(function (Booking $b) {
            if ($b->isDirty('service_id') && ! $b->isDirty('price') && $b->getOriginal('status') !== 'done') {
                $b->price = (int) Service::withTrashed()->whereKey($b->service_id)->value('price');
            }
        });
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }
    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class)->withTrashed();
    }
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
    public function notificationLogs()
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * Status pengingat untuk petugas: terkirim / gagal / belum dikirim.
     * Dihitung dari catatan kirim WhatsApp (pengingat otomatis maupun H-1 manual).
     *
     * @return array{state: string, label: string, at: ?\Illuminate\Support\Carbon}
     */
    public function getReminderStatusAttribute(): array
    {
        $logs = $this->notificationLogs->whereIn('kind', ['d1', 'reminder'])->sortBy('id');

        if ($sent = $logs->where('status', 'sent')->last()) {
            return ['state' => 'sent', 'label' => 'Pengingat terkirim', 'at' => $sent->created_at];
        }
        if ($failed = $logs->where('status', 'failed')->last()) {
            return ['state' => 'failed', 'label' => 'Pengingat gagal terkirim', 'at' => $failed->created_at];
        }

        return ['state' => 'none', 'label' => 'Pengingat belum dikirim', 'at' => null];
    }

    /** Notifikasi (jenis apa pun) yang percobaan terakhirnya gagal. Kosong = semua aman. */
    public function getFailedNotificationsAttribute(): \Illuminate\Support\Collection
    {
        return $this->notificationLogs->groupBy('kind')
            ->map(fn($g) => $g->sortBy('id')->last())
            ->filter(fn($l) => $l->status === 'failed')
            ->values();
    }

    public function getTimeShortAttribute(): string
    {
        return substr($this->booking_time, 0, 5);
    }
    public function getStatusLabelAttribute(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }
    public function getCanChangeAttribute(): bool
    { // batal/reschedule paling lambat H-1
        return in_array($this->status, ['pending', 'confirmed']) && $this->booking_date->isAfter(today());
    }
}
