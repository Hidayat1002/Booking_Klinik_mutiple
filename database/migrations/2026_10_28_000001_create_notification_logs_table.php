<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris per percobaan kirim WhatsApp (berhasil maupun gagal).
        // Dipakai untuk status "pengingat sudah dikirim / belum" dan peringatan notifikasi gagal.
        Schema::create('notification_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 20);                       // created | confirmed | d1 | reminder
            $t->string('status', 10);                     // sent | failed
            $t->string('error', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // siapa yang memicu (null = otomatis)
            $t->timestamps();
            $t->index(['booking_id', 'kind']);
            $t->index('status');
        });

        // Riwayat pengingat otomatis yang sudah ada ikut dibawa supaya statusnya tidak "hilang"
        $rows = DB::table('reminder_logs')->get(['booking_id', 'status', 'sent_at', 'created_at', 'updated_at']);
        foreach ($rows as $r) {
            DB::table('notification_logs')->insert([
                'booking_id' => $r->booking_id,
                'kind'       => 'reminder',
                'status'     => $r->status === 'sent' ? 'sent' : 'failed',
                'error'      => null,
                'user_id'    => null,
                'created_at' => $r->sent_at ?? $r->updated_at ?? $r->created_at,
                'updated_at' => $r->sent_at ?? $r->updated_at ?? $r->created_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
