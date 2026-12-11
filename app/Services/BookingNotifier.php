<?php

namespace App\Services;

use App\Models\{Booking, NotificationLog};
use Illuminate\Support\Facades\Log;

class BookingNotifier
{
    public function __construct(private NotificationApi $api) {}

    /** Pasien baru booking -> "booking diterima, menunggu konfirmasi" */
    public function created(Booking $b): bool
    {
        return $this->notify($b, 'created');
    }

    /** Petugas menekan Konfirmasi -> kirim jadwal final (tanggal, jam, bidan, konsultasi) */
    public function confirmed(Booking $b): bool
    {
        return $this->notify($b, 'confirmed');
    }

    /** Pengingat: $text = isi pesan dari aturan (Menu Pengingat). Null = pesan bawaan. */
    public function reminder(Booking $b, ?string $text = null): bool
    {
        return $this->notify($b, 'reminder', $text);
    }

    // ==== TAMBAHAN BARU ====
    /** Pengingat H-1 (dipanggil dari tombol manual di halaman Pengingat) */
    public function sendD1(Booking $b): bool
    {
        return $this->notify($b, 'd1');
    }

    /** Alias untuk tombol ⚡ Kirim Konfirmasi */
    public function sendKonfirmasi(Booking $b): bool
    {
        return $this->confirmed($b);
    }

    /** Link wa.me untuk tombol 📱 Buka (Konfirmasi) */
    public function linkKonfirmasi(Booking $b): string
    {
        return $this->buatLinkWA($b, 'confirmed');
    }

    /** Link wa.me untuk tombol 📱 Buka (H-1) */
    public function linkD1(Booking $b): string
    {
        return $this->buatLinkWA($b, 'd1');
    }

    /** Helper: buat link wa.me dengan pesan dari waText() */
    private function buatLinkWA(Booking $b, string $kind): string
    {
        $b->loadMissing('user', 'service', 'practitioner');

        $noHP = preg_replace('/[^0-9]/', '', $b->user->phone ?? '');
        if (substr($noHP, 0, 1) === '0') {
            $noHP = '62' . substr($noHP, 1);
        } elseif (substr($noHP, 0, 1) === '8') {
            $noHP = '62' . $noHP;
        }

        return "https://wa.me/{$noHP}?text=" . urlencode($this->waText($b, $kind));
    }
    // ==== END TAMBAHAN BARU ====

    /** @return bool true kalau WhatsApp benar-benar terkirim */
    private function notify(Booking $b, string $kind, ?string $waText = null): bool
    {
        $b->loadMissing('user', 'service', 'practitioner');

        $subject = match ($kind) {
            'd1'        => 'Pengingat jadwal kunjungan besok - ' . $b->code,
            'reminder'  => 'Pengingat jadwal kunjungan - ' . $b->code,
            'confirmed' => 'Booking dikonfirmasi - ' . $b->code,
            default     => 'Booking diterima - ' . $b->code,
        };

        // Kegagalan email/WA tidak boleh membatalkan booking / konfirmasi
        try {
            $html = view('emails.booking', ['b' => $b, 'kind' => $kind])->render();
            $this->api->sendEmail($b->user->email, $subject, $html);
        } catch (\Throwable $e) {
            Log::error("[Email {$kind}] " . $e->getMessage());
        }

        // Pengingat WhatsApp otomatis hanya untuk paket yang menyertakannya
        if (! (\App\Support\Tenant::clinic()?->whatsappEnabled() ?? true)) {
            return false;
        }

        $ok = $this->api->sendWhatsApp($b->user->phone, $waText ?? $this->waText($b, $kind));
        $this->record($b, $kind, $ok);

        return $ok;
    }

    /** Catat tiap percobaan kirim WA (berhasil/gagal) untuk status pengingat & peringatan notifikasi gagal */
    private function record(Booking $b, string $kind, bool $ok): void
    {
        try {
            NotificationLog::create([
                'booking_id' => $b->id,
                'kind'       => $kind,
                'status'     => $ok ? 'sent' : 'failed',
                'error'      => $ok ? null : mb_substr((string) ($this->api->lastError ?: 'Pesan WhatsApp tidak terkirim.'), 0, 255),
                'user_id'    => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            // Gagal mencatat tidak boleh menggagalkan booking / konfirmasi
            Log::error('[NotificationLog] ' . $e->getMessage());
        }
    }

    private function waText(Booking $b, string $kind): string
    {
        [$title, $intro, $outro] = match ($kind) {
            'confirmed' => [
                '*Booking Anda sudah DIKONFIRMASI* ✅',
                'Jadwal konsultasi Bunda sudah kami amankan:',
                'Mohon hadir 10 menit lebih awal. Jika berhalangan, ubah/batalkan jadwal paling lambat H-1 lewat aplikasi.',
            ],
            'd1' => [
                '*Pengingat: jadwal kunjungan Anda BESOK* ⏰',
                'Kami tunggu kehadiran Bunda besok:',
                'Tunjukkan kode booking saat check-in.',
            ],
            'reminder' => [
                '*Pengingat: jadwal kunjungan Anda ' . $this->whenText($b) . '* ⏰',
                'Kami tunggu kehadiran Bunda:',
                'Tunjukkan kode booking saat check-in.',
            ],
            default => [
                '*Booking Anda sudah kami terima* 📝',
                'Status: menunggu konfirmasi petugas. Kami kabari lagi lewat WhatsApp setelah dikonfirmasi.',
                'Mohon belum datang sebelum ada pesan konfirmasi.',
            ],
        };

        return implode("\n", [
            $title,
            '',
            "Halo {$b->user->name},",
            $intro,
            '',
            "📅 Tanggal   : {$b->booking_date->translatedFormat('l, j F Y')}",
            "🕘 Jam       : {$b->time_short} WIB",
            "👩‍⚕️ Bidan     : {$b->practitioner->title} {$b->practitioner->name}",
            "🩺 Konsultasi: {$b->service->name}",
            "🔖 Kode      : {$b->code}",
            '',
            $outro,
            '',
            '_' . config('clinic.name') . ' · via ' . config('clinic.brand') . '_',
        ]);
    }

    /** hari ini / BESOK / n hari lagi, sesuai jarak ke tanggal kunjungan */
    private function whenText(Booking $b): string
    {
        $days = (int) today()->diffInDays($b->booking_date->copy()->startOfDay(), false);

        return match (true) {
            $days <= 0 => 'hari ini',
            $days === 1 => 'BESOK',
            default => "{$days} hari lagi",
        };
    }
}
