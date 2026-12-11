<?php

namespace Tests\Feature;

use App\Models\{Booking, Practitioner, Service, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $pasien;
    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pasien = User::where('email', 'pasien@klinik.test')->first();
        $this->date   = today()->addDays(3)->toDateString();
        // pastikan hari itu bukan Minggu (tidak praktik)
        if (today()->addDays(3)->isSunday()) $this->date = today()->addDays(4)->toDateString();
    }

    private function makeBooking(string $date, string $time = '10:00'): Booking
    {
        return Booking::create([
            'code' => 'BK-' . strtoupper(\Illuminate\Support\Str::random(6)), 'user_id' => $this->pasien->id,
            'service_id' => Service::first()->id, 'practitioner_id' => Practitioner::first()->id,
            'booking_date' => $date, 'booking_time' => $time, 'status' => 'confirmed',
        ]);
    }

    public function test_halaman_alur_booking_tampil(): void
    {
        $svc = Service::first();
        $this->actingAs($this->pasien);
        $this->get(route('home'))->assertOk()->assertSee('Bunda Rina');
        $this->get(route('booking.services'))->assertOk()->assertSee('Langkah 1 dari 3');
        $this->get(route('booking.slots', [$svc, 'date' => $this->date]))->assertOk()->assertSee('Langkah 2 dari 3')->assertSee('Jam tersedia');
        $this->get(route('booking.confirm', ['service' => $svc->id, 'date' => $this->date, 'time' => '10:00']))->assertOk()->assertSee('Langkah 3 dari 3');
    }

    public function test_tanggal_tidak_valid_di_halaman_jam_ditolak_bukan_error_500(): void
    {
        $this->actingAs($this->pasien)->get(route('booking.slots', [Service::first(), 'date' => 'ngawur']))->assertSessionHasErrors('date');
    }

    public function test_pasien_bisa_membatalkan_dan_slot_terbuka_lagi(): void
    {
        $b = $this->makeBooking($this->date);
        $this->actingAs($this->pasien);

        $this->get(route('booking.cancel.form', $b))->assertOk()->assertSee('Batalkan booking?');
        $this->post(route('booking.cancel', $b), ['reason' => 'Sedang sakit', 'note' => 'demam'])->assertRedirect(route('booking.show', $b));

        $b->refresh();
        $this->assertSame('cancelled', $b->status);
        $this->assertSame('Sedang sakit — demam', $b->cancel_reason);
        $this->get(route('booking.show', $b))->assertOk()->assertSee('Booking dibatalkan');
    }

    public function test_alasan_batal_di_luar_pilihan_ditolak(): void
    {
        $b = $this->makeBooking($this->date);
        $this->actingAs($this->pasien)->post(route('booking.cancel', $b), ['reason' => 'asal'])->assertSessionHasErrors('reason');
        $this->assertSame('confirmed', $b->fresh()->status);
    }

    public function test_batal_hari_h_dan_booking_orang_lain_ditolak(): void
    {
        $hariIni = $this->makeBooking(today()->toDateString());
        $this->actingAs($this->pasien)->get(route('booking.cancel.form', $hariIni))->assertForbidden();

        $lain = User::create(['name' => 'Lain', 'phone' => '081300000001', 'email' => 'l@x.test', 'password' => 'x', 'role' => 'patient', 'nik' => '3273015501950002', 'birth_date' => '1990-05-05', 'address' => 'Jl. Contoh No. 1 Bandung']);
        $b = $this->makeBooking($this->date);
        $this->actingAs($lain)->post(route('booking.cancel', $b), ['reason' => 'Sedang sakit'])->assertForbidden();
    }

    public function test_tab_jadwal_bunda(): void
    {
        $this->makeBooking($this->date);
        $this->actingAs($this->pasien);
        $this->get(route('booking.index'))->assertOk()->assertSee('Akan datang');
        $this->get(route('booking.index', ['tab' => 'riwayat']))->assertOk()->assertSee('Belum ada riwayat');
    }
}
