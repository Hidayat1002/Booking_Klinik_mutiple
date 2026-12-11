<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationApi
{
    /** Alasan kegagalan pengiriman WhatsApp terakhir (null kalau berhasil). Dipakai untuk catatan notifikasi gagal. */
    public ?string $lastError = null;

    /**
     * Kirim Email (masih pakai API custom lama).
     * Kalau email tidak dipakai, biarkan saja — tidak akan error.
     */
    public function sendEmail(?string $to, string $subject, string $html): bool
    {
        if (! $to) {
            return false;
        }

        return $this->post('email', config('services.notif_api.email_path'), [
            'to'      => $to,
            'subject' => $subject,
            'html'    => $html,
        ]);
    }

    /**
     * Kirim WhatsApp via Fonnte.
     */
    public function sendWhatsApp(?string $phone, string $message): bool
    {
        $this->lastError = null;

        if (! $phone) {
            Log::warning('[WA] Nomor HP kosong, pesan tidak dikirim.');
            $this->lastError = 'Nomor HP pasien kosong.';
            return false;
        }

        $noHP = $this->toInternational($phone);

        // Kalau Fonnte dimatikan di .env, tulis ke log saja (simulasi)
        if (! config('services.fonnte.enabled')) {
            Log::info("[SIMULASI FONNTE] ke {$noHP}:\n{$message}");
            return true;
        }

        try {
            $res = Http::withHeaders([
                'Authorization' => config('services.fonnte.token'),
            ])
                ->timeout(15)
                ->post('https://api.fonnte.com/send', [
                    'target'  => $noHP,
                    'message' => $message,
                ]);

            if (! $res->successful()) {
                Log::warning('[FONNTE gagal]', [
                    'status' => $res->status(),
                    'body'   => $res->body(),
                ]);
                $this->lastError = 'Fonnte membalas HTTP ' . $res->status() . '.';
                return false;
            }

            // Fonnte kadang return HTTP 200 tapi body-nya bilang "status":false
            $body = $res->json();
            if (isset($body['status']) && $body['status'] === false) {
                Log::warning('[FONNTE ditolak]', $body);
                $this->lastError = 'Ditolak Fonnte: ' . (is_string($body['reason'] ?? null) ? $body['reason'] : 'tanpa keterangan') . '.';
                return false;
            }

            Log::info("[FONNTE sukses] ke {$noHP}", $body ?? []);
            return true;
        } catch (\Throwable $e) {
            Log::error('[FONNTE error] ' . $e->getMessage());
            $this->lastError = 'Gagal terhubung ke Fonnte.';
            return false;
        }
    }

    /**
     * Kirim ke API custom (dipakai untuk email saja).
     */
    private function post(string $channel, string $path, array $payload): bool
    {
        if (! config('services.notif_api.enabled')) {
            Log::info("[NOTIF {$channel} dilewati, API nonaktif]", $payload);
            return false;
        }

        try {
            $res = Http::withToken((string) config('services.notif_api.key'))
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('services.notif_api.timeout', 15))
                ->post(rtrim((string) config('services.notif_api.url'), '/') . '/' . ltrim($path, '/'), $payload);

            if (! $res->successful()) {
                Log::warning("[NOTIF {$channel} gagal]", ['status' => $res->status(), 'body' => $res->body()]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error("[NOTIF {$channel} error] " . $e->getMessage());
            return false;
        }
    }

    // 0812... -> 62812...
    private function toInternational(string $phone): string
    {
        $p = preg_replace('/\D/', '', $phone);
        if (str_starts_with($p, '0')) {
            $p = '62' . substr($p, 1);
        } elseif (str_starts_with($p, '8')) {
            $p = '62' . $p;
        }
        return $p;
    }
}
