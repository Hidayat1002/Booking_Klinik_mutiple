<?php

namespace Tests;

use App\Support\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Slug klinik demo dari DatabaseSeeder */
    protected string $clinicSlug = 'klinik-demo';

    protected function setUp(): void
    {
        parent::setUp();

        // Tenant bersifat static: pastikan tiap tes mulai tanpa klinik aktif
        Tenant::set(null);
    }

    /**
     * Tes lama menulis URL seperti '/admin/booking'. Sekarang semua route klinik berawalan
     * /{slug-klinik}, jadi URL relatif otomatis diberi awalan klinik demo.
     * URL penuh (hasil route()) dan route platform / Google dibiarkan.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (is_string($uri) && str_starts_with($uri, '/') && $uri !== '/up'
            && ! preg_match('#^/(platform|auth)(/|$|\?)#', $uri)
            && ! str_starts_with($uri, '/' . $this->clinicSlug)) {
            $uri = '/' . $this->clinicSlug . ($uri === '/' ? '' : $uri);
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
