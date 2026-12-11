<?php

namespace App\Console\Commands;

use App\Models\{Booking, Clinic, ReminderLog, ReminderRule};
use App\Support\Tenant;
use App\Services\BookingNotifier;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    protected $signature = 'bookings:send-reminders';
    protected $description = 'Kirim pengingat sesuai aturan di menu Pengingat (H-berapa & jam berapa)';

    private const MAX_ATTEMPTS = 3;

    public function handle(BookingNotifier $notifier): int
    {
        $sent = $failed = 0;
        $previous = Tenant::clinic(); // dipulihkan di akhir (penting saat dijalankan dari dalam request/tes)

        // Tiap klinik diproses sendiri: aturan, bidan, dan nama klinik di pesan mengikuti klinik itu
        foreach (Clinic::with('plan')->get() as $clinic) {
            if (! $clinic->isOperational() || ! $clinic->whatsappEnabled()) continue;

            Tenant::set($clinic);
            [$s, $f] = $this->runForClinic($notifier);
            $sent += $s;
            $failed += $f;
        }
        Tenant::set($previous);

        $this->info("Pengingat terkirim: {$sent}, gagal: {$failed}.");

        return self::SUCCESS;
    }

    /** @return array{0:int,1:int} [terkirim, gagal] untuk klinik aktif (Tenant) */
    private function runForClinic(BookingNotifier $notifier): array
    {
        $now = now();
        $sent = $failed = 0;

        foreach (ReminderRule::where('is_active', true)->get() as $rule) {
            $sendAt = today()->setTimeFromTimeString($rule->send_time);
            if ($now->lt($sendAt)) continue;                       // belum jam kirim hari ini

            $bookings = Booking::with(['user', 'service', 'practitioner'])
                ->whereDate('booking_date', today()->addDays($rule->days_before)->toDateString())
                ->where('status', 'confirmed')                      // pending belum dijanjikan jadwalnya
                ->when($rule->service_id, fn($q) => $q->where('service_id', $rule->service_id))
                // Booking yang dibuat PADA HARI pengingat itu (mis. booking H-1 untuk aturan H-1) hanya mendapat
                // pesan "booking diterima" / konfirmasi, tidak ditimpa pengingat
                ->where('created_at', '<', today()->startOfDay())
                ->get();

            foreach ($bookings as $b) {
                $visitAt = $b->booking_date->copy()->setTimeFromTimeString($b->booking_time);
                if ($visitAt->lte($now)) continue;                  // kunjungan sudah lewat

                $log = ReminderLog::firstOrNew(['booking_id' => $b->id, 'reminder_rule_id' => $rule->id]);
                if ($log->status === 'sent' || (int) $log->attempts >= self::MAX_ATTEMPTS) continue;

                $ok = $notifier->reminder($b, $rule->render($b));
                $log->fill([
                    'status'   => $ok ? 'sent' : 'failed',
                    'attempts' => (int) $log->attempts + 1,
                    'sent_at'  => $ok ? now() : null,
                ])->save();

                $ok ? $sent++ : $failed++;
            }
        }

        return [$sent, $failed];
    }
}
