<?php

namespace Tests\Feature;

use App\Models\{Booking, Clinic, Plan, Practitioner, ReminderRule, Service, Subscription, User};
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiClinicTest extends TestCase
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
    }

    /** Jalankan blok kode seolah-olah klinik $c yang aktif */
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

    private function makeBookingIn(Clinic $c): Booking
    {
        return $this->in($c, function () {
            $u = new User(['name' => 'Pasien B', 'email' => 'pasien-b@x.test', 'phone' => '081399990001', 'password' => 'rahasia123', 'role' => 'patient']);
            $u->save();
            $p = Practitioner::create(['name' => 'Bidan B', 'title' => 'Bd.']);
            $s = Service::create(['name' => 'Layanan Rahasia B', 'price' => 1000, 'duration_minutes' => 10]);

            return Booking::create([
                'code' => 'BK-BBBBBB', 'user_id' => $u->id, 'service_id' => $s->id, 'practitioner_id' => $p->id,
                'booking_date' => today()->addDays(3)->toDateString(), 'booking_time' => '10:00', 'status' => 'confirmed',
            ]);
        });
    }

    public function test_clinic_id_terisi_otomatis_dan_data_demo_milik_klinik_a(): void
    {
        $this->assertSame($this->a->id, Service::first()->clinic_id);
        $this->assertSame(0, Service::withoutGlobalScopes()->whereNull('clinic_id')->count());

        $svc = $this->in($this->b, fn() => Service::create(['name' => 'USG B', 'price' => 1, 'duration_minutes' => 5]));
        $this->assertSame($this->b->id, $svc->clinic_id);
    }

    public function test_data_klinik_lain_tidak_terlihat_dan_tidak_bisa_diakses_lewat_id(): void
    {
        $b = $this->makeBookingIn($this->b);

        // Klinik B melihat datanya sendiri, klinik A tidak melihatnya
        $this->assertSame(1, $this->in($this->b, fn() => Service::where('name', 'Layanan Rahasia B')->count()));
        $this->assertSame(0, Service::where('name', 'Layanan Rahasia B')->count());

        $owner = User::where('email', 'owner@klinik.test')->first();
        $this->actingAs($owner)->get('/admin/layanan')->assertOk()->assertDontSee('Layanan Rahasia B');
        $this->actingAs($owner)->get("/admin/booking/{$b->id}/edit")->assertNotFound();
        $this->actingAs($owner)->delete("/admin/booking/{$b->id}")->assertNotFound();
        $this->assertNotNull(Booking::withoutGlobalScopes()->find($b->id)); // tidak terhapus
    }

    public function test_pasien_klinik_a_tidak_dikenali_di_klinik_b(): void
    {
        $pasien = User::where('email', 'pasien@klinik.test')->first();
        $provider = auth()->guard('web')->getProvider();

        $this->assertNotNull($provider->retrieveById($pasien->id));
        $this->in($this->b, fn() => $this->assertNull($provider->retrieveById($pasien->id)));
    }

    public function test_email_hp_dan_nik_yang_sama_boleh_terdaftar_di_dua_klinik(): void
    {
        $this->post(url('/klinik-bunda-baik/daftar'), [
            'name' => 'Rina Putri', 'email' => 'pasien@klinik.test', 'phone' => '081211111111', 'password' => 'rahasia123',
            'nik' => '3273015501950001', 'birth_date' => '1995-01-15', 'address' => 'Jl. Melati No. 12, Bandung',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, User::withoutGlobalScopes()->where('email', 'pasien@klinik.test')->count());
        // ...tetapi tetap tidak boleh ganda di klinik yang sama
        auth()->logout();
        $this->post(url('/klinik-bunda-baik/daftar'), [
            'name' => 'Dobel', 'email' => 'pasien@klinik.test', 'phone' => '081211111111', 'password' => 'rahasia123',
            'nik' => '3273015501950001', 'birth_date' => '1995-01-15', 'address' => 'Jl. Melati No. 12, Bandung',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_hanya_menemukan_akun_di_klinik_itu(): void
    {
        $this->post(url('/klinik-bunda-baik/masuk'), ['login' => 'pasien@klinik.test', 'password' => env('SEED_PASSWORD', 'ChangeMe!2026')])
            ->assertSessionHasErrors('login'); // akun ini hanya ada di klinik demo
    }

    public function test_klinik_kadaluarsa_atau_ditangguhkan_tidak_bisa_dibuka(): void
    {
        $this->get(url('/klinik-bunda-baik'))->assertOk();

        $this->b->update(['expires_at' => today()->subDay()]);
        $this->get(url('/klinik-bunda-baik'))->assertForbidden()->assertSee('berakhir');

        $this->b->update(['expires_at' => today()->addDay(), 'status' => 'suspended']);
        $this->get(url('/klinik-bunda-baik'))->assertForbidden()->assertSee('dinonaktifkan');

        $this->get(url('/klinik-tidak-ada'))->assertNotFound();
        $this->get('/klinik-demo')->assertOk(); // klinik lain tidak terpengaruh
    }

    public function test_klinik_baru_punya_aturan_pengingat_bawaan_sendiri(): void
    {
        $this->assertSame(2, ReminderRule::withoutGlobalScopes()->where('clinic_id', $this->b->id)->count());
        $this->assertSame(2, ReminderRule::count()); // klinik A: hanya miliknya
    }

    public function test_batas_bidan_mengikuti_paket(): void
    {
        $this->assertTrue($this->b->canAddPractitioner());
        $this->in($this->b, function () {
            Practitioner::create(['name' => 'B1', 'title' => 'Bd.']);
            Practitioner::create(['name' => 'B2', 'title' => 'Bd.']);
        });
        $this->assertFalse($this->b->fresh()->canAddPractitioner());          // Basic = 2 bidan
        $this->assertTrue($this->a->fresh()->canAddPractitioner());           // Professional = 5 bidan

        $this->in($this->b, function () {
            $owner = new User(['name' => 'Owner B', 'email' => 'owner-b@x.test', 'phone' => '081377770001', 'password' => 'rahasia123', 'role' => 'owner', 'employee_id' => 'OWN-B1']);
            $owner->save();
            $this->actingAs($owner)->post(url('/klinik-bunda-baik/admin/petugas'), [
                'role' => 'midwife', 'name' => 'Bidan Ketiga', 'employee_id' => 'BDN-B3', 'phone' => '081377770002', 'email' => 'b3@x.test', 'password' => 'rahasia123',
            ])->assertSessionHasErrors('role');
        });
    }

    public function test_whatsapp_hanya_untuk_paket_yang_menyertakannya(): void
    {
        $this->assertTrue($this->a->fresh()->whatsappEnabled());   // Professional
        $this->assertFalse($this->b->fresh()->whatsappEnabled());  // Basic
    }

    // ================= Platform =================

    private function superadmin(): User
    {
        return User::withoutGlobalScopes()->where('role', 'superadmin')->firstOrFail();
    }

    public function test_platform_hanya_untuk_super_admin(): void
    {
        $this->get('/platform')->assertRedirect(route('platform.login'));
        $this->get('/platform/masuk')->assertOk()->assertSee('Super Admin');
        $this->actingAs(User::where('email', 'owner@klinik.test')->first())->get('/platform')->assertRedirect(route('platform.login'));
    }

    public function test_super_admin_bisa_login_dan_semua_halaman_platform_tampil(): void
    {
        $this->post('/platform/masuk', ['email' => 'superadmin@temubunda.test', 'password' => env('SEED_PASSWORD', 'ChangeMe!2026')])
            ->assertRedirect(route('platform.dashboard'));

        $this->actingAs($this->superadmin());
        $this->get('/platform')->assertOk()->assertSee('Klinik pelanggan')->assertSee('Semua klinik')->assertSee('Klinik Bunda Baik')->assertSee('Buka klinik');
        foreach (['/platform/klinik', '/platform/klinik/tambah', "/platform/klinik/{$this->b->id}/edit", '/platform/paket', '/platform/pembayaran'] as $url) {
            $this->get($url)->assertOk();
        }
        // Alamat utama sekarang langsung ke dashboard platform untuk Super Admin
        $this->get(url('/'))->assertRedirect(route('platform.dashboard'));
    }

    public function test_super_admin_membuat_klinik_beserta_owner(): void
    {
        $this->actingAs($this->superadmin());
        $plan = Plan::where('slug', 'basic')->first();

        $this->post('/platform/klinik', [
            'name' => 'Klinik Anak Sehat', 'slug' => 'klinik-anak-sehat', 'city' => 'Jakarta', 'plan_id' => $plan->id, 'status' => 'trial',
            'expires_at' => today()->addDays(14)->toDateString(), 'open_time' => '08:00', 'close_time' => '20:00',
            'owner_name' => 'Bu Owner', 'owner_email' => 'owner@anaksehat.test', 'owner_phone' => '081355551234', 'owner_password' => 'rahasia123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('platform.clinics'));

        $clinic = Clinic::where('slug', 'klinik-anak-sehat')->firstOrFail();
        $owner = User::withoutGlobalScopes()->where('email', 'owner@anaksehat.test')->firstOrFail();
        $this->assertSame($clinic->id, $owner->clinic_id);
        $this->assertSame('owner', $owner->role);
        $this->assertTrue($owner->needsProfile()); // owner melengkapi NIK Karyawan sendiri saat login pertama
        $this->assertSame(2, ReminderRule::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());

        // alamat sudah hidup, dan jam buka klinik ikut pengaturan klinik
        $this->get(url('/klinik-anak-sehat'))->assertOk();
        $this->assertSame('20:00', config('clinic.close'));
    }

    public function test_slug_dilindungi_dan_harus_unik(): void
    {
        $this->actingAs($this->superadmin());
        $base = ['name' => 'X', 'plan_id' => Plan::first()->id, 'status' => 'trial', 'open_time' => '08:00', 'close_time' => '20:00',
            'owner_name' => 'O', 'owner_email' => 'o@x.test', 'owner_phone' => '081355551234', 'owner_employee_id' => 'own-001', 'owner_password' => 'rahasia123'];

        foreach (['platform', 'Admin Baru', 'klinik-demo'] as $slug) {
            $this->post('/platform/klinik', $base + ['slug' => $slug])->assertSessionHasErrors('slug');
        }
    }

    public function test_catat_pembayaran_memperpanjang_masa_aktif(): void
    {
        $this->actingAs($this->superadmin());
        $this->b->update(['expires_at' => today()->subDays(5), 'status' => 'active']);
        $pro = Plan::where('slug', 'professional')->first();

        $this->post('/platform/pembayaran', ['clinic_id' => $this->b->id, 'plan_id' => $pro->id, 'months' => 3])->assertSessionHasNoErrors();

        $b = $this->b->fresh();
        $this->assertSame($pro->id, $b->plan_id);                                   // upgrade paket ikut tercatat
        $this->assertTrue($b->expires_at->isSameDay(today()->addMonthsNoOverflow(3))); // sudah lewat -> hitung dari hari ini
        $this->assertSame(3 * $pro->price, (int) Subscription::first()->amount);
        $this->assertTrue($b->isOperational());

        // bayar lagi sebelum habis -> menyambung dari tanggal berakhir, bukan dari hari ini
        $this->post('/platform/pembayaran', ['clinic_id' => $this->b->id, 'plan_id' => $pro->id, 'months' => 1]);
        $this->assertTrue($b->fresh()->expires_at->isSameDay(today()->addMonthsNoOverflow(3)->addMonthsNoOverflow(1)));
        $this->assertSame(2, Subscription::count());
    }

    public function test_edit_klinik_boleh_ganti_slug_tapi_tidak_boleh_bentrok(): void
    {
        $this->actingAs($this->superadmin());
        $base = ['name' => 'Klinik Bunda Baik', 'plan_id' => $this->b->plan_id, 'status' => 'active', 'open_time' => '08:00', 'close_time' => '21:00'];

        $this->put("/platform/klinik/{$this->b->id}", $base + ['slug' => 'klinik-bunda-baik'])->assertSessionHasNoErrors();   // slug sendiri tidak dianggap bentrok
        $this->put("/platform/klinik/{$this->b->id}", $base + ['slug' => 'klinik-demo'])->assertSessionHasErrors('slug');
        $this->put("/platform/klinik/{$this->b->id}", $base + ['slug' => 'bunda-baik'])->assertSessionHasNoErrors();
        $this->assertSame('bunda-baik', $this->b->fresh()->slug);
    }

    public function test_tangguhkan_dan_aktifkan_klinik(): void
    {
        $this->actingAs($this->superadmin());
        $this->post("/platform/klinik/{$this->b->id}/tangguhkan");
        $this->assertSame('suspended', $this->b->fresh()->status);
        $this->post("/platform/klinik/{$this->b->id}/tangguhkan");
        $this->assertSame('active', $this->b->fresh()->status);
    }

    public function test_perintah_pengingat_diproses_per_klinik(): void
    {
        $this->artisan('bookings:send-reminders')->assertSuccessful();
        $this->assertSame($this->a->id, Tenant::id()); // tenant sebelumnya dipulihkan
    }

    public function test_log_error_tercatat_dengan_konteks_dan_terbaca_di_platform(): void
    {
        $file = storage_path('logs/errors-' . now()->format('Y-m-d') . '.log');
        @unlink($file);

        \Illuminate\Support\Facades\Log::channel('errors')->error('Percobaan bug uji', ['clinic' => 'klinik-demo', 'user_id' => 7, 'role' => 'staff', 'method' => 'POST', 'url' => 'http://x.test/klinik-demo/admin']);

        $this->actingAs($this->superadmin());
        $this->get('/platform/log')->assertOk()->assertSee('Percobaan bug uji')->assertSee('/klinik-demo', false)->assertSee('user #7');
        @unlink($file);
    }

    public function test_klinik_libur_hari_minggu_tidak_punya_slot_dan_jam_kerja_sendiri(): void
    {
        $this->actingAs($this->superadmin());
        $plan = Plan::where('slug', 'basic')->first();

        $this->post('/platform/klinik', [
            'name' => 'Klinik Anak Sehat', 'slug' => 'klinik-anak-sehat', 'plan_id' => $plan->id, 'status' => 'active',
            'open_time' => '08:00', 'close_time' => '20:00', 'closed_days' => [7],
            'owner_name' => 'Bu Owner', 'owner_email' => 'owner@anaksehat.test', 'owner_phone' => '081355551234', 'owner_employee_id' => 'own-001', 'owner_password' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $c = Clinic::where('slug', 'klinik-anak-sehat')->first();
        $this->assertSame('7', $c->closed_days);
        $a = $this->a->fresh();
        $this->assertSame('08:00', $a->open_time);   // klinik pertama tetap 08.00 - 21.00, tanpa hari libur
        $this->assertSame('21:00', $a->close_time);
        $this->assertNull($a->closed_days);

        $minggu = today()->next(\Carbon\Carbon::SUNDAY)->toDateString();
        $senin  = today()->next(\Carbon\Carbon::MONDAY)->toDateString();

        // di klinik baru: hari Minggu tidak punya slot walau ada jadwal praktik; hari Senin normal
        $this->in($c, function () use ($minggu, $senin) {
            $p = Practitioner::create(['name' => 'Bidan C', 'title' => 'Bd.']);
            foreach ([1, 7] as $dow) {
                \App\Models\Schedule::create(['practitioner_id' => $p->id, 'day_of_week' => $dow, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
            }
            $this->assertSame([], \App\Http\Controllers\BookingController::slots($minggu));
            $this->assertNotEmpty(\App\Http\Controllers\BookingController::slots($senin));
            $this->assertSame('Minggu', \App\Support\ClinicHours::closedDaysLabel());
            $this->assertSame('20:00', \App\Support\ClinicHours::close());
        });

        // klinik pertama: hari Minggu tidak dianggap libur
        $this->in($this->a, fn() => $this->assertSame('', \App\Support\ClinicHours::closedDaysLabel()));
    }

    public function test_tidak_bisa_menambah_jadwal_praktik_di_hari_libur_klinik(): void
    {
        $this->b->update(['closed_days' => '7']);
        $owner = $this->in($this->b, function () {
            $o = new User(['name' => 'Owner B', 'email' => 'owner-b@x.test', 'phone' => '081377770001', 'password' => 'rahasia123', 'role' => 'owner', 'employee_id' => 'OWN-B1']);
            $o->save();
            return $o;
        });
        $pid = $this->in($this->b, fn() => Practitioner::create(['name' => 'B1', 'title' => 'Bd.'])->id);

        Tenant::set($this->b);
        $this->actingAs($owner)->post(url('/klinik-bunda-baik/admin/jadwal-pelayanan/praktik'), [
            'practitioner_id' => $pid, 'days' => [7], 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 30, 'quota_per_slot' => 1,
        ])->assertSessionHasErrors('days.0');
    }

    public function test_tambah_klinik_cepat_cukup_nama_dan_langsung_tampil_di_halaman_depan(): void
    {
        $this->actingAs($this->superadmin());

        $this->post('/platform/klinik', ['name' => 'Klinik Mawar Indah'])->assertSessionHasNoErrors();
        $c = Clinic::where('name', 'Klinik Mawar Indah')->firstOrFail();

        $this->assertSame('klinik-mawar-indah', $c->slug);          // slug otomatis dari nama
        $this->assertSame('trial', $c->status);                     // masa uji coba 14 hari
        $this->assertTrue($c->expires_at->isSameDay(today()->addDays(14)));
        $this->assertSame('08:00', $c->open_time);
        $this->assertSame('21:00', $c->close_time);
        $this->assertNull($c->closed_days);
        $this->assertSame('basic', Plan::find($c->plan_id)->slug); // paket termurah
        $this->assertSame(2, ReminderRule::withoutGlobalScopes()->where('clinic_id', $c->id)->count());
        $this->assertSame(0, User::withoutGlobalScopes()->where('clinic_id', $c->id)->count()); // owner opsional

        // otomatis muncul di dashboard platform dan halaman klinik bisa dibuka
        $this->get('/platform')->assertOk()->assertSee('Klinik Mawar Indah');
        $this->get(url('/klinik-mawar-indah'))->assertOk();

        // nama yang sama -> slug otomatis diberi nomor
        $this->post('/platform/klinik', ['name' => 'Klinik Mawar Indah'])->assertSessionHasNoErrors();
        $this->assertTrue(Clinic::where('slug', 'klinik-mawar-indah-2')->exists());
    }

    public function test_tambah_klinik_cepat_dengan_owner_menghasilkan_sandi_otomatis(): void
    {
        $this->actingAs($this->superadmin());

        $this->post('/platform/klinik', ['name' => 'Klinik Dahlia', 'owner_email' => 'owner@dahlia.test'])->assertSessionHasErrors('owner_name'); // nama wajib bila email diisi

        $r = $this->post('/platform/klinik', ['name' => 'Klinik Dahlia', 'owner_email' => 'owner@dahlia.test', 'owner_name' => 'Bu Dahlia']);
        $r->assertSessionHasNoErrors()->assertSessionHas('ok', fn($m) => str_contains($m, 'sandi awal:'));

        $owner = User::withoutGlobalScopes()->where('email', 'owner@dahlia.test')->firstOrFail();
        $this->assertSame('owner', $owner->role);
        $this->assertSame(Clinic::where('slug', 'klinik-dahlia')->value('id'), $owner->clinic_id);
        $this->assertTrue($owner->needsProfile()); // HP & NIK Karyawan dilengkapi saat login pertama
    }

    // ================= Alur: Super Admin -> klinik -> peran =================
    public function test_alamat_utama_mengarah_ke_login_super_admin_bila_belum_masuk(): void
    {
        $this->get(url('/'))->assertRedirect(route('platform.login'));
    }

    public function test_super_admin_membuka_klinik_lalu_melihat_portal_peran(): void
    {
        $this->actingAs($this->superadmin());

        $this->get("/platform/klinik/{$this->b->id}/buka")->assertOk()
            ->assertSee('Masuk sebagai siapa?')->assertSee('Admin klinik')->assertSee('Petugas atau bidan');

        $this->get($this->b->url . '/portal')->assertOk()
            ->assertSee('Klinik Bunda Baik')
            ->assertSee('Admin klinik')
            ->assertSee('Petugas atau bidan')
            ->assertSee('Pasien');
    }

    public function test_pintu_masuk_menolak_akun_dengan_peran_tidak_cocok(): void
    {
        $url = '/' . $this->clinicSlug . '/masuk';

        // pasien mencoba lewat pintu Admin -> ditolak
        $this->post($url, ['login' => 'pasien@klinik.test', 'password' => env('SEED_PASSWORD', 'ChangeMe!2026'), 'sebagai' => 'admin'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();

        // pasien lewat pintu Pasien -> berhasil
        $this->post($url, ['login' => 'pasien@klinik.test', 'password' => env('SEED_PASSWORD', 'ChangeMe!2026'), 'sebagai' => 'pasien'])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_akun_klinik_yang_masih_login_tidak_membuat_loop_redirect(): void
    {
        $owner = User::where('email', 'owner@klinik.test')->first();
        $this->actingAs($owner);

        // "/" -> kembali ke klinik sendiri (bukan ke /platform/masuk yang memantul balik ke "/")
        $this->get(url('/'))->assertRedirect($this->a->url);
        // form login Super Admin tetap bisa dibuka, supaya bisa ganti akun
        $this->get('/platform/masuk')->assertOk()->assertSee('Super Admin');
    }
}
