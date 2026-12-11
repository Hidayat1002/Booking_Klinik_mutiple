<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Console\Command;

class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform:create-admin {email} {--name=Super Admin} {--phone=081200000099}';
    protected $description = 'Buat / reset akun Super Admin TemuBunda (tanpa klinik)';

    public function handle(): int
    {
        Tenant::set(null);
        $password = $this->secret('Kata sandi (min. 8 karakter)');

        if (strlen((string) $password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');
            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $this->argument('email'), 'role' => 'superadmin'],
            ['name' => $this->option('name'), 'phone' => $this->option('phone'), 'password' => $password]
        );
        $this->info('Super Admin siap. Masuk di /platform/masuk');

        return self::SUCCESS;
    }
}
