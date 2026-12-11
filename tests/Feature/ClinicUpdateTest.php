<?php

namespace Tests\Feature;

use App\Models\{Booking, NotificationLog, Practitioner, Schedule, Service, User};
use App\Services\{BookingNotifier, NotificationApi};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Update fitur: jam kerja, layanan di dashboard pasien, blacklist, status pengingat, pelayanan hari ini, laporan, cetak. */
class ClinicUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-10-28 10:00:00'); // Rabu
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

    private function patient(string $name, string $phone): User
    {
        return User::create([
            'name' => $name, 'phone' => $phone, 'email' => strtolower($name) . '@pasien.test', 'password' => 'rahasia123', 'role' => 'patient',
            'nik' => '3273015501' . substr($phone, -6), 'birth_date' => '1995-01-15', 'address' => 'Jl. Melati No. 12, Bandung',
        ]);
    }

    private function booking(string $bidan = 'Rina', ?string $date = null, string $status = 'pending', string $time = '10:00', ?User $user = null, string $svc = 'USG'): Booking
    {
        return Booking::create([
            'code' => 'BK-' . strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'user_id' => ($user ?? User::where('email', 'pasien@klinik.test')->first())->id,
            'service_id' => Service::where('name', $svc)->first()->id,
            'practitioner_id' => Practitioner::where('name', $bidan)->first()->id,
            'booking_date' => $date ?? today()->toDateString(), 'booking_time' => $time, 'status' => $status,
        ]);
    }

    private function fakeWa(bool $ok, ?string $error = null): void
    {
        $this->mock(NotificationApi::class, function ($m) use ($ok) {
            $m->shouldReceive('sendEmail')->andReturn(false);
            $m->shouldReceive('sendWhatsApp')->andReturn($ok);
        });
    }

    // ---------- 1. Jam kerja 08.00 - 21.00 WIB ----------

    public function test_jam_praktik_harus_di_dalam_jam_kerja_klinik(): void
    {
        $maya = Practitioner::where('name', 'Maya')->first();
        Schedule::where('practitioner_id', $maya->id)->delete();
        $this->as('petugas@klinik.test');
        $base = ['practitioner_id' => $maya->id, 'days' => [1], 'slot_minutes' => 60, 'quota_per_slot' => 1];

        $this->post('/admin/jadwal-pelayanan/praktik', $base + ['start_time' => '07:00', 'end_time' => '10:00'])->assertSessionHasErrors('start_time');
        $this->post('/admin/jadwal-pelayanan/praktik', $base + ['start_time' => '18:00', 'end_time' => '22:00'])->assertSessionHasErrors('end_time');
        $this->assertSame(0, Schedule::where('practitioner_id', $maya->id)->count());

        $this->post('/admin/jadwal-pelayanan/praktik', $base + ['start_time' => '08:00', 'end_time' => '21:00'])->assertSessionHasNoErrors();
        $this->assertSame(1, Schedule::where('practitioner_id', $maya->id)->count());

        // edit juga dijaga
        $sch = Schedule::where('practitioner_id', $maya->id)->first();
        $this->put("/admin/jadwal-pelayanan/praktik/{$sch->id}", ['start_time' => '06:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1])->assertSessionHasErrors('start_time');

        $this->get('/admin/jadwal-pelayanan')->assertOk()->assertSee('08:00 - 21:00 WIB');
    }

    public function test_slot_booking_tidak_keluar_dari_jam_kerja_walau_jadwal_lama_lebih_lebar(): void
    {
        $maya = Practitioner::where('name', 'Maya')->first();
        Schedule::where('practitioner_id', $maya->id)->delete();
        Schedule::create(['practitioner_id' => $maya->id, 'day_of_week' => 5, 'start_time' => '06:00', 'end_time' => '23:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
        Schedule::where('practitioner_id', Practitioner::where('name', 'Rina')->value('id'))->delete();

        $slots = \App\Http\Controllers\BookingController::slots(today()->next(5)->toDateString());
        $this->assertArrayNotHasKey('07:00', $slots);
        $this->assertArrayNotHasKey('21:00', $slots);
        $this->assertArrayNotHasKey('22:00', $slots);
        $this->assertArrayHasKey('08:00', $slots);
        $this->assertArrayHasKey('20:00', $slots);
    }

    public function test_beranda_menampilkan_jam_kerja_klinik(): void
    {
        $this->get('/')->assertOk()->assertSee('Klinik buka')->assertSee('08:00 - 21:00 WIB');

        Carbon::setTestNow('2026-10-28 21:30:00');
        $this->get('/')->assertOk()->assertSee('Klinik tutup')->assertSee('08:00 - 21:00 WIB');

        Carbon::setTestNow('2026-11-01 10:00:00'); // Minggu: tidak ada jadwal praktik
        $this->get('/')->assertOk()->assertSee('Libur hari ini');
    }

    // ---------- 2. Layanan di dashboard pasien ----------

    public function test_dashboard_pasien_menampilkan_layanan_yang_dilayani_klinik(): void
    {
        Service::where('name', 'Konsultasi')->update(['is_active' => false]);

        $this->as('pasien@klinik.test')->get('/')->assertOk()
            ->assertSee('Layanan klinik')
            ->assertSee('Pemeriksaan Kehamilan')->assertSee('Rp75.000')
            ->assertSee('Imunisasi Bayi')->assertSee('KB Suntik')->assertSee('USG')->assertSee('Rp150.000')
            ->assertSee('Jam kerja 08.00 - 21.00 WIB')
            ->assertSee(route('booking.slots', Service::where('name', 'USG')->first()), false);

        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('Konsultasi kesehatan ibu dan anak', $html); // layanan nonaktif tidak tampil
    }

    // ---------- 3. Blacklist ----------

    public function test_owner_dan_petugas_bisa_blacklist_dan_buka_blacklist_pasien(): void
    {
        foreach (['petugas@klinik.test', 'owner@klinik.test'] as $email) {
            $pasien = $this->patient('Dewi ' . substr($email, 0, 3), '08139999' . random_int(1000, 9999));
            $this->as($email);

            // alasan wajib
            $this->post(route('admin.patients.blacklist', $pasien), ['reason' => ''])->assertSessionHasErrors('reason');
            $this->assertFalse($pasien->fresh()->isBlacklisted());

            $this->post(route('admin.patients.blacklist', $pasien), ['reason' => '3x tidak datang tanpa kabar'])->assertSessionHas('ok');
            $p = $pasien->fresh();
            $this->assertTrue($p->isBlacklisted());
            $this->assertSame('3x tidak datang tanpa kabar', $p->blacklist_reason);
            $this->assertSame(User::where('email', $email)->value('id'), (int) $p->blacklisted_by);
            $this->assertNotNull($p->blacklisted_at);

            $this->get('/admin/pasien')->assertOk()->assertSee('Blacklist')->assertSee('3x tidak datang tanpa kabar')->assertSee('Buka blacklist');
            $this->get('/admin/pasien?tab=blacklist')->assertOk()->assertSee($pasien->name);

            $this->post(route('admin.patients.unblacklist', $pasien))->assertSessionHas('ok');
            $p = $pasien->fresh();
            $this->assertFalse($p->isBlacklisted());
            $this->assertNull($p->blacklist_reason);
            $this->assertNull($p->blacklisted_at);
        }
    }

    public function test_hanya_owner_dan_petugas_dan_hanya_untuk_pasien(): void
    {
        $pasien = User::where('email', 'pasien@klinik.test')->first();

        foreach (['pasien@klinik.test', 'bidan@klinik.test'] as $email) {
            $this->as($email)->post(route('admin.patients.blacklist', $pasien), ['reason' => 'coba-coba'])->assertForbidden();
            $this->post(route('admin.patients.unblacklist', $pasien))->assertForbidden();
        }
        $this->assertFalse($pasien->fresh()->isBlacklisted());

        // akun petugas/owner tidak bisa di-blacklist lewat menu Pasien
        $staff = User::where('email', 'petugas@klinik.test')->first();
        $this->as('owner@klinik.test')->post(route('admin.patients.blacklist', $staff), ['reason' => 'coba-coba'])->assertNotFound();
        $this->assertFalse($staff->fresh()->isBlacklisted());
    }

    public function test_pasien_blacklist_tidak_bisa_booking_baru_tapi_bisa_login_dan_buka_beranda(): void
    {
        $pasien = User::where('email', 'pasien@klinik.test')->first();
        $usg = Service::where('name', 'USG')->first();
        $this->as('petugas@klinik.test')->post(route('admin.patients.blacklist', $pasien), ['reason' => 'Sering tidak datang']);

        $this->as('pasien@klinik.test');
        $this->get('/')->assertOk()->assertSee('sedang tidak dapat membuat booking baru');
        $this->get(route('booking.services'))->assertRedirect(route('home'));
        $this->get(route('booking.slots', $usg))->assertRedirect(route('home'));
        $this->get(route('booking.confirm', ['service' => $usg->id, 'date' => today()->addDay()->toDateString(), 'time' => '10:00']))->assertRedirect(route('home'));
        $this->post(route('booking.store'), ['service' => $usg->id, 'date' => today()->addDay()->toDateString(), 'time' => '10:00'])->assertRedirect(route('home'));
        $this->assertSame(0, Booking::count());
        $this->get(route('booking.index'))->assertOk(); // riwayat tetap bisa dilihat

        // setelah blacklist dibuka, booking normal lagi
        $this->as('petugas@klinik.test')->post(route('admin.patients.unblacklist', $pasien));
        $this->as('pasien@klinik.test')->get(route('booking.services'))->assertOk();
    }

    public function test_badge_blacklist_tampil_di_daftar_booking_petugas(): void
    {
        $pasien = User::where('email', 'pasien@klinik.test')->first();
        $b = $this->booking('Rina', today()->addDay()->toDateString(), 'pending');
        $this->as('petugas@klinik.test')->post(route('admin.patients.blacklist', $pasien), ['reason' => 'Sering tidak datang']);

        $this->get('/admin/booking')->assertOk()->assertSee($b->code)->assertSee('Blacklist');
    }

    // ---------- 4. Status pengingat & notifikasi gagal ----------

    public function test_status_pengingat_belum_terkirim_terkirim_dan_gagal_terlihat_di_booking(): void
    {
        $b = $this->booking('Rina', today()->addDays(2)->toDateString(), 'confirmed');
        $this->as('petugas@klinik.test');

        $this->get('/admin/booking?tab=all')->assertOk()->assertSee('Pengingat belum dikirim');

        NotificationLog::create(['booking_id' => $b->id, 'kind' => 'd1', 'status' => 'failed', 'error' => 'Fonnte membalas HTTP 500.']);
        $this->get('/admin/booking?tab=all')->assertOk()->assertSee('Pengingat gagal terkirim')->assertSee('Kirim ulang');

        NotificationLog::create(['booking_id' => $b->id, 'kind' => 'd1', 'status' => 'sent']);
        $this->get('/admin/booking?tab=all')->assertOk()->assertSee('Pengingat terkirim')->assertDontSee('Pengingat belum dikirim');
    }

    public function test_notifikasi_gagal_tercatat_otomatis_dan_muncul_sebagai_peringatan_untuk_owner_dan_petugas(): void
    {
        $b = $this->booking('Rina', today()->addDay()->toDateString(), 'confirmed');

        $this->mock(NotificationApi::class, function ($m) {
            $m->shouldReceive('sendEmail')->andReturn(false);
            $m->shouldReceive('sendWhatsApp')->andReturn(false);
        });
        $this->assertFalse(app(BookingNotifier::class)->confirmed($b));

        $log = NotificationLog::first();
        $this->assertSame('confirmed', $log->kind);
        $this->assertSame('failed', $log->status);
        $this->assertNotEmpty($log->error);

        foreach (['owner@klinik.test', 'petugas@klinik.test'] as $e) {
            $this->as($e)->get('/admin')->assertOk()->assertSee('1 notifikasi WhatsApp gagal terkirim');
            $this->get('/admin/pengingat')->assertOk()->assertSee('Notifikasi gagal terkirim (1)')->assertSee($b->code);
        }

        // bidan & pasien tidak melihat peringatan operasional ini
        $this->as('bidan@klinik.test')->get('/bidan')->assertOk()->assertDontSee('notifikasi WhatsApp gagal terkirim');
        $this->as('pasien@klinik.test')->get('/')->assertOk()->assertDontSee('notifikasi WhatsApp gagal terkirim');
    }

    public function test_kirim_ulang_berhasil_menghapus_peringatan(): void
    {
        $b = $this->booking('Rina', today()->addDay()->toDateString(), 'confirmed');
        NotificationLog::create(['booking_id' => $b->id, 'kind' => 'confirmed', 'status' => 'failed', 'error' => 'x']);
        $this->as('petugas@klinik.test')->get('/admin')->assertSee('1 notifikasi WhatsApp gagal terkirim');

        $this->fakeWa(true);
        $this->post(route('admin.bookings.kirim_notif', [$b, 'konfirmasi']))->assertSessionHas('ok');

        $this->assertSame(0, NotificationLog::outstandingFailureCount());
        $this->get('/admin')->assertOk()->assertDontSee('notifikasi WhatsApp gagal terkirim');
        $this->get('/admin/pengingat')->assertOk()->assertSee('Tidak ada notifikasi yang gagal terkirim');
    }

    public function test_kirim_ulang_gagal_lagi_tetap_diperingatkan_dengan_pesan_error(): void
    {
        $b = $this->booking('Rina', today()->addDay()->toDateString(), 'pending');
        $this->fakeWa(false);

        $this->as('petugas@klinik.test')->post(route('admin.bookings.kirim_notif', [$b, 'diterima']))->assertSessionHas('error');
        $this->assertSame(1, NotificationLog::outstandingFailureCount());

        // jenis yang salah untuk statusnya ditolak
        $this->post(route('admin.bookings.kirim_notif', [$b, 'd1']))->assertSessionHas('error');
    }

    public function test_peringatan_tidak_menghitung_booking_batal_lewat_atau_sudah_berhasil_dikirim_ulang(): void
    {
        $batal  = $this->booking('Rina', today()->addDay()->toDateString(), 'cancelled', '09:00');
        $lewat  = $this->booking('Rina', today()->subDay()->toDateString(), 'confirmed', '11:00');
        $aktif  = $this->booking('Rina', today()->addDay()->toDateString(), 'confirmed', '13:00');
        foreach ([$batal, $lewat, $aktif] as $x) {
            NotificationLog::create(['booking_id' => $x->id, 'kind' => 'd1', 'status' => 'failed']);
        }
        $this->assertSame(1, NotificationLog::outstandingFailureCount());

        NotificationLog::create(['booking_id' => $aktif->id, 'kind' => 'd1', 'status' => 'sent']);
        $this->assertSame(0, NotificationLog::outstandingFailureCount());
    }

    public function test_pengingat_otomatis_yang_gagal_ikut_tercatat(): void
    {
        $b = $this->booking('Rina', today()->addDay()->toDateString(), 'confirmed');
        Booking::whereKey($b->id)->update(['created_at' => today()->subDays(3)]);
        \App\Models\ReminderRule::query()->delete();
        \App\Models\ReminderRule::create(['name' => 'H-1', 'days_before' => 1, 'send_time' => '07:00', 'message' => 'Halo {nama} {jam}']);

        $this->fakeWa(false);
        $this->artisan('bookings:send-reminders')->assertSuccessful();

        $this->assertSame('failed', $b->fresh()->load('notificationLogs')->reminder_status['state']);
        $this->assertSame(1, NotificationLog::outstandingFailureCount());
    }

    // ---------- 5. Pelayanan hari ini + tidak datang ----------

    public function test_dashboard_menampilkan_pelayanan_hari_ini_dengan_status_tiap_pasien(): void
    {
        $a = $this->patient('Anita', '081377770001');
        $s = $this->patient('Bella', '081377770002');
        $c = $this->patient('Citra', '081377770003');
        $d = $this->patient('Dini', '081377770004');
        $this->booking('Rina', null, 'checked_in', '09:00', $a);
        $this->booking('Rina', null, 'done', '08:00', $s);
        $this->booking('Maya', null, 'no_show', '10:00', $c);
        $this->booking('Maya', null, 'confirmed', '13:00', $d);
        $this->booking('Maya', null, 'cancelled', '14:00', User::where('email', 'pasien@klinik.test')->first()); // tidak ikut daftar
        $this->booking('Rina', today()->addDay()->toDateString(), 'confirmed', '10:00', $d);                    // besok: tidak ikut

        foreach (['owner@klinik.test', 'petugas@klinik.test'] as $e) {
            $r = $this->as($e)->get('/admin')->assertOk();
            // Dashboard Petugas (desain baru): ringkasan, jadwal hari ini lengkap dengan status tiap pasien
            $r->assertSee('Perlu tindakan Anda')
                ->assertSee('Pasien hari ini')->assertSee('Menunggu jawaban')->assertSee('Sedang dilayani')->assertSee('Selesai hari ini')
                ->assertSee('Jadwal pasien hari ini')
                ->assertSee('Anita')->assertSee('Bella')->assertSee('Citra')->assertSee('Dini')
                ->assertSee('Tidak datang')->assertSee('Selesai')->assertSee('Dikonfirmasi')->assertSee('Dibatalkan')
                ->assertSee('Bidan yang praktik hari ini')->assertSee('Booking 6 bulan terakhir');
        }

        // booking pending kini muncul di "Perlu tindakan Anda" dengan tombol Setujui dan Tolak
        $pend = $this->patient('Zulaikha', '081377770005');
        $this->booking('Rina', null, 'pending', '15:00', $pend);
        $html = $this->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('Zulaikha', $html);
        $this->assertStringContainsString('>Setujui<', $html);
        $this->assertStringContainsString('>Tolak<', $html);
        $this->get('/admin/booking')->assertOk()->assertSee('Zulaikha')->assertSee('Setujui')->assertSee('entri per halaman');
    }

    public function test_tandai_tidak_datang_aturan_dan_batalkan(): void
    {
        $hariIni = $this->booking('Rina', null, 'confirmed', '09:00');
        $besok   = $this->booking('Rina', today()->addDay()->toDateString(), 'confirmed', '10:00');
        $dilayani = $this->booking('Rina', null, 'checked_in', '11:00');
        $pending = $this->booking('Rina', null, 'pending', '12:00');
        $punyaMaya = $this->booking('Maya', null, 'confirmed', '13:00');

        $this->as('petugas@klinik.test');
        $this->post(route('admin.bookings.progress', [$hariIni, 'no_show']))->assertSessionHas('ok');
        $this->assertSame('no_show', $hariIni->fresh()->status);

        $this->post(route('admin.bookings.progress', [$besok, 'no_show']))->assertStatus(422);      // belum harinya
        $this->post(route('admin.bookings.progress', [$dilayani, 'no_show']))->assertStatus(422);   // sudah datang
        $this->post(route('admin.bookings.progress', [$pending, 'no_show']))->assertStatus(422);    // belum dikonfirmasi

        // salah tandai -> kembali dikonfirmasi; yang bukan no_show tidak bisa "dikembalikan"
        $this->post(route('admin.bookings.progress', [$hariIni, 'confirmed']))->assertSessionHas('ok');
        $this->assertSame('confirmed', $hariIni->fresh()->status);
        $this->post(route('admin.bookings.progress', [$hariIni, 'confirmed']))->assertStatus(422);

        // bidan hanya boleh untuk pasiennya sendiri
        $this->as('bidan@klinik.test');
        $this->post(route('admin.bookings.progress', [$punyaMaya, 'no_show']))->assertForbidden();
        $this->post(route('admin.bookings.progress', [$hariIni, 'no_show']))->assertSessionHas('ok');
    }

    public function test_tombol_dan_label_status_di_daftar_booking(): void
    {
        $this->booking('Rina', null, 'confirmed', '09:00');
        $this->booking('Rina', null, 'checked_in', '10:00');
        $c = $this->patient('Citra', '081377770003');
        $this->booking('Rina', null, 'no_show', '11:00', $c);

        $this->as('petugas@klinik.test')->get('/admin/booking?tab=all')->assertOk()
            ->assertSee('Mulai layani')->assertSee('Sedang dilayani')->assertSee('Tidak datang')
            ->assertSee('badge-no_show', false)->assertSee('Salah tandai?');
    }

    // ---------- 6. Laporan: dilayani vs tidak datang ----------

    public function test_laporan_menampilkan_jumlah_dilayani_dan_tidak_datang(): void
    {
        $u = fn($n, $p) => $this->patient($n, $p);
        $this->booking('Rina', '2026-10-05', 'done', '09:00', $u('Ani', '081388880001'));
        $this->booking('Rina', '2026-10-06', 'done', '09:00', $u('Budi', '081388880002'));
        $this->booking('Maya', '2026-10-07', 'done', '10:00', $u('Cici', '081388880003'));
        $this->booking('Maya', '2026-10-08', 'no_show', '10:00', $u('Dedi', '081388880004'));
        $this->booking('Maya', '2026-10-09', 'no_show', '11:00', $u('Euis', '081388880005'));
        $this->booking('Rina', '2026-10-10', 'cancelled', '11:00', $u('Fani', '081388880006'));

        $q = '?from=2026-10-01&to=2026-10-31';
        foreach (['owner@klinik.test', 'petugas@klinik.test'] as $e) {
            $this->as($e);
            $this->get("/admin/laporan{$q}")->assertOk()
                ->assertSeeInOrder(['Dilayani (Selesai)', 'Tidak datang', 'Dibatalkan'])
                ->assertSee('Dilayani (Selesai)');
            $html = $this->get("/admin/laporan{$q}")->getContent();
            $this->assertMatchesRegularExpression('/>\s*3\s*<\/div>\s*<div class="text-xs text-neutral-500">Dilayani \(Selesai\)/', $html);
            $this->assertMatchesRegularExpression('/>\s*2\s*<\/div>\s*<div class="text-xs text-neutral-500">Tidak datang/', $html);

            $rekap = $this->get("/admin/laporan/rekap{$q}")->assertOk()
                ->assertSeeInOrder(['Pasien dilayani (selesai)', '3', 'Pasien tidak datang', '2', 'Total pendapatan']);
        }

        // yang tidak datang tidak menambah pendapatan: 3 x USG (150.000 / 150.000 / 150.000)
        $this->get("/admin/laporan/rekap{$q}")->assertSee('Rp 450.000');
    }

    // ---------- 7. Cetak laporan: nama pencetak & pemilik bidan ----------

    public function test_cetak_laporan_memuat_nama_pencetak_dan_pemilik_bidan(): void
    {
        foreach ([['owner@klinik.test', 'Owner Klinik', 'Owner'], ['petugas@klinik.test', 'Petugas Klinik', 'Petugas']] as [$email, $nama, $peran]) {
            $this->as($email);

            // halaman rekap (lembar cetak)
            $this->get('/admin/laporan/rekap')->assertOk()
                ->assertSee('Pemilik / Bidan')->assertSee('Owner Klinik')
                ->assertSee('Dicetak oleh')->assertSee("{$nama} ({$peran})")
                ->assertSee('28 Oktober 2026, 10:00 WIB');

            // halaman laporan & grafik: blok khusus cetak
            $this->get('/admin/laporan')->assertOk()
                ->assertSee('print-only', false)
                ->assertSee('Pemilik / Bidan')->assertSee('Owner Klinik')
                ->assertSee('Dicetak oleh')->assertSee("{$nama} ({$peran})");
        }
    }

    public function test_pemilik_bidan_memakai_gelar_dan_nama_bidan_bila_owner_terhubung_ke_data_bidan(): void
    {
        $owner = User::where('email', 'owner@klinik.test')->first();
        $p = Practitioner::create(['name' => 'Sri Wahyuni', 'title' => 'Bd.']);
        $owner->forceFill(['practitioner_id' => $p->id])->save();

        $this->assertSame('Bd. Sri Wahyuni', User::ownerName());
        $this->as('petugas@klinik.test')->get('/admin/laporan/rekap')->assertOk()->assertSee('Bd. Sri Wahyuni');
    }
}
