<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tentukan klinik dari URL sebelum middleware lain (session, binding) berjalan
        $middleware->web(prepend: [\App\Http\Middleware\SetCurrentClinic::class], append: [\App\Http\Middleware\AddLogContext::class]);

        // Sudah login tapi membuka halaman tamu (/masuk, /daftar): arahkan ke tempat yang benar
        $middleware->redirectUsersTo(function (Request $request) {
            if ($request->user()?->role === 'superadmin') {
                return route('platform.dashboard');
            }

            return \App\Support\Tenant::id() ? route('home') : url('/');
        });

        $middleware->alias([
            'platform.clinic' => \App\Http\Middleware\UsePlatformClinic::class,
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
            'not.blacklisted' => \App\Http\Middleware\EnsureNotBlacklisted::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 419 (sesi/CSRF kedaluwarsa) -> kembali ke login dengan pesan ramah
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            return redirect()->route(\App\Support\Tenant::id() ? 'login' : 'platform.login')
                ->withInput($request->except('password', '_token'))
                ->withErrors(['login' => 'Sesi habis. Silakan coba lagi.']);
        });
    })->create();
