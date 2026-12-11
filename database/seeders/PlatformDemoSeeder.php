<?php

namespace Database\Seeders;

use App\Models\{Clinic, Plan, Subscription, User};
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data CONTOH untuk demo dashboard platform (pitch deck / investor).
 * Jalankan manual: php artisan db:seed --class=PlatformDemoSeeder
 */
class PlatformDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        Tenant::set(null);

        $plans = Plan::pluck('id', 'slug');
        $pass  = Hash::make(env('SEED_PASSWORD', 'ChangeMe!2026'));

        // nama, slug, kota, paket, status, hari sampai berakhir, jumlah bulan sudah berlangganan
        foreach ([
            ['Klinik Bunda Sehat', 'klinik-bunda-sehat', 'Jakarta Selatan', 'professional', 'active', 40, 5],
            ['Bidan Kasih Ibu',    'bidan-kasih-ibu',    'Depok',           'basic',        'active', 20, 4],
            ['Klinik Melati',      'klinik-melati',      'Bekasi',          'enterprise',   'active', 130, 3],
            ['PMB Siti Aminah',    'pmb-siti-aminah',    'Bogor',           'basic',        'active', 3, 2],
        ] as [$name, $slug, $city, $plan, $status, $daysLeft, $months]) {
            $clinic = Clinic::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'city' => $city, 'plan_id' => $plans[$plan], 'status' => $status,
                'expires_at' => today()->addDays($daysLeft),
            ]);
            if ($clinic->wasRecentlyCreated) {
                $o = new User(['name' => 'Owner ' . $name, 'email' => "owner@{$slug}.test", 'phone' => '0812' . random_int(10000000, 99999999), 'password' => $pass, 'role' => 'owner', 'employee_id' => 'OWN-' . $clinic->id]);
                $o->clinic_id = $clinic->id;
                $o->save();

                $price = (int) Plan::find($plans[$plan])->price;
                for ($i = $months; $i >= 1; $i--) {
                    $start = today()->startOfMonth()->subMonths($i - 1);
                    Subscription::create([
                        'invoice_no' => Subscription::nextInvoiceNo() . "-{$clinic->id}", 'clinic_id' => $clinic->id, 'plan_id' => $plans[$plan],
                        'months' => 1, 'amount' => $price, 'period_start' => $start, 'period_end' => $start->copy()->addMonth(),
                        'status' => 'paid', 'paid_at' => $start->copy()->addDays(2),
                    ]);
                }
            }
        }
    }
}
