<?php

namespace Tests\Feature;

use App\Models\{Clinic, Plan, User};
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAccessTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $a;
    private Clinic $b;
    private User $sa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->a = Tenant::clinic();
        $this->b = Clinic::create(['name' => 'Klinik B', 'slug' => 'klinik-b', 'status' => 'active', 'plan_id' => Plan::value('id')]);
        Tenant::set(null);
        $this->sa = User::where('role', 'superadmin')->firstOrFail();
    }

    private function account(string $email): User
    {
        return User::withoutGlobalScopes()->where('email', $email)->firstOrFail();
    }

    private function masuk(Clinic $c, string $login, string $as, ?string $password = null)
    {
        auth()->forgetGuards();

        return $this->post($c->url . '/masuk', ['login' => $login, 'password' => $password ?? env('SEED_PASSWORD', 'ChangeMe!2026'), 'sebagai' => $as]);
    }

    public function test_super_admin_login_sungguhan_lalu_masuk_sebagai_owner_dan_kembali(): void
    {
        $this->post('/platform/masuk', ['email' => $this->sa->email, 'password' => env('SEED_PASSWORD', 'ChangeMe!2026')]);
        auth()->forgetGuards();
        // di halaman klinik, form login tetap muncul (tidak langsung masuk)
        $this->get($this->a->url . '/masuk?sebagai=admin')->assertOk();

        $this->masuk($this->a, $this->sa->email, 'admin')->assertRedirect($this->a->url . '/admin');
        $this->assertAuthenticatedAs($this->account('owner@klinik.test'));
        $this->get($this->a->url . '/admin')->assertOk()->assertSee('Super Admin sedang masuk sebagai');

        $this->post('/platform/kembali')->assertRedirect(route('platform.clinics.open', $this->a->id));
        $this->assertAuthenticatedAs($this->sa);
    }

    public function test_tombol_keluar_saat_menjadi_owner_kembali_ke_platform(): void
    {
        $this->masuk($this->a, $this->sa->email, 'admin');
        $this->post($this->a->url . '/keluar')->assertRedirect(route('platform.clinics.open', $this->a->id));
        $this->assertAuthenticatedAs($this->sa);
    }

    public function test_super_admin_hanya_lewat_pintu_admin_dan_harus_sandi_benar(): void
    {
        foreach (['petugas', 'pasien'] as $door) {
            $this->masuk($this->a, $this->sa->email, $door)->assertSessionHasErrors('login');
            $this->assertGuest();
        }
        $this->masuk($this->a, $this->sa->email, 'admin', 'salah-sandi')->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->masuk($this->b, $this->sa->email, 'admin')->assertSessionHasErrors('login'); // klinik B belum punya Owner
        $this->assertGuest();
    }

    public function test_akun_klinik_hanya_bisa_masuk_di_kliniknya(): void
    {
        foreach (['owner@klinik.test' => 'admin', 'petugas@klinik.test' => 'petugas', 'pasien@klinik.test' => 'pasien'] as $email => $door) {
            $this->masuk($this->b, $email, $door)->assertSessionHasErrors('login');
            $this->assertGuest();
            $this->masuk($this->a, $email, $door)->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($this->account($email));
            auth()->logout();
        }
        $this->post('/platform/kembali')->assertForbidden();
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->masuk($this->a, $this->sa->email, 'admin', 'salah');
        }
        $this->masuk($this->a, $this->sa->email, 'admin')->assertSessionHasErrors('login'); // sandi benar pun harus menunggu
        $this->assertGuest();
    }

    public function test_super_admin_mengelola_akun_per_klinik(): void
    {
        $this->actingAs($this->sa);
        $base = "/platform/klinik/{$this->b->id}/akun";

        foreach (['admin', 'petugas', 'pasien'] as $k) {
            $this->get("{$base}?kelompok={$k}")->assertOk()->assertDontSee('owner@klinik.test');
            $this->get("{$base}/tambah?kelompok={$k}")->assertOk();
        }
        $this->get("/platform/klinik/{$this->b->id}/buka")->assertOk()->assertSee('Belum ada akun admin');

        $this->post("{$base}?kelompok=admin", ['role' => 'owner', 'name' => 'Owner B', 'email' => 'ob@x.test', 'phone' => '081311112222', 'employee_id' => 'B-001', 'password' => 'rahasia123'])
            ->assertSessionHasNoErrors()->assertRedirect(route('platform.users.index', ['kid' => $this->b->id, 'kelompok' => 'admin']));
        $new = $this->account('ob@x.test');
        $this->assertSame($this->b->id, $new->clinic_id);

        $this->get("{$base}/{$new->id}/edit?kelompok=admin")->assertOk()->assertSee('Owner B');
        // satu-satunya Owner tidak boleh dihapus
        $this->delete("{$base}/{$new->id}?kelompok=admin")->assertSessionHasErrors('user');
    }

    public function test_akun_klinik_lain_tidak_bisa_disentuh_lewat_url(): void
    {
        $patient = $this->account('pasien@klinik.test');
        $this->actingAs($this->sa);
        $base = "/platform/klinik/{$this->b->id}/akun/{$patient->id}";

        $this->get("{$base}/edit?kelompok=pasien")->assertNotFound();
        $this->delete("{$base}?kelompok=pasien")->assertNotFound();
        $this->post("{$base}/blacklist?kelompok=pasien", ['reason' => 'coba'])->assertNotFound();
        $this->assertFalse($patient->fresh()->trashed());
    }
}
