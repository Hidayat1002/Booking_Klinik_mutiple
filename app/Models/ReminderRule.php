<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;

class ReminderRule extends Model
{
    use BelongsToClinic;
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean', 'days_before' => 'integer'];

    /** Placeholder yang boleh dipakai di isi pesan => [keterangan, contoh untuk pratinjau] */
    public const PLACEHOLDERS = [
        'nama'    => ['Nama pasien', 'Rina Putri'],
        'tanggal' => ['Tanggal kunjungan', 'Kamis, 15 Oktober 2026'],
        'jam'     => ['Jam kunjungan', '10:00'],
        'bidan'   => ['Nama bidan', 'Bd. Sari'],
        'layanan' => ['Jenis konsultasi', 'Pemeriksaan kehamilan'],
        'kode'    => ['Kode booking', 'BK-1015-008'],
        'hari'    => ['Penanda waktu (hari ini / besok / 3 hari lagi)', '3 hari lagi'],
        'klinik'  => ['Nama klinik', 'Klinik Bidan XXXX'],
    ];

    public const DEFAULT_MESSAGE = "Halo {nama} 👋\n\nPengingat jadwal kunjungan Bunda di {klinik} {hari}:\n\n📅 Tanggal   : {tanggal}\n🕘 Jam       : {jam} WIB\n👩‍⚕️ Bidan     : {bidan}\n🩺 Konsultasi: {layanan}\n🔖 Kode      : {kode}\n\nMohon hadir 10 menit lebih awal. Jika berhalangan, ubah/batalkan jadwal lewat aplikasi.";

    /** Aturan pengingat bawaan (H-3 & H-1, jam 09.00) untuk klinik yang baru dibuat */
    public static function createDefaultsFor(int $clinicId): void
    {
        foreach ([['Pengingat H-3', 3], ['Pengingat H-1', 1]] as [$name, $days]) {
            $r = new self(['name' => $name, 'days_before' => $days, 'send_time' => '09:00:00', 'message' => self::DEFAULT_MESSAGE, 'is_active' => true]);
            $r->clinic_id = $clinicId;
            $r->save();
        }
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function logs()
    {
        return $this->hasMany(ReminderLog::class);
    }

    public function getTimeShortAttribute(): string
    {
        return substr((string) $this->send_time, 0, 5);
    }

    public function getWhenLabelAttribute(): string
    {
        return ($this->days_before === 0 ? 'Hari-H' : 'H-' . $this->days_before) . ' · ' . $this->time_short . ' WIB';
    }

    /** Isi pesan final untuk satu booking */
    public function render(Booking $b): string
    {
        $b->loadMissing('user', 'service', 'practitioner');

        $hari = match ($this->days_before) {
            0 => 'hari ini',
            1 => 'besok',
            default => $this->days_before . ' hari lagi',
        };

        return strtr($this->message, [
            '{nama}'    => $b->user->name,
            '{tanggal}' => $b->booking_date->translatedFormat('l, j F Y'),
            '{jam}'     => $b->time_short,
            '{bidan}'   => trim($b->practitioner->title . ' ' . $b->practitioner->name),
            '{layanan}' => $b->service->name,
            '{kode}'    => $b->code,
            '{hari}'    => $hari,
            '{klinik}'  => config('clinic.name'),
        ]);
    }
}
