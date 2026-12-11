<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotificationLog extends Model
{
    use BelongsToClinic;
    protected $guarded = [];

    public const KINDS = [
        'created'   => 'Booking diterima',
        'confirmed' => 'Konfirmasi',
        'd1'        => 'Pengingat H-1',
        'reminder'  => 'Pengingat',
    ];

    /** kind -> kode tipe di route admin.bookings.kirim_notif (untuk tombol "Kirim ulang") */
    public const RESEND_TYPE = ['created' => 'diterima', 'confirmed' => 'konfirmasi', 'd1' => 'd1', 'reminder' => 'pengingat'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public function getResendTypeAttribute(): ?string
    {
        return self::RESEND_TYPE[$this->kind] ?? null;
    }

    /**
     * Notifikasi yang masih gagal: percobaan TERAKHIR per (booking, jenis) berstatus gagal,
     * dan booking-nya masih aktif & belum lewat. Kalau kirim ulang berhasil, otomatis hilang.
     */
    public static function outstandingFailures(): Collection
    {
        return self::with(['booking.user', 'booking.service'])
            ->whereIn('id', DB::table('notification_logs')->selectRaw('max(id)')->groupBy('booking_id', 'kind'))
            ->where('status', 'failed')
            ->whereHas('booking', fn($b) => $b->whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', '>=', today()))
            ->latest('id')
            ->get();
    }

    public static function outstandingFailureCount(): int
    {
        return self::whereIn('id', DB::table('notification_logs')->selectRaw('max(id)')->groupBy('booking_id', 'kind'))
            ->where('status', 'failed')
            ->whereHas('booking', fn($b) => $b->whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', '>=', today()))
            ->count();
    }
}
