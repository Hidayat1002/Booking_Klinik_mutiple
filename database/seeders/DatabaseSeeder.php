<?php

namespace Database\Seeders;

use App\Models\{Announcement, Clinic, Plan, Practitioner, Schedule, Service, User};
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pass = Hash::make(env('SEED_PASSWORD', 'ChangeMe!2026'));

        // ===== Platform: paket langganan + akun Super Admin (tanpa klinik) =====
        foreach ([
            ['Basic',        'basic',        150000, 2,    false, 'Untuk klinik kecil: 2 bidan, tanpa pengingat WhatsApp'],
            ['Professional', 'professional', 350000, 5,    true,  'Sampai 5 bidan + pengingat WhatsApp otomatis'],
            ['Enterprise',   'enterprise',   750000, null, true,  'Bidan tanpa batas + pengingat WhatsApp + prioritas dukungan'],
        ] as [$n, $slug, $price, $max, $wa, $desc]) {
            Plan::firstOrCreate(['slug' => $slug], ['name' => $n, 'price' => $price, 'max_practitioners' => $max, 'whatsapp_enabled' => $wa, 'description' => $desc]);
        }

        Tenant::set(null);
        User::updateOrCreate(['email' => 'superadmin@temubunda.test', 'role' => 'superadmin'], ['name' => 'Super Admin', 'phone' => '081200000099', 'password' => $pass]);

        // ===== Klinik demo (semua data di bawah otomatis ber-clinic_id klinik ini) =====
        $clinic = Clinic::firstOrCreate(['slug' => env('CLINIC_SLUG', 'klinik-demo')], [
            'name' => config('clinic.name'), 'address' => config('clinic.address'), 'leader' => config('clinic.leader'),
            'plan_id' => Plan::where('slug', 'professional')->value('id'), 'status' => 'active', 'expires_at' => null,
        ]);
        Tenant::set($clinic);

        // Data bidan (jadwal & booking menempel di sini)
        $rina = Practitioner::create(['name' => 'Rina', 'title' => 'Bd.']);
        $maya = Practitioner::create(['name' => 'Maya', 'title' => 'Bd.']);

        // 4 peran: patient, staff (Petugas), midwife (Bidan), owner
        foreach (
            [
                ['Rina Putri',     '081211111111', 'pasien@klinik.test',  'patient', null],
                ['Petugas Klinik', '081222222222', 'petugas@klinik.test', 'staff',   null],
                ['Owner Klinik',   '081200000000', 'owner@klinik.test',   'owner',   null],
                ['Rina',           '081233333333', 'bidan@klinik.test',   'midwife', $rina->id],
                ['Maya',           '081244444444', 'maya@klinik.test',    'midwife', $maya->id],
            ] as [$name, $phone, $email, $role, $pid]
        ) {
            User::updateOrCreate(
                ['email' => $email], // kunci pencarian, biar tidak duplikat
                [
                    'name' => $name, 'phone' => $phone, 'role' => $role,
                    'practitioner_id' => $pid, 'password' => $pass,
                ] + (in_array($role, User::STAFF_ROLES, true) ? [
                    // NIK Karyawan contoh, supaya akun demo petugas lolos "Lengkapi data diri"
                    'employee_id' => 'KLN-' . str_pad((string) (crc32($email) % 900 + 100), 3, '0', STR_PAD_LEFT),
                ] : []) + ($role === 'patient' ? [
                    // NIK contoh (fiktif) supaya akun demo lolos "Lengkapi data diri"
                    'nik'        => '3273015501950001',
                    'birth_date' => '1995-01-15',
                    'address'    => 'Jl. Melati No. 12, Coblong, Bandung',
                ] : [])
            );
        }

        // Layanan & harga sesuai template Rekap Pelayanan (urutan = urutan di rekap)
        foreach (
            [
                ['Pemeriksaan Kehamilan', 'Cek rutin kehamilan bersama bidan', 75000, 20],
                ['Imunisasi Bayi',        'Imunisasi dasar dan lanjutan untuk bayi', 50000, 15],
                ['KB Suntik',             'Konsultasi dan suntik kontrasepsi', 35000, 15],
                ['USG',                   'Pemeriksaan USG kehamilan', 150000, 30],
                ['Pemeriksaan Bayi',      'Cek tumbuh kembang bayi', 60000, 20],
                ['Konsultasi',            'Konsultasi kesehatan ibu dan anak', 40000, 15],
            ] as [$name, $desc, $price, $min]
        ) {
            Service::create(['name' => $name, 'description' => $desc, 'price' => $price, 'duration_minutes' => $min]);
        }

        // Jam praktik: Senin-Jumat 08:00-16:00, Sabtu 08:00-12:00 untuk kedua bidan
        foreach ([$rina, $maya] as $p) {
            foreach ([1, 2, 3, 4, 5] as $d) {
                Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => $d, 'start_time' => '08:00', 'end_time' => '16:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
            }
            Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => 6, 'start_time' => '08:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
        }

        Announcement::create(['title' => 'Perubahan jadwal USG', 'body' => 'Selama bulan ini layanan USG dibuka pukul 13.00-16.00.', 'published_at' => now()]);
    }
}
