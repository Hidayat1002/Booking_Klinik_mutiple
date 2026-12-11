<?php

namespace Database\Seeders;

use App\Models\{Booking, Practitioner, Service, User};
use Illuminate\Database\Seeder;

/**
 * Data contoh yang mereproduksi PDF "Rekap Pelayanan Klinik Bidan" (September 2026):
 * 7 pasien, 12 pelayanan, total Rp 855.000. Jalankan SETELAH DatabaseSeeder:
 *   php artisan db:seed --class=DemoRekapSeeder
 * Dipakai untuk memeriksa bahwa halaman Rekap cocok dengan template.
 */
class DemoRekapSeeder extends Seeder
{
    public function run(): void
    {
        $svc = Service::pluck('id', 'name');
        $bd  = Practitioner::pluck('id', 'name');

        $rows = [
            ['2026-09-01', 'BK-0101', 'Siti Aminah',     'Pemeriksaan Kehamilan', 'Rina'],
            ['2026-09-01', 'BK-0102', 'Dewi Lestari',    'Imunisasi Bayi',        'Rina'],
            ['2026-09-02', 'BK-0103', 'Nur Hasanah',     'KB Suntik',             'Maya'],
            ['2026-09-03', 'BK-0104', 'Rina Wulandari',  'Pemeriksaan Kehamilan', 'Maya'],
            ['2026-09-04', 'BK-0105', 'Siti Aminah',     'USG',                   'Rina'],
            ['2026-09-05', 'BK-0106', 'Ayu Puspita',     'Imunisasi Bayi',        'Maya'],
            ['2026-09-08', 'BK-0107', 'Fitri Handayani', 'KB Suntik',             'Rina'],
            ['2026-09-09', 'BK-0108', 'Dewi Lestari',    'Pemeriksaan Bayi',      'Rina'],
            ['2026-09-10', 'BK-0109', 'Lina Marlina',    'Pemeriksaan Kehamilan', 'Maya'],
            ['2026-09-12', 'BK-0110', 'Nur Hasanah',     'Konsultasi',            'Maya'],
            ['2026-09-15', 'BK-0111', 'Ayu Puspita',     'Pemeriksaan Bayi',      'Rina'],
            ['2026-09-18', 'BK-0112', 'Rina Wulandari',  'USG',                   'Rina'],
        ];

        $patients = [];
        $i = 0;
        foreach ($rows as [$date, $code, $name, $service, $bidan]) {
            $i++;
            $patients[$name] ??= User::firstOrCreate(
                ['email' => 'demo' . (count($patients) + 1) . '@klinik.test'],
                ['name' => $name, 'phone' => '0813000000' . str_pad(count($patients) + 1, 2, '0', STR_PAD_LEFT), 'password' => 'ChangeMe!2026', 'role' => 'patient',
                  'nik' => '32730155019500' . str_pad(10 + count($patients), 2, '0', STR_PAD_LEFT), 'birth_date' => '1992-03-04', 'address' => 'Jl. Contoh No. ' . $i . ', Bandung']
            );

            Booking::firstOrCreate(['code' => $code], [
                'user_id' => $patients[$name]->id, 'service_id' => $svc[$service], 'practitioner_id' => $bd[$bidan],
                'booking_date' => $date, 'booking_time' => sprintf('%02d:00:00', 8 + ($i % 7)), 'status' => 'done',
            ]);
        }
    }
}
