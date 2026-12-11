<?php

namespace Tests\Feature;

use App\Models\{Booking, Practitioner, Service, User};
use App\Services\NotificationApi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PractitionerScheduleTest extends TestCase
{
    use RefreshDatabase;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Senin terdekat di masa depan (bidan Rina praktik Senin-Sabtu)
        $this->date = today()->next('monday')->toDateString();
    }

    private function book(User $u, string $time, string $status = 'pending'): Booking
    {
        return Booking::create([
            'code' => 'BK-' . strtoupper(substr(md5($u->id . $time), 0, 6)),
            'user_id' => $u->id,
            'service_id' => Service::first()->id,
            'practitioner_id' => Practitioner::where('name', 'Rina')->first()->id,
            'booking_date' => $this->date,
            'booking_time' => $time,
            'status' => $status,
        ]);
    }

    public function test_semua_role_bisa_buka_jadwal_bidan(): void
    {
        foreach (['pasien@klinik.test', 'petugas@klinik.test', 'owner@klinik.test'] as $email) {
            $this->actingAs(User::where('email', $email)->first())
                ->get(route('schedule.practitioners', ['date' => $this->date]))
                ->assertOk()->assertSee('Bd. Rina');
        }
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get(route('schedule.practitioners'))->assertRedirect(route('login'));
    }

    public function test_pasien_tidak_melihat_data_pasien_lain(): void
    {
        $rina = User::where('email', 'pasien@klinik.test')->first();
        $lain = User::create(['name' => 'Siti Rahasia', 'phone' => '081399999999', 'email' => 's@x.test', 'password' => 'x', 'role' => 'patient', 'nik' => '3273015501950002', 'birth_date' => '1990-05-05', 'address' => 'Jl. Contoh No. 1 Bandung']);
        $this->book($rina, '09:00');
        $this->book($lain, '10:00');

        $res = $this->actingAs($rina)->get(route('schedule.practitioners', ['date' => $this->date]));
        $res->assertOk()->assertSee('Booking Bunda')->assertSee('Sudah dibooking pasien lain')
            ->assertDontSee('Siti Rahasia')->assertDontSee('081399999999');
    }

    public function test_petugas_melihat_nama_dan_status_pasien(): void
    {
        $lain = User::create(['name' => 'Siti Rahasia', 'phone' => '081399999999', 'email' => 's@x.test', 'password' => 'x', 'role' => 'patient', 'nik' => '3273015501950002', 'birth_date' => '1990-05-05', 'address' => 'Jl. Contoh No. 1 Bandung']);
        $this->book($lain, '10:00');

        $this->actingAs(User::where('email', 'petugas@klinik.test')->first())
            ->get(route('schedule.practitioners', ['date' => $this->date]))
            ->assertOk()->assertSee('Siti Rahasia')->assertSee('Menunggu konfirmasi');
    }

    public function test_pencarian_hari_lain_dan_tanggal_salah_ditolak(): void
    {
        $u = User::where('email', 'pasien@klinik.test')->first();
        $this->actingAs($u)->get(route('schedule.practitioners', ['date' => 'bukan-tanggal']))->assertSessionHasErrors('date');
        // Minggu: bidan tidak praktik
        $this->actingAs($u)->get(route('schedule.practitioners', ['date' => today()->next('sunday')->toDateString()]))
            ->assertOk()->assertSee('Tidak praktik hari ini');
    }

    public function test_konfirmasi_mengirim_wa_berisi_tanggal_jam_bidan_dan_konsultasi(): void
    {
        $pasien = User::where('email', 'pasien@klinik.test')->first();
        $b = $this->book($pasien, '09:00');

        $captured = null;
        $this->mock(NotificationApi::class, function ($m) use (&$captured) {
            $m->shouldReceive('sendEmail')->andReturn(true);
            $m->shouldReceive('sendWhatsApp')->once()->andReturnUsing(function ($phone, $text) use (&$captured) {
                $captured = [$phone, $text];
                return true;
            });
        });

        $this->actingAs(User::where('email', 'petugas@klinik.test')->first())
            ->post(route('admin.bookings.confirm', $b))->assertRedirect();

        $this->assertSame('confirmed', $b->fresh()->status);
        [$phone, $text] = $captured;
        $this->assertSame($pasien->phone, $phone);
        $this->assertStringContainsString('DIKONFIRMASI', $text);
        $this->assertStringContainsString('09:00 WIB', $text);
        $this->assertStringContainsString('Bd. Rina', $text);
        $this->assertStringContainsString($b->service->name, $text);
        $this->assertStringContainsString($b->booking_date->translatedFormat('l, j F Y'), $text);
    }
}
