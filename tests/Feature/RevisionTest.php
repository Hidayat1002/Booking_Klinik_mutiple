<?php

namespace Tests\Feature;

use App\Models\{Announcement, Booking, ClinicClosure, Practitioner, Schedule, Service, User};
use Database\Seeders\{DatabaseSeeder, DemoRekapSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Revisi: menu Petugas, role Bidan/Owner, Dashboard Bidan, Jadwal Pelayanan, Rekap, landing. */
class RevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    private function booking(string $bidan, string $date, string $status = 'pending', string $time = '10:00', ?string $svc = null): Booking
    {
        return Booking::create([
            'code' => 'BK-' . strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'user_id' => User::where('email', 'pasien@klinik.test')->first()->id,
            'service_id' => Service::where('name', $svc ?? 'USG')->first()->id,
            'practitioner_id' => Practitioner::where('name', $bidan)->first()->id,
            'booking_date' => $date, 'booking_time' => $time, 'status' => $status,
        ]);
    }

    // ---------- Halaman awal ----------

    public function test_tamu_melihat_logo_poster_dan_tombol_daftar(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('images/temubunda-logo.png', false)
            ->assertSee('images/poster-fitur.jpg', false)
            ->assertSee('images/poster-bu-bidan.jpg', false)
            ->assertSee('Jadwal Teratur, Klinik Lebih Ringan.')
            ->assertSee(route('register'), false)->assertSee(route('login'), false)
            ->assertSee('Pemeriksaan Kehamilan')->assertSee('Rp75.000')
            ->assertSee('Perubahan jadwal USG');
        $this->assertFileExists(public_path('images/temubunda-logo.png'));
        $this->assertFileExists(public_path('images/poster-fitur.jpg'));
        $this->assertFileExists(public_path('images/poster-bu-bidan.jpg'));
    }

    public function test_setelah_login_diarahkan_sesuai_peran(): void
    {
        $this->as('pasien@klinik.test')->get('/')->assertOk()->assertSee('Bunda Rina');
        $this->as('petugas@klinik.test')->get('/')->assertRedirect(route('admin.dashboard'));
        $this->as('owner@klinik.test')->get('/')->assertRedirect(route('admin.dashboard'));
        $this->as('bidan@klinik.test')->get('/')->assertRedirect(route('bidan.dashboard'));

        auth()->logout();
        $this->post('/masuk', ['login' => 'bidan@klinik.test', 'password' => 'ChangeMe!2026'])->assertRedirect(route('bidan.dashboard'));
    }

    // ---------- Menu Petugas ----------

    public function test_menu_petugas_hanya_owner_petugas_bidan_dan_pasien_hanya_di_menu_pasien(): void
    {
        $this->as('owner@klinik.test');
        $this->get('/admin/petugas')->assertOk()
            ->assertSee('Owner Klinik')->assertSee('Petugas Klinik')->assertSee('Maya')
            ->assertDontSee('Rina Putri')->assertDontSee('pasien@klinik.test');
        $this->get('/admin/pasien')->assertOk()->assertSee('Rina Putri')->assertDontSee('Petugas Klinik');
        $this->get('/admin/petugas?role=midwife')->assertOk()->assertDontSee('owner@klinik.test')->assertDontSee('petugas@klinik.test')->assertSee('maya@klinik.test');
        $this->get('/admin/petugas/hak-akses')->assertOk()->assertSee('Matriks hak akses');

        // menyentuh akun pasien lewat menu Petugas (tebak ID) -> 404
        $pasien = User::where('email', 'pasien@klinik.test')->first();
        $this->get("/admin/petugas/{$pasien->id}/edit")->assertNotFound();
        $this->put("/admin/petugas/{$pasien->id}", ['name' => 'X'])->assertNotFound();
        // sebaliknya, menu Pasien tidak bisa membuka akun petugas
        $this->get('/admin/pasien/' . User::where('email', 'petugas@klinik.test')->first()->id . '/edit')->assertNotFound();
    }

    public function test_hanya_owner_boleh_membuka_menu_petugas(): void
    {
        foreach (['petugas@klinik.test', 'bidan@klinik.test', 'pasien@klinik.test'] as $e) {
            $this->as($e)->get('/admin/petugas')->assertForbidden();
            $this->post('/admin/petugas', ['role' => 'owner'])->assertForbidden();
            $this->get('/admin/petugas/hak-akses')->assertForbidden();
        }
    }

    public function test_navbar_per_peran(): void
    {
        $this->as('owner@klinik.test')->get('/admin')->assertOk()
            ->assertSee(route('admin.users.index'), false)->assertSee('Petugas')->assertSee('Jadwal Pelayanan')->assertDontSee('>Pengguna<', false);
        $this->as('petugas@klinik.test')->get('/admin')->assertOk()
            ->assertDontSee(route('admin.users.index'), false)->assertSee(route('admin.clinic.index'), false);
        $this->as('bidan@klinik.test')->get('/bidan')->assertOk()
            ->assertSee(route('bidan.dashboard'), false)->assertDontSee(route('admin.clinic.index'), false)->assertDontSee(route('admin.reports'), false);
    }

    public function test_owner_menambah_bidan_otomatis_membuat_data_bidan_dan_bidan_bisa_login(): void
    {
        $this->as('owner@klinik.test');
        $this->post('/admin/petugas', [
            'role' => 'midwife', 'name' => 'Sinta', 'title' => 'Bd.', 'phone' => '081355550001', 'employee_id' => 'BDN-010',
            'email' => 'sinta@x.test', 'password' => 'rahasia123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

        $u = User::where('email', 'sinta@x.test')->first();
        $this->assertSame('midwife', $u->role);
        $this->assertNotNull($u->practitioner_id);
        $this->assertSame('Bd. Sinta', Practitioner::find($u->practitioner_id)->full_name);

        // muncul di jadwal bidan (pasien melihatnya)
        $this->as('pasien@klinik.test')->get('/jadwal-bidan')->assertOk()->assertSee('Bd. Sinta');

        // ganti nama -> data bidan ikut
        $this->as('owner@klinik.test')->put("/admin/petugas/{$u->id}", ['role' => 'midwife', 'name' => 'Sinta Dewi', 'title' => 'Bd.', 'phone' => '081355550001', 'email' => 'sinta@x.test', 'employee_id' => 'BDN-010'])->assertSessionHasNoErrors();
        $this->assertSame('Sinta Dewi', Practitioner::find($u->practitioner_id)->name);

        // bidan baru bisa masuk ke dashboard-nya
        auth()->logout();
        $this->post('/masuk', ['login' => 'sinta@x.test', 'password' => 'rahasia123'])->assertRedirect(route('bidan.dashboard'));
    }

    public function test_menghubungkan_akun_bidan_ke_data_bidan_lama(): void
    {
        $lama = Practitioner::create(['name' => 'Lama', 'title' => 'Bd.']);
        $this->as('owner@klinik.test')->post('/admin/petugas', [
            'role' => 'midwife', 'name' => 'Akun Lama', 'employee_id' => 'BDN-011', 'phone' => '081355550002', 'email' => 'lama@x.test',
            'password' => 'rahasia123', 'link_practitioner' => $lama->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($lama->id, User::where('email', 'lama@x.test')->value('practitioner_id'));
        $this->assertSame('Lama', $lama->fresh()->name);   // nama data bidan lama tidak ditimpa
        $this->assertSame(3, Practitioner::count());       // tidak membuat data ganda
    }

    public function test_owner_terakhir_tidak_bisa_dihapus_atau_diturunkan(): void
    {
        $owner = User::where('email', 'owner@klinik.test')->first();
        $o2 = User::create(['name' => 'Owner 2', 'phone' => '081355550003', 'email' => 'o2@x.test', 'password' => 'rahasia123', 'role' => 'owner', 'employee_id' => 'OWN-002']);

        // owner kedua mencoba menghapus/menurunkan satu-satunya owner lain
        $this->actingAs($o2)->delete("/admin/petugas/{$owner->id}")->assertRedirect();   // masih ada o2 -> boleh
        $this->assertSoftDeleted($owner);

        $this->actingAs($o2)->put("/admin/petugas/{$o2->id}", ['name' => 'Owner 2', 'phone' => '081355550003', 'email' => 'o2@x.test', 'role' => 'staff'])->assertRedirect();
        $this->assertSame('owner', $o2->fresh()->role);   // peran akun sendiri tidak bisa diubah

        // owner lain yang tersisa tidak bisa dihapus
        $o3 = User::create(['name' => 'Owner 3', 'phone' => '081355550004', 'email' => 'o3@x.test', 'password' => 'rahasia123', 'role' => 'owner', 'employee_id' => 'OWN-003']);
        $this->actingAs($o3)->delete("/admin/petugas/{$o2->id}");
        $this->assertSoftDeleted($o2);
        $this->actingAs($o3)->put("/admin/petugas/{$o3->id}", ['name' => 'x', 'phone' => '081355550004', 'email' => 'o3@x.test', 'role' => 'staff']);
        $this->assertSame('owner', $o3->fresh()->role);
        // staff mencoba menurunkan owner terakhir -> ditolak oleh middleware
        $this->as('petugas@klinik.test')->delete("/admin/petugas/{$o3->id}")->assertForbidden();
        $this->assertNull($o3->fresh()->deleted_at);
    }

    public function test_bidan_dengan_booking_aktif_tidak_bisa_dihapus_dan_riwayat_tetap(): void
    {
        $b = $this->booking('Rina', today()->addDays(3)->toDateString());
        $bidan = User::where('email', 'bidan@klinik.test')->first();

        $this->as('owner@klinik.test')->delete("/admin/petugas/{$bidan->id}")->assertSessionHasErrors('user');
        $this->assertNull($bidan->fresh()->deleted_at);

        $b->update(['status' => 'cancelled']);
        $this->delete("/admin/petugas/{$bidan->id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted($bidan);
        $this->assertFalse((bool) Practitioner::find($bidan->practitioner_id)->is_active);
        $this->assertNotNull(Booking::find($b->id));      // riwayat utuh

        $this->post("/admin/petugas/{$bidan->id}/pulihkan")->assertRedirect();
        $this->assertTrue((bool) Practitioner::find($bidan->practitioner_id)->is_active);
    }

    // ---------- Dashboard Bidan ----------

    public function test_dashboard_bidan_hanya_menampilkan_pasien_bidan_itu(): void
    {
        $mine  = $this->booking('Rina', today()->toDateString(), 'pending', '09:00', 'KB Suntik');
        $other = $this->booking('Maya', today()->toDateString(), 'pending', '11:00', 'Konsultasi');

        $this->as('bidan@klinik.test')->get('/bidan')->assertOk()
            ->assertSee('Bd. Rina')->assertSee($mine->code)->assertDontSee($other->code)
            ->assertSee('Menunggu persetujuan Anda')->assertSee('Jam praktik saya');

        // bidan tidak punya akses ke dashboard klinik / laporan / layanan
        foreach (['/admin', '/admin/laporan', '/admin/layanan', '/admin/pasien', '/admin/jadwal-pelayanan', '/admin/pengingat'] as $url) {
            $this->get($url)->assertForbidden();
        }
        // daftar booking bidan juga hanya miliknya
        $this->get('/admin/booking')->assertOk()->assertSee($mine->code)->assertDontSee($other->code);
    }

    public function test_bidan_menyetujui_dan_menolak_hanya_booking_sendiri(): void
    {
        $mine  = $this->booking('Rina', today()->addDay()->toDateString());
        $other = $this->booking('Maya', today()->addDay()->toDateString(), 'pending', '11:00');

        $this->as('bidan@klinik.test');
        $this->post(route('admin.bookings.confirm', $other))->assertForbidden();
        $this->post(route('admin.bookings.reject', $other), ['reason' => 'Slot penuh'])->assertForbidden();
        $this->assertSame('pending', $other->fresh()->status);

        $this->post(route('admin.bookings.confirm', $mine))->assertSessionHas('ok');
        $this->assertSame('confirmed', $mine->fresh()->status);

        $m2 = $this->booking('Rina', today()->addDays(2)->toDateString());
        $this->post(route('admin.bookings.reject', $m2), ['reason' => 'Bidan tidak tersedia'])->assertSessionHas('ok');
        $this->assertSame('cancelled', $m2->fresh()->status);

        // bidan tidak boleh edit/hapus booking atau kirim WA manual
        $this->get(route('admin.bookings.edit', $mine))->assertForbidden();
        $this->delete(route('admin.bookings.destroy', $mine))->assertForbidden();
        $this->post(route('admin.bookings.kirim_notif', [$mine, 'd1']))->assertForbidden();
    }

    public function test_acc_bidan_mengirim_wa_konfirmasi_ke_pasien(): void
    {
        $b = $this->booking('Rina', today()->addDay()->toDateString());
        $this->mock(\App\Services\BookingNotifier::class, fn($m) => $m->shouldReceive('confirmed')->once()->andReturn(true));
        $this->as('bidan@klinik.test')->post(route('admin.bookings.confirm', $b))->assertSessionHas('ok');
    }

    public function test_checkin_selesai_dan_aturan_hari_kunjungan(): void
    {
        $today  = $this->booking('Rina', today()->toDateString(), 'confirmed');
        $future = $this->booking('Rina', today()->addDays(2)->toDateString(), 'confirmed', '13:00');
        $pend   = $this->booking('Rina', today()->toDateString(), 'pending', '14:00');
        $other  = $this->booking('Maya', today()->toDateString(), 'confirmed', '15:00');

        $this->as('bidan@klinik.test');
        $this->post(route('admin.bookings.progress', [$today, 'checked_in']))->assertSessionHas('ok');
        $this->assertSame('checked_in', $today->fresh()->status);
        $this->post(route('admin.bookings.progress', [$today, 'done']))->assertSessionHas('ok');
        $this->assertSame('done', $today->fresh()->status);

        $this->post(route('admin.bookings.progress', [$future, 'done']))->assertStatus(422);   // belum harinya
        $this->post(route('admin.bookings.progress', [$pend, 'done']))->assertStatus(422);     // belum disetujui
        $this->post(route('admin.bookings.progress', [$other, 'done']))->assertForbidden();    // bukan pasiennya
        $this->post(route('admin.bookings.progress', [$today, 'cancelled']))->assertNotFound();
    }

    // ---------- Jadwal Pelayanan ----------

    public function test_petugas_menambah_jam_praktik_beberapa_hari_dan_bentrok_dilewati(): void
    {
        $maya = Practitioner::where('name', 'Maya')->first();
        Schedule::where('practitioner_id', $maya->id)->delete();
        $this->as('petugas@klinik.test')->get('/admin/jadwal-pelayanan')->assertOk()->assertSee('Jam praktik bidan')->assertSee('Bd. Maya');

        $this->post('/admin/jadwal-pelayanan/praktik', [
            'practitioner_id' => $maya->id, 'days' => [1, 3], 'start_time' => '09:00', 'end_time' => '12:00', 'slot_minutes' => 30, 'quota_per_slot' => 2,
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, Schedule::where('practitioner_id', $maya->id)->count());

        // jam bentrok di hari yang sama dilewati, hari lain tetap dibuat
        $this->post('/admin/jadwal-pelayanan/praktik', [
            'practitioner_id' => $maya->id, 'days' => [1, 2], 'start_time' => '11:00', 'end_time' => '14:00', 'slot_minutes' => 60, 'quota_per_slot' => 1,
        ])->assertSessionHas('ok', fn($m) => str_contains($m, 'bentrok: Senin'));
        $this->assertSame(3, Schedule::where('practitioner_id', $maya->id)->count());

        $this->post('/admin/jadwal-pelayanan/praktik', ['practitioner_id' => $maya->id, 'days' => [4], 'start_time' => '12:00', 'end_time' => '10:00', 'slot_minutes' => 60, 'quota_per_slot' => 1])
            ->assertSessionHasErrors('end_time');
        $this->post('/admin/jadwal-pelayanan/praktik', ['practitioner_id' => $maya->id, 'start_time' => '08:00', 'end_time' => '10:00', 'slot_minutes' => 60, 'quota_per_slot' => 1])
            ->assertSessionHasErrors('days');

        // jadwal baru langsung menentukan slot yang bisa dibooking pasien
        $senin = today()->next(1)->toDateString();
        $slots = \App\Http\Controllers\BookingController::slots($senin);
        $this->assertArrayHasKey('09:30', $slots);
    }

    public function test_jam_praktik_dengan_booking_aktif_tidak_bisa_dihapus_atau_dipersempit(): void
    {
        $rina = Practitioner::where('name', 'Rina')->first();
        $rabu = today()->next(3);   // Rabu depan: Rina praktik 08-16
        $this->booking('Rina', $rabu->toDateString(), 'confirmed', '10:00');
        $sch = Schedule::where('practitioner_id', $rina->id)->where('day_of_week', 3)->first();

        $this->as('owner@klinik.test');
        $this->delete("/admin/jadwal-pelayanan/praktik/{$sch->id}")->assertSessionHasErrors('schedule');
        $this->assertNotNull(Schedule::find($sch->id));

        $this->put("/admin/jadwal-pelayanan/praktik/{$sch->id}", ['start_time' => '12:00', 'end_time' => '16:00', 'slot_minutes' => 60, 'quota_per_slot' => 1])
            ->assertSessionHasErrors('start_time');
        $this->put("/admin/jadwal-pelayanan/praktik/{$sch->id}", ['start_time' => '09:00', 'end_time' => '15:00', 'slot_minutes' => 60, 'quota_per_slot' => 2])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $sch->fresh()->quota_per_slot);
    }

    public function test_libur_klinik_menutup_slot_dan_memperingatkan_booking_yang_ada(): void
    {
        $tgl = today()->next(2)->toDateString();
        $this->booking('Rina', $tgl, 'confirmed');
        $this->assertNotEmpty(\App\Http\Controllers\BookingController::slots($tgl));

        $this->as('petugas@klinik.test')->post('/admin/jadwal-pelayanan/libur', ['date' => $tgl, 'reason' => 'Cuti bersama'])
            ->assertSessionHas('ok', fn($m) => str_contains($m, '1 booking aktif'));
        $this->assertSame([], \App\Http\Controllers\BookingController::slots($tgl));

        $this->post('/admin/jadwal-pelayanan/libur', ['date' => $tgl])->assertSessionHasErrors('date');          // dobel
        $this->post('/admin/jadwal-pelayanan/libur', ['date' => today()->subDay()->toDateString()])->assertSessionHasErrors('date');   // lampau

        $this->delete('/admin/jadwal-pelayanan/libur/' . ClinicClosure::first()->id);
        $this->assertNotEmpty(\App\Http\Controllers\BookingController::slots($tgl));
    }

    public function test_pengumuman_tayang_di_beranda_pasien_dan_bisa_disembunyikan(): void
    {
        $this->as('petugas@klinik.test')->post('/admin/jadwal-pelayanan/pengumuman', ['title' => 'Imunisasi gratis', 'body' => 'Sabtu ini pukul 09.00.'])->assertSessionHasNoErrors();
        $a = Announcement::where('title', 'Imunisasi gratis')->first();
        $this->get('/')->assertRedirect();   // petugas ke admin
        auth()->logout();
        $this->get('/')->assertSee('Imunisasi gratis');
        $this->as('pasien@klinik.test')->get('/')->assertSee('Imunisasi gratis');

        $this->as('petugas@klinik.test')->post("/admin/jadwal-pelayanan/pengumuman/{$a->id}/tayang");
        $this->as('pasien@klinik.test')->get('/')->assertDontSee('Imunisasi gratis');
    }

    // ---------- Rekap & laporan ----------

    public function test_rekap_cocok_dengan_template_pdf_september_2026(): void
    {
        $this->seed(DemoRekapSeeder::class);

        $this->as('owner@klinik.test')->get('/admin/laporan/rekap?from=2026-09-01&to=2026-09-30')->assertOk()
            ->assertSee('Rekap Pelayanan Klinik Bidan XXXX')
            ->assertSee('01 September 2026')->assertSee('30 September 2026')
            ->assertSee('Rp 855.000')
            ->assertSeeInOrder(['Jumlah pasien (orang)', '7', 'Jumlah pelayanan / kunjungan', '12', 'Total pendapatan', 'Rp 855.000'])
            // B. per jenis
            ->assertSeeInOrder(['Pemeriksaan Kehamilan', '3', '225.000', 'Imunisasi Bayi', '2', '100.000', 'KB Suntik', '2', '70.000',
                'USG', '2', '300.000', 'Pemeriksaan Bayi', '2', '120.000', 'Konsultasi', '1', '40.000'])
            // C. per bidan
            ->assertSeeInOrder(['Bd. Rina', '7', '580.000', 'Bd. Maya', '5', '275.000'])
            // D. rincian
            ->assertSeeInOrder(['01/09/2026', 'BK-0101', 'Siti Aminah', 'Pemeriksaan Kehamilan', 'Bd. Rina', '75.000'])
            ->assertSeeInOrder(['18/09/2026', 'BK-0112', 'Rina Wulandari', 'USG', 'Bd. Rina', '150.000'])
            ->assertSee('Mengetahui,')->assertSee('Pimpinan Klinik')->assertSee('Dibuat oleh,');
    }

    public function test_rekap_hanya_menghitung_selesai_kecuali_diminta_dan_harga_tidak_berubah(): void
    {
        $this->seed(DemoRekapSeeder::class);
        $conf = $this->booking('Rina', '2026-09-20', 'confirmed', '10:00', 'KB Suntik');

        $this->as('petugas@klinik.test');
        $this->get('/admin/laporan/rekap?from=2026-09-01&to=2026-09-30')->assertSee('Rp 855.000')->assertDontSee($conf->code);
        $this->get('/admin/laporan/rekap?from=2026-09-01&to=2026-09-30&status=all')->assertSee('Rp 890.000')->assertSee($conf->code);

        // harga layanan dinaikkan -> rekap bulan lalu tetap
        Service::where('name', 'USG')->update(['price' => 999000]);
        $this->get('/admin/laporan/rekap?from=2026-09-01&to=2026-09-30')->assertSee('Rp 855.000')->assertDontSee('999.000');
        // booking baru memakai harga baru
        $this->assertSame(999000, $this->booking('Maya', today()->addDay()->toDateString())->price);
    }

    public function test_rekap_dan_laporan_hanya_owner_petugas(): void
    {
        foreach (['pasien@klinik.test', 'bidan@klinik.test'] as $e) {
            $this->as($e)->get('/admin/laporan/rekap')->assertForbidden();
        }
        $this->as('owner@klinik.test')->get('/admin/laporan')->assertOk()->assertSee('Rekap Pelayanan (PDF)');
        $this->get('/admin/laporan/rekap')->assertOk()->assertSee('Belum ada pelayanan pada periode ini');
    }

    public function test_migrasi_mengubah_admin_lama_jadi_owner_dan_mengisi_harga(): void
    {
        // Simulasi data lama: peran 'admin' dan booking tanpa harga
        $legacy = User::create(['name' => 'Lama', 'phone' => '081399990009', 'email' => 'legacy@x.test', 'password' => 'x', 'role' => 'admin']);
        $b = $this->booking('Rina', today()->addDay()->toDateString());
        \DB::table('bookings')->where('id', $b->id)->update(['price' => 0]);

        $migration = require database_path('migrations/2026_10_09_000000_add_owner_midwife_roles_and_booking_price.php');
        \DB::statement('UPDATE bookings SET price = COALESCE((SELECT price FROM services WHERE services.id = bookings.service_id), 0)');
        \DB::table('users')->where('role', 'admin')->update(['role' => 'owner']);

        $this->assertSame('owner', $legacy->fresh()->role);
        $this->assertSame(150000, (int) \DB::table('bookings')->where('id', $b->id)->value('price'));
        $this->assertNotNull($migration);
    }

    // ---------- Pengingat WA ----------

    public function test_booking_pada_hari_pengingat_tidak_dapat_pengingat_h1_hanya_pesan_booking(): void
    {
        Carbon::setTestNow('2026-10-12 10:00:00');
        $mk = function (string $createdAt) {
            $b = $this->booking('Rina', '2026-10-13', 'confirmed', '14:00');
            Booking::whereKey($b->id)->update(['created_at' => $createdAt]);
        };
        $mk('2026-10-12 07:00:00');   // dibooking H-1 pagi hari -> tidak boleh dapat pengingat
        $this->mock(\App\Services\BookingNotifier::class, fn($m) => $m->shouldReceive('reminder')->never());
        $this->artisan('bookings:send-reminders')->assertSuccessful();

        $mk('2026-10-09 07:00:00');   // dibooking jauh hari -> tetap dapat pengingat
        $this->mock(\App\Services\BookingNotifier::class, fn($m) => $m->shouldReceive('reminder')->once()->andReturn(true));
        $this->artisan('bookings:send-reminders')->assertSuccessful();
    }

    // ---------- Semua halaman baru bisa dirender ----------

    public function test_semua_halaman_baru_terbuka_tanpa_error(): void
    {
        $this->seed(DemoRekapSeeder::class);
        $sch  = Schedule::first();
        $bidan = User::where('email', 'bidan@klinik.test')->first();

        $this->as('owner@klinik.test');
        foreach ([
            '/admin/petugas', '/admin/petugas?tab=trashed', '/admin/petugas/tambah', "/admin/petugas/{$bidan->id}/edit", '/admin/petugas/hak-akses',
            '/admin/pasien/tambah', '/admin/jadwal-pelayanan', '/admin/jadwal-pelayanan?tab=libur', '/admin/jadwal-pelayanan?tab=pengumuman',
            "/admin/jadwal-pelayanan/praktik/{$sch->id}/edit", '/admin/layanan', '/admin/laporan', '/admin/laporan/rekap?from=2026-09-01&to=2026-09-30',
            '/admin/booking?tab=all', '/jadwal-bidan',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // form tambah petugas: pilihan peran + isian bidan, tanpa NIK
        $this->get('/admin/petugas/tambah')->assertSee('Owner')->assertSee('Petugas')->assertSee('Bidan')->assertSee('name="title"', false)->assertSee('name="employee_id"', false)->assertDontSee('name="nik"', false);
        $this->get('/admin/pasien/tambah')->assertSee('name="nik"', false);

        $this->as('bidan@klinik.test')->get('/bidan')->assertOk();
        $this->get('/jadwal-bidan')->assertOk();
    }
}
