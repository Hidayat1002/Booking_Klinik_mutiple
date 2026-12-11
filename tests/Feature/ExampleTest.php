<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_melihat_halaman_awal_dengan_logo_dan_ajakan_daftar(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/')->assertOk()->assertSee('TemuBunda')->assertSee(route('register'), false);
    }
}
