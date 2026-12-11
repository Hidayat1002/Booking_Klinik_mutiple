<?php

namespace Tests\Feature;

use App\Models\{Booking, Practitioner, ReminderLog, ReminderRule, Service, User};
use App\Services\BookingNotifier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-10-12 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function booking(string $visitDate, string $status = 'confirmed', string $createdAt = '2026-10-10 08:00:00', ?Service $svc = null): Booking
    {
        $b = Booking::create([
            'code' => 'BK-' . strtoupper(substr(md5(uniqid()), 0, 6)), 'user_id' => User::where('email', 'pasien@klinik.test')->first()->id,
            'service_id' => ($svc ?? Service::first())->id, 'practitioner_id' => Practitioner::first()->id,
            'booking_date' => $visitDate, 'booking_time' => '14:00', 'status' => $status,
        ]);
        Booking::whereKey($b->id)->update(['created_at' => $createdAt]);

        return $b->fresh();
    }

    private function kirim(?callable $mock = null, int $times = 1): array
    {
        $captured = [];
        $this->mock(BookingNotifier::class, function ($m) use (&$captured, $mock, $times) {
            $m->shouldReceive('reminder')->times($times)->andReturnUsing(function ($b, $text) use (&$captured, $mock) {
                $captured[] = $text;
                return $mock ? $mock() : true;
            });
        });
        $this->artisan('bookings:send-reminders')->assertSuccessful();

        return $captured;
    }

    public function test_aturan_bawaan_h3_dan_h1_jam_0900_ada(): void
    {
        $this->assertSame([[3, '09:00'], [1, '09:00']], ReminderRule::orderByDesc('days_before')->get()->map(fn($r) => [$r->days_before, $r->time_short])->all());
    }

    public function test_h3_terkirim_sekali_dengan_isi_booking_dan_tidak_dobel(): void
    {
        $b = $this->booking('2026-10-15');                      // 15 - 12 = H-3
        $sent = $this->kirim();
        $this->assertStringContainsString($b->code, $sent[0]);
        $this->assertStringContainsString('Rina Putri', $sent[0]);
        $this->assertStringContainsString('14:00', $sent[0]);
        $this->assertStringContainsString('3 hari lagi', $sent[0]);
        $this->assertStringNotContainsString('{', $sent[0]);     // semua placeholder terisi
        $this->assertDatabaseHas('reminder_logs', ['booking_id' => $b->id, 'status' => 'sent', 'attempts' => 1]);

        $this->kirim(null, 0);                                     // dijalankan lagi: tidak kirim apa pun
    }

    public function test_belum_jam_kirim_pending_dan_booking_baru_tidak_dikirimi(): void
    {
        $this->booking('2026-10-15', 'pending');                 // belum dikonfirmasi
        $this->booking('2026-10-15', 'confirmed', '2026-10-12 09:30:00');  // dibuat setelah jam kirim 09:00
        $this->kirim(null, 0);

        Carbon::setTestNow('2026-10-12 08:59:00');               // belum jam 09:00
        $this->booking('2026-10-15');
        $this->kirim(null, 0);
    }

    public function test_gagal_dicoba_ulang_maksimal_3_kali(): void
    {
        $b = $this->booking('2026-10-15');
        $this->mock(BookingNotifier::class, fn($m) => $m->shouldReceive('reminder')->times(3)->andReturn(false));
        foreach (range(1, 5) as $i) $this->artisan('bookings:send-reminders');

        $log = ReminderLog::where('booking_id', $b->id)->first();
        $this->assertSame(['failed', 3], [$log->status, $log->attempts]);
    }

    public function test_aturan_khusus_layanan_dan_jam_hari_h(): void
    {
        ReminderRule::query()->delete();
        $usg = Service::where('name', 'USG')->first();
        ReminderRule::create(['name' => 'Hari-H USG', 'days_before' => 0, 'send_time' => '07:00', 'message' => 'USG {jam} {layanan}', 'service_id' => $usg->id]);

        $this->booking('2026-10-12', 'confirmed', '2026-10-10 08:00:00', Service::where('name', 'KB Suntik')->first());   // layanan lain
        $kena = $this->booking('2026-10-12', 'confirmed', '2026-10-10 08:00:00', $usg);

        $sent = $this->kirim();
        $this->assertSame(['USG 14:00 USG'], $sent);
        $this->assertDatabaseHas('reminder_logs', ['booking_id' => $kena->id]);
    }

    public function test_kunjungan_yang_sudah_lewat_tidak_dikirimi(): void
    {
        ReminderRule::query()->delete();
        ReminderRule::create(['name' => 'Hari-H', 'days_before' => 0, 'send_time' => '07:00', 'message' => 'x']);
        Carbon::setTestNow('2026-10-12 15:00:00');               // kunjungan jam 14:00 sudah lewat
        $this->booking('2026-10-12');
        $this->kirim(null, 0);
    }

    public function test_crud_aturan_oleh_petugas_dan_validasi(): void
    {
        $this->actingAs(User::where('email', 'petugas@klinik.test')->first());
        $this->get(route('admin.reminders.index'))->assertOk()->assertSee('Pengingat H-3');
        $this->get(route('admin.reminders.create'))->assertOk()->assertSee('Isi pesan WhatsApp');

        $ok = ['name' => 'H-2', 'days_before' => 2, 'send_time' => '08:30', 'message' => 'Halo {nama}, {tanggal} jam {jam}', 'is_active' => 1];
        $this->post(route('admin.reminders.store'), $ok)->assertRedirect(route('admin.reminders.index'));
        $this->assertDatabaseHas('reminder_rules', ['name' => 'H-2', 'days_before' => 2]);

        $this->post(route('admin.reminders.store'), ['message' => 'Halo {tangal}'] + $ok)->assertSessionHasErrors('message');   // typo placeholder
        $this->post(route('admin.reminders.store'), ['days_before' => 45] + $ok)->assertSessionHasErrors('days_before');
        $this->post(route('admin.reminders.store'), ['send_time' => '25:99'] + $ok)->assertSessionHasErrors('send_time');

        $rule = ReminderRule::where('name', 'H-2')->first();
        $this->post(route('admin.reminders.toggle', $rule));
        $this->assertFalse($rule->fresh()->is_active);
        $this->delete(route('admin.reminders.destroy', $rule));
        $this->assertModelMissing($rule);

        $this->actingAs(User::where('email', 'pasien@klinik.test')->first())->get(route('admin.reminders.index'))->assertForbidden();
    }
}
