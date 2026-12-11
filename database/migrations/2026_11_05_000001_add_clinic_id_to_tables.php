<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Multi-klinik: setiap tabel data klinik mendapat kolom clinic_id.
 * Data lama (klinik pilot) otomatis menjadi milik klinik pertama, jadi tidak ada data yang hilang.
 */
return new class extends Migration
{
    private const TABLES = [
        'users', 'practitioners', 'schedules', 'services', 'bookings',
        'clinic_closures', 'announcements', 'reminder_rules', 'reminder_logs', 'notification_logs',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('clinic_id')->nullable()->constrained('clinics');
            });
        }

        // Email/HP/NIK/Google ID cukup unik di dalam SATU klinik (pasien boleh terdaftar di klinik berbeda)
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['phone']);
            $t->dropUnique(['email']);
            $t->dropUnique(['google_id']);
            $t->dropUnique(['nik_hash']);
            $t->unique(['clinic_id', 'phone']);
            $t->unique(['clinic_id', 'email']);
            $t->unique(['clinic_id', 'google_id']);
            $t->unique(['clinic_id', 'nik_hash']);
        });

        // Database lama sudah berisi data klinik pilot -> jadikan klinik #1
        if (DB::table('users')->exists()) {
            $now  = now();
            $name = (string) (config('clinic.name') ?: 'Klinik Pilot');

            foreach ([
                ['Basic',        'basic',        150000, 2,    false, 'Untuk klinik kecil: 2 bidan, tanpa pengingat WhatsApp'],
                ['Professional', 'professional', 350000, 5,    true,  'Sampai 5 bidan + pengingat WhatsApp otomatis'],
                ['Enterprise',   'enterprise',   750000, null, true,  'Bidan tanpa batas + pengingat WhatsApp + prioritas dukungan'],
            ] as [$n, $slug, $price, $max, $wa, $desc]) {
                DB::table('plans')->insertOrIgnore([
                    'name' => $n, 'slug' => $slug, 'price' => $price, 'max_practitioners' => $max,
                    'whatsapp_enabled' => $wa, 'description' => $desc, 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $clinicId = DB::table('clinics')->insertGetId([
                'name' => $name,
                'slug' => env('CLINIC_SLUG', Str::slug($name) ?: 'klinik-pilot'),
                'address' => config('clinic.address'),
                'leader' => config('clinic.leader'),
                'open_time' => config('clinic.open', '08:00'),
                'close_time' => config('clinic.close', '21:00'),
                'plan_id' => DB::table('plans')->where('slug', 'professional')->value('id'),
                'status' => 'active',
                'expires_at' => null, // klinik pilot: tanpa batas waktu
                'notes' => 'Klinik pilot (data lama otomatis dimigrasikan).',
                'created_at' => $now, 'updated_at' => $now,
            ]);

            foreach (self::TABLES as $table) {
                DB::table($table)->update(['clinic_id' => $clinicId]);
            }
        } else {
            // Instalasi baru: aturan pengingat bawaan dari migrasi lama tidak punya klinik.
            // Setiap klinik baru mendapat aturan bawaannya sendiri (lihat Clinic::booted).
            DB::table('reminder_rules')->whereNull('clinic_id')->delete();
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['clinic_id', 'phone']);
            $t->dropUnique(['clinic_id', 'email']);
            $t->dropUnique(['clinic_id', 'google_id']);
            $t->dropUnique(['clinic_id', 'nik_hash']);
            $t->unique('phone');
            $t->unique('email');
            $t->unique('google_id');
            $t->unique('nik_hash');
        });

        foreach (array_reverse(self::TABLES) as $table) {
            Schema::table($table, fn(Blueprint $t) => $t->dropConstrainedForeignId('clinic_id'));
        }
    }
};
