<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use RefreshDatabase;

    private array $valid = [
        'name' => 'Dewi Lestari', 'email' => 'dewi@x.test', 'phone' => '081355550000', 'password' => 'rahasia123',
        'nik' => '3273015501900003', 'birth_date' => '1990-01-15', 'address' => 'Jl. Kenanga No. 5, Bandung',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_daftar_wajib_nik_tanggal_lahir_alamat(): void
    {
        $this->post('/daftar', ['name' => 'X', 'email' => 'x@x.test', 'phone' => '081300001111', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['nik', 'birth_date', 'address']);
    }

    public function test_daftar_berhasil_dan_nik_tersimpan_terenkripsi(): void
    {
        $this->post('/daftar', $this->valid)->assertRedirect(route('home'));

        $u = User::where('email', 'dewi@x.test')->first();
        $this->assertSame('3273015501900003', $u->nik);                       // terbaca lewat model
        $raw = DB::table('users')->where('id', $u->id)->value('nik');
        $this->assertStringNotContainsString('3273015501900003', $raw);       // di database bukan plaintext
        $this->assertSame(User::hashNik('3273015501900003'), $u->nik_hash);
        $this->assertSame('3273••••••••0003', $u->nik_masked);
    }

    public function test_nik_harus_16_digit_dan_tidak_boleh_kembar(): void
    {
        $this->post('/daftar', ['nik' => '123'] + $this->valid)->assertSessionHasErrors('nik');
        $this->post('/daftar', ['nik' => '3273-0155-0190-0003'] + $this->valid)->assertRedirect(route('home')); // tanda baca dibuang
        auth()->logout();
        $this->post('/daftar', ['email' => 'lain@x.test', 'phone' => '081377770000'] + $this->valid)->assertSessionHasErrors('nik');
    }

    public function test_tanggal_lahir_masa_depan_ditolak(): void
    {
        $this->post('/daftar', ['birth_date' => today()->addDay()->toDateString()] + $this->valid)->assertSessionHasErrors('birth_date');
    }

    public function test_pasien_lama_tanpa_nik_diarahkan_lengkapi_data_lalu_bebas(): void
    {
        $u = User::create(['name' => 'Lama', 'phone' => '081399990000', 'email' => 'lama@x.test', 'password' => 'x', 'role' => 'patient']);
        $this->actingAs($u)->get('/')->assertRedirect(route('profile.form'));
        $this->get(route('profile.form'))->assertOk()->assertSee('Lengkapi data diri');

        $this->post(route('profile.save'), ['phone' => '081399990000', 'nik' => '3273015501900009', 'birth_date' => '1992-02-02', 'address' => 'Jl. Baru 1 Bandung'])
            ->assertRedirect(route('home'));
        $this->get('/')->assertOk();
    }

    public function test_petugas_tanpa_nik_tidak_dipaksa(): void
    {
        $this->actingAs(User::where('email', 'petugas@klinik.test')->first())->get('/admin')->assertOk();
    }

    public function test_admin_cari_pasien_lewat_nik_dan_nik_utuh_tidak_tampil_di_daftar(): void
    {
        $this->actingAs(User::where('email', 'petugas@klinik.test')->first());
        $this->get('/admin/pasien?q=3273015501950001')->assertOk()->assertSee('Rina Putri')->assertSee('3273••••••••0001');
        $this->get('/admin/pasien')->assertOk()->assertSee('3273••••••••0001')->assertDontSee('3273015501950001');   // daftar tidak membuka NIK utuh
        $this->get('/admin/pasien?q=1111111111111111')->assertOk()->assertDontSee('Rina Putri');
    }

    public function test_admin_wajib_nik_pasien_dan_nik_karyawan_petugas(): void
    {
        $this->actingAs(User::where('email', 'owner@klinik.test')->first());
        $base = ['name' => 'Baru', 'phone' => '081311112222', 'email' => 'baru@x.test', 'password' => 'rahasia123'];

        $this->post('/admin/pasien', $base)->assertSessionHasErrors('nik');
        // Menu Petugas tidak menerima pasien sama sekali (pasien hanya di menu Pasien)
        $this->post('/admin/petugas', $base + ['role' => 'patient'])->assertSessionHasErrors('role');
        // Petugas wajib NIK Karyawan (bukan NIK 16 digit)
        $staf = ['name' => 'Staf', 'phone' => '081311113333', 'email' => 'staf@x.test', 'password' => 'rahasia123', 'role' => 'staff'];
        $this->post('/admin/petugas', $staf)->assertSessionHasErrors('employee_id');
        $this->post('/admin/petugas', $staf + ['employee_id' => 'a b'])->assertSessionHasErrors('employee_id'); // spasi tidak boleh
        $this->post('/admin/petugas', $staf + ['employee_id' => 'kln-777'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'staf@x.test', 'role' => 'staff', 'employee_id' => 'KLN-777']); // otomatis huruf besar

        // tidak boleh kembar di klinik yang sama
        $this->post('/admin/petugas', ['name' => 'Lain', 'phone' => '081311114444', 'email' => 'lain@x.test', 'password' => 'rahasia123', 'role' => 'staff', 'employee_id' => 'KLN-777'])
            ->assertSessionHasErrors('employee_id');
    }

    public function test_petugas_lama_tanpa_nik_karyawan_diarahkan_lengkapi_data_lalu_bebas(): void
    {
        $u = User::create(['name' => 'Staf Lama', 'phone' => '081399990123', 'email' => 'stafl@x.test', 'password' => 'x', 'role' => 'staff']);
        $this->actingAs($u)->get('/admin')->assertRedirect(route('profile.form'));
        $this->get(route('profile.form'))->assertOk()->assertSee('NIK Karyawan');

        $this->post(route('profile.save'), ['phone' => '081399990123'])->assertSessionHasErrors('employee_id');
        $this->post(route('profile.save'), ['phone' => '081399990123', 'employee_id' => 'stf-01'])->assertRedirect(route('home'));
        $this->assertSame('STF-01', $u->fresh()->employee_id);
        $this->get('/admin')->assertOk();
    }

    public function test_super_admin_tidak_diminta_nik_karyawan(): void
    {
        $sa = new User(['name' => 'SA', 'phone' => '081200000555', 'email' => 'sa2@x.test', 'password' => 'rahasia123', 'role' => 'superadmin']);
        $sa->save();
        $this->assertFalse($sa->needsProfile());
    }
}
