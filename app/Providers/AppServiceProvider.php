<?php

namespace App\Providers;

use App\Models\NotificationLog;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Login apa pun menghapus status "masuk sebagai" yang tertinggal di sesi
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, fn () => session()->forget('impersonation'));
        // Peringatan "notifikasi WhatsApp gagal" tampil di semua halaman untuk Owner & Petugas
        View::composer('layouts.app', function ($view) {
            $user  = auth()->user();
            $count = 0;

            if ($user && in_array($user->role, ['owner', 'staff'], true)) {
                try {
                    $count = NotificationLog::outstandingFailureCount();
                } catch (\Throwable $e) {
                    $count = 0; // tabel belum dimigrasi: jangan sampai halaman error
                }
            }

            $view->with('notifFailCount', $count);
        });
    }
}
