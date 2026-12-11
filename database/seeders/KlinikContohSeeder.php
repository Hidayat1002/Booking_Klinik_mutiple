<?php

namespace Database\Seeders;

use App\Models\{Clinic, Plan, Practitioner, Schedule, Service, User};
use App\Support\Tenant;
use Illuminate\Database\Seeder;

/**
 * Melengkapi 3 klinik contoh (profil, bidan, layanan, jadwal, dan akun tiap peran) untuk demo alur
 * Super Admin -> Klinik -> Peran. AMAN dijalankan berulang: hanya mengisi yang belum ada,
 * tidak menghapus atau menimpa data klinik yang sudah terisi.
 *
 *   php artisan db:seed --class=KlinikContohSeeder
 */
class KlinikContohSeeder extends Seeder
{
    public function run(): void
    {
        $pass  = env('SEED_PASSWORD', 'ChangeMe!2026');
        $plans = Plan::pluck('id', 'slug');
        $rows  = [];

        foreach ($this->clinics() as $slug => $c) {
            Tenant::set(null);
            $clinic = Clinic::firstOrCreate(['slug' => $slug], [
                'name' => $c['name'], 'city' => $c['city'], 'address' => $c['address'], 'phone' => $c['phone'],
                'plan_id' => $plans['professional'] ?? $plans->first(), 'status' => 'active', 'expires_at' => null,
            ]);

            // Profil: hanya diisi bila masih kosong
            foreach (['about' => $c['about'], 'address' => $c['address'], 'city' => $c['city'], 'phone' => $c['phone']] as $col => $val) {
                if (blank($clinic->{$col})) {
                    $clinic->{$col} = $val;
                }
            }
            $clinic->save();

            Tenant::set($clinic);

            $bidan = [];
            if (Practitioner::count() === 0) {
                foreach ($c['bidan'] as $n) {
                    $bidan[] = Practitioner::create(['name' => $n, 'title' => 'Bd.']);
                }
            } else {
                $bidan = Practitioner::orderBy('id')->get()->all();
            }

            if (Service::count() === 0) {
                foreach ($c['layanan'] as [$name, $desc, $price, $min]) {
                    Service::create(['name' => $name, 'description' => $desc, 'price' => $price, 'duration_minutes' => $min]);
                }
            }

            foreach ($bidan as $p) {
                if (Schedule::where('practitioner_id', $p->id)->count() > 0) {
                    continue;
                }
                foreach ([1, 2, 3, 4, 5] as $d) {
                    Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => $d, 'start_time' => '08:00', 'end_time' => '16:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
                }
                Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => 6, 'start_time' => '08:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
            }

            // Akun tiap peran: dibuat hanya bila klinik ini belum punya akun dengan peran tersebut
            // (klinik yang sudah punya akun demo tidak ditambah akun paralel)
            $first = $bidan[0] ?? null;
            foreach ([
                ['Owner ' . $c['name'],   'owner',   "owner@{$slug}.test",   null],
                ['Petugas ' . $c['name'], 'staff',   "petugas@{$slug}.test", null],
                [$first ? $first->name : 'Bidan', 'midwife', "bidan@{$slug}.test", $first?->id],
                ['Pasien Contoh',         'patient', "pasien@{$slug}.test",  null],
            ] as $i => [$name, $role, $email, $pid]) {
                if (User::where('role', $role)->exists()) {
                    continue;
                }
                $u = new User([
                    'name' => $name, 'email' => $email, 'role' => $role, 'password' => $pass,
                    'phone' => sprintf('08129%02d%04d', $clinic->id, $i + 1), 'practitioner_id' => $pid,
                ] + (in_array($role, User::STAFF_ROLES, true) ? [
                    'employee_id' => 'KLN-' . str_pad((string) (100 + $clinic->id * 10 + $i), 3, '0', STR_PAD_LEFT),
                ] : []) + ($role === 'patient' ? [
                    'nik' => '3273015501950001', 'birth_date' => '1995-01-15', 'address' => 'Jl. Contoh No. 1',
                ] : []));
                $u->clinic_id = $clinic->id;
                $u->save();
            }

            $rows[] = [
                $clinic->name, $clinic->url,
                User::where('role', 'owner')->value('email'),
                User::where('role', 'staff')->value('email'),
                User::where('role', 'patient')->value('email'),
            ];
        }

        Tenant::set(null);

        $this->command?->table(['Klinik', 'Alamat', 'Owner', 'Petugas', 'Pasien'], $rows);
        $this->command?->info('Sandi akun contoh: nilai SEED_PASSWORD di .env (bawaan: ChangeMe!2026). Ganti sebelum online.');
    }

    /** Data contoh per klinik (slug => profil). Slug dua klinik pertama sama dengan klinik yang sudah ada. */
    private function clinics(): array
    {
        $kehamilan = [
            ['Pemeriksaan Kehamilan', 'Cek rutin kehamilan bersama bidan', 75000, 20],
            ['USG', 'Pemeriksaan USG kehamilan', 150000, 30],
            ['KB Suntik', 'Konsultasi dan suntik kontrasepsi', 35000, 15],
            ['Konsultasi', 'Konsultasi kesehatan ibu dan anak', 40000, 15],
        ];

        return [
            'klinik-bunda-sehat' => [
                'name' => 'Klinik Bunda Sehat', 'city' => 'Jakarta Selatan', 'address' => 'Jl. Contoh Raya No. 10', 'phone' => '021-5550101',
                'about' => "Klinik bidan untuk pemeriksaan kehamilan, USG, imunisasi, dan KB.\nBidan melayani sesuai jadwal praktik, dan pasien bisa booking dari rumah.",
                'bidan' => ['Rina', 'Maya'], 'layanan' => $kehamilan,
            ],
            'klinik-anak-sehat' => [
                'name' => 'Klinik Anak Sehat', 'city' => 'Depok', 'address' => 'Jl. Contoh Anak No. 5', 'phone' => '021-5550202',
                'about' => 'Klinik bidan yang berfokus pada kesehatan bayi dan anak: imunisasi, pemantauan tumbuh kembang, dan konsultasi orang tua.',
                'bidan' => ['Dewi', 'Sari'],
                'layanan' => [
                    ['Imunisasi Bayi', 'Imunisasi dasar dan lanjutan untuk bayi', 50000, 15],
                    ['Pemeriksaan Bayi', 'Cek tumbuh kembang bayi', 60000, 20],
                    ['Pijat Bayi', 'Pijat bayi bersama bidan', 80000, 30],
                    ['Konsultasi', 'Konsultasi kesehatan anak', 40000, 15],
                ],
            ],
            'klinik-ibu-sejahtera' => [
                'name' => 'Klinik Ibu Sejahtera', 'city' => 'Malang', 'address' => 'Jl. Contoh Sejahtera No. 8', 'phone' => '0341-555303',
                'about' => 'Klinik bidan untuk pendampingan ibu hamil, persiapan persalinan, KB, dan konsultasi menyusui.',
                'bidan' => ['Lestari', 'Ayu'],
                'layanan' => [
                    ['Pemeriksaan Kehamilan', 'Cek rutin kehamilan bersama bidan', 70000, 20],
                    ['Senam Hamil', 'Senam ringan untuk ibu hamil', 60000, 45],
                    ['KB Suntik', 'Konsultasi dan suntik kontrasepsi', 35000, 15],
                    ['Konsultasi Menyusui', 'Pendampingan menyusui', 50000, 30],
                ],
            ],
        ];
    }
}
