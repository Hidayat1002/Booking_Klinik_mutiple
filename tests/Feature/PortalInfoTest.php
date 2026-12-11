<?php

namespace Tests\Feature;

use App\Models\{Clinic, Plan, Practitioner, Schedule, Service, User};
use App\Support\Tenant;
use Database\Seeders\{DatabaseSeeder, KlinikContohSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalInfoTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $a;
    private Clinic $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->a = Tenant::clinic();
        $this->b = Clinic::create([
            'name' => 'Klinik Bunda Baik', 'slug' => 'klinik-bunda-baik',
            'plan_id' => Plan::where('slug', 'basic')->value('id'), 'status' => 'active',
        ]);
        Tenant::set($this->a);
    }

    private function in(Clinic $c, callable $fn)
    {
        $prev = Tenant::clinic();
        Tenant::set($c);
        try {
            return $fn();
        } finally {
            Tenant::set($prev);
        }
    }

    public function test_portal_menampilkan_bidan_dan_layanan_klinik_itu_saja(): void
    {
        $this->in($this->b, function () {
            $p = Practitioner::create(['name' => 'Wulan', 'title' => 'Bd.']);
            Service::create(['name' => 'Layanan Khusus B', 'price' => 99000, 'duration_minutes' => 10]);
            Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
            Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
            Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => 3, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
        });

        $this->get($this->a->url . '/portal')->assertOk()
            ->assertSee('Bidan kami')->assertSee('Bd. Rina')->assertSee('Bd. Maya')
            ->assertSee('Pemeriksaan Kehamilan')->assertSee('Senin–Jumat · 08:00–16:00')->assertSee('Sabtu · 08:00–12:00')
            ->assertDontSee('Wulan')->assertDontSee('Layanan Khusus B');

        $this->get($this->b->url . '/portal')->assertOk()
            ->assertSee('Bd. Wulan')->assertSee('Layanan Khusus B')->assertSee('Rp99.000')
            ->assertSee('Senin–Rabu · 09:00–12:00')
            ->assertDontSee('Bd. Rina')->assertDontSee('Pemeriksaan Kehamilan');
    }

    public function test_portal_klinik_tanpa_data_tidak_error(): void
    {
        $this->get($this->b->url . '/portal')->assertOk()
            ->assertSee('Data bidan belum ditambahkan')->assertSee('Daftar layanan belum ditambahkan')
            ->assertSee('Klinik Bunda Baik memakai TemuBunda');
    }

    public function test_teks_tentang_klinik_tampil_dan_aman_dari_html(): void
    {
        $this->b->update(['about' => "Baris satu\n<script>alert(1)</script>"]);

        $r = $this->get($this->b->url . '/portal')->assertOk()->assertSee('Baris satu');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $r->getContent());
        $this->assertStringContainsString('&lt;script&gt;', $r->getContent());
    }

    public function test_super_admin_tetap_melihat_portal_tetapi_akun_klinik_dialihkan(): void
    {
        $sa = new User(['name' => 'SA', 'email' => 'sa@x.test', 'phone' => '081200000098', 'password' => 'rahasia123', 'role' => 'superadmin']);
        $sa->save();

        $this->actingAs($sa)->get($this->a->url . '/portal')->assertOk()->assertSee('Masuk sebagai siapa?');

        auth()->logout();
        $owner = User::where('email', 'owner@klinik.test')->first();
        $this->actingAs($owner)->get($this->a->url . '/portal')->assertRedirect();
    }

    public function test_seeder_klinik_contoh_membuat_tiga_klinik_dan_aman_diulang(): void
    {
        $this->seed(KlinikContohSeeder::class);
        $snap = fn () => [
            Clinic::count(),
            Practitioner::withoutGlobalScopes()->count(),
            Service::withoutGlobalScopes()->count(),
            Schedule::withoutGlobalScopes()->count(),
            User::withoutGlobalScopes()->count(),
        ];
        $first = $snap();

        $this->seed(KlinikContohSeeder::class); // jalankan lagi: tidak boleh ada data ganda
        $this->assertSame($first, $snap());

        foreach (['klinik-bunda-sehat', 'klinik-anak-sehat', 'klinik-ibu-sejahtera'] as $slug) {
            $c = Clinic::where('slug', $slug)->firstOrFail();
            $this->assertNotEmpty($c->about);
            $this->get($c->url . '/portal')->assertOk()->assertSee('Bidan kami')->assertSee($c->name);
            foreach (['owner', 'staff', 'patient'] as $role) {
                $this->assertSame(1, User::withoutGlobalScopes()->where('clinic_id', $c->id)->where('role', $role)->count());
            }
        }
        // klinik kedua tidak melihat bidan klinik ketiga
        $this->get(Clinic::where('slug', 'klinik-anak-sehat')->first()->url . '/portal')->assertDontSee('Lestari');
    }

    public function test_seeder_tidak_menambah_akun_paralel_di_klinik_yang_sudah_punya_akun_demo(): void
    {
        $before = User::withoutGlobalScopes()->where('clinic_id', $this->a->id)->count();
        $this->a->update(['slug' => 'klinik-bunda-sehat', 'name' => 'Klinik Bunda Sehat']);

        $this->seed(KlinikContohSeeder::class);

        $this->assertSame($before, User::withoutGlobalScopes()->where('clinic_id', $this->a->id)->count());
        $this->assertSame(1, User::withoutGlobalScopes()->where('clinic_id', $this->a->id)->where('role', 'owner')->count());
    }

    // ---------- Halaman depan klinik untuk tamu (perkenalan sebelum masuk) ----------

    public function test_halaman_depan_tamu_memperkenalkan_klinik_itu_sendiri(): void
    {
        $this->a->update(['city' => 'Jakarta Selatan', 'phone' => '021-5550101', 'about' => 'Klinik A fokus kehamilan.']);
        $this->b->update(['city' => 'Depok', 'about' => 'Klinik B fokus bayi dan anak.']);
        $this->in($this->b, fn () => Practitioner::create(['name' => 'Wulan', 'title' => 'Bd.']));

        $this->get($this->a->url)->assertOk()
            ->assertSee('Selamat datang di')->assertSee('Jakarta Selatan')
            ->assertSee('Tentang ' . $this->a->name)->assertSee('Klinik A fokus kehamilan.')
            ->assertSee('021-5550101')->assertSee('Bidan kami')->assertSee('Bd. Rina')
            ->assertDontSee('Klinik B fokus bayi dan anak.')->assertDontSee('Wulan')
            // isi lama tetap ada
            ->assertSee('Jadwal Teratur, Klinik Lebih Ringan.')->assertSee('images/poster-fitur.jpg', false);

        $this->get($this->b->url)->assertOk()
            ->assertSee('Klinik Bunda Baik')->assertSee('Depok')
            ->assertSee('Klinik B fokus bayi dan anak.')->assertSee('Bd. Wulan')
            ->assertDontSee('Klinik A fokus kehamilan.')->assertDontSee('Bd. Rina');
    }

    public function test_halaman_depan_klinik_tanpa_bidan_dan_tanpa_about_tidak_error(): void
    {
        $this->get($this->b->url)->assertOk()
            ->assertSee('Klinik Bunda Baik memakai TemuBunda')->assertDontSee('Bidan kami');
    }

    public function test_about_di_halaman_depan_aman_dari_html(): void
    {
        $this->b->update(['about' => '<script>alert(1)</script>']);

        $html = $this->get($this->b->url)->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
