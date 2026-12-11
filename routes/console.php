<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cek aturan di menu Pengingat tiap 5 menit; jam kirim mengikuti pengaturan, bukan jam tetap
Schedule::command('bookings:send-reminders')->everyFiveMinutes()->withoutOverlapping();
