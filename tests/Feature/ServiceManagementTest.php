<?php

namespace Tests\Feature;

use App\Models\{Booking, Practitioner, Service, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->first());
    }

    public function test_petugas_dan_admin_bisa_buka_pasien_tidak(): void
    {
        foreach (['petugas@klinik.test', 'owner@klinik.test'] as $e) {
            $this->as($e)->get(route('admin.services.index'))->assertOk()->assertSee('Data Layanan');
        }
        $this->as('pasien@klinik.test')->get(route('admin.services.index'))->assertForbidden();
    }

    public function test_menu_layanan_dan_pengingat_ada_di_navbar_petugas_dan_admin(): void
    {
        foreach (['petugas@klinik.test', 'owner@klinik.test'] as $e) {
            $this->as($e)->get('/admin')->assertOk()->assertSee('Layanan')->assertSee('Pengingat')
                ->assertSee(route('admin.reminders.index'), false)->assertSee(route('admin.services.index'), false);
        }
    }

    public function test_tambah_layanan_harga_berformat_titik_dan_nama_kembar_ditolak(): void
    {
        $this->as('petugas@klinik.test');
        $this->post(route('admin.services.store'), ['name' => 'Senam hamil', 'price' => '85.000', 'duration_minutes' => 45, 'is_active' => 1])
            ->assertRedirect(route('admin.services.index'));
        $this->assertDatabaseHas('services', ['name' => 'Senam hamil', 'price' => 85000, 'is_active' => true]);

        $this->post(route('admin.services.store'), ['name' => 'Senam hamil', 'price' => '1', 'duration_minutes' => 10])->assertSessionHasErrors('name');
        $this->post(route('admin.services.store'), ['name' => 'Murah', 'price' => '', 'duration_minutes' => 10])->assertSessionHasErrors('price');
        $this->post(route('admin.services.store'), ['name' => 'Lama', 'price' => '1', 'duration_minutes' => 2])->assertSessionHasErrors('duration_minutes');
    }

    public function test_layanan_nonaktif_hilang_dari_pasien_dan_tidak_bisa_dibooking(): void
    {
        $svc = Service::where('name', 'KB Suntik')->first();
        $this->as('petugas@klinik.test')->post(route('admin.services.toggle', $svc));
        $this->assertFalse($svc->fresh()->is_active);

        $date = today()->next('monday')->toDateString();
        $this->as('pasien@klinik.test');
        $this->get(route('booking.services'))->assertOk()->assertDontSee('Konsultasi dan suntik kontrasepsi')->assertSee('USG');
        $this->get(route('booking.slots', [$svc, 'date' => $date]))->assertNotFound();
        $this->post(route('booking.store'), ['service' => $svc->id, 'date' => $date, 'time' => '09:00'])->assertNotFound();
    }

    public function test_hapus_diblokir_jika_masih_ada_booking_aktif_lalu_bisa_dipulihkan(): void
    {
        $svc = Service::first();
        $b = Booking::create([
            'code' => 'BK-HAPUS1', 'user_id' => User::where('email', 'pasien@klinik.test')->first()->id, 'service_id' => $svc->id,
            'practitioner_id' => Practitioner::first()->id, 'booking_date' => today()->addDays(2)->toDateString(), 'booking_time' => '09:00', 'status' => 'confirmed',
        ]);

        $this->as('petugas@klinik.test');
        $this->delete(route('admin.services.destroy', $svc))->assertSessionHasErrors('service');
        $this->assertNotSoftDeleted($svc);

        $b->update(['status' => 'cancelled']);
        $this->delete(route('admin.services.destroy', $svc))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($svc);
        $this->assertSame($svc->name, $b->fresh()->service->name);   // riwayat tetap menampilkan nama layanan

        $this->post(route('admin.services.restore', $svc->id))->assertRedirect();
        $this->assertNotSoftDeleted($svc);
    }
}
