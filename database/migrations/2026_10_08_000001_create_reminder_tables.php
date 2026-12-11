<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public const DEFAULT_MESSAGE = "Halo {nama} 👋\n\nPengingat jadwal kunjungan Bunda di {klinik} {hari}:\n\n📅 Tanggal   : {tanggal}\n🕘 Jam       : {jam} WIB\n👩‍⚕️ Bidan     : {bidan}\n🩺 Konsultasi: {layanan}\n🔖 Kode      : {kode}\n\nMohon hadir 10 menit lebih awal. Jika berhalangan, ubah/batalkan jadwal lewat aplikasi.";

    public function up(): void
    {
        Schema::create('reminder_rules', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->unsignedTinyInteger('days_before');            // 0 = hari kunjungan, 1 = H-1, 3 = H-3, ...
            $t->time('send_time');                              // jam kirim (WIB)
            $t->text('message');                                // template, boleh pakai {nama} {tanggal} dst.
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete(); // null = semua layanan
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Satu baris per (booking, aturan) -> pengingat yang sama tidak pernah terkirim dua kali
        Schema::create('reminder_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('reminder_rule_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10);                           // sent | failed
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
            $t->unique(['booking_id', 'reminder_rule_id']);
        });

        // Aturan bawaan sesuai alur desain: H-3 dan H-1 jam 09:00
        $now = now();
        foreach ([['Pengingat H-3', 3], ['Pengingat H-1', 1]] as [$name, $days]) {
            DB::table('reminder_rules')->insert([
                'name' => $name, 'days_before' => $days, 'send_time' => '09:00:00',
                'message' => self::DEFAULT_MESSAGE, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
        Schema::dropIfExists('reminder_rules');
    }
};
