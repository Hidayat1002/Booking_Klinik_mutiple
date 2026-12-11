<?php

namespace App\Http\Controllers;

use App\Models\{Announcement, Booking, ClinicClosure, Schedule, Service};
use App\Support\ClinicHours;

class HomeController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        // Belum masuk -> halaman awal (logo, poster, ajakan daftar)
        if (! $user) {
            return $this->landing();
        }

        if ($user->needsProfile()) {
            return redirect()->route('profile.form');
        }

        // Owner, petugas, dan bidan langsung ke dashboard masing-masing
        if ($user->isBackoffice()) {
            return redirect()->route($user->homeRoute());
        }

        [$open, $hours] = $this->clinicHours();
        $next = Booking::with('service')->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', '>=', today())
            ->orderBy('booking_date')->orderBy('booking_time')->first();
        $announcement = Announcement::whereNotNull('published_at')->latest('published_at')->latest('id')->first();

        // Layanan yang dilayani klinik (tampil di dashboard pasien)
        $services = Service::where('is_active', true)->orderBy('name')->get();

        return view('home', compact('open', 'hours', 'next', 'announcement', 'services'));
    }

    /**
     * Portal klinik: pintu masuk per peran (Admin, Petugas/Bidan, Pasien) setelah klinik dipilih
     * dari dashboard platform. Akun yang sudah masuk langsung diarahkan ke beranda masing-masing.
     */
    public function portal()
    {
        // Akun klinik yang sudah masuk langsung ke berandanya; Super Admin tetap boleh melihat portal
        if (auth()->check() && auth()->user()->role !== 'superadmin') {
            return redirect()->route('home');
        }

        return view('tenant.portal', [
            'clinic'       => \App\Support\Tenant::clinic(),
            'fromPlatform' => (bool) session('from_platform'),
        ]);
    }

    private function landing()
    {
        [$open, $hours] = $this->clinicHours();

        return view('landing', [
            'open'         => $open,
            'hours'        => $hours,
            'services'     => Service::where('is_active', true)->orderBy('name')->get(),
            'announcement' => Announcement::whereNotNull('published_at')->latest('published_at')->latest('id')->first(),
        ]);
    }

    /**
     * Jam kerja klinik 08.00 - 21.00 WIB (config/clinic.php).
     * Hari tanpa jadwal praktik bidan tampil "Libur hari ini"; libur klinik juga dianggap tutup.
     *
     * @return array{0: bool, 1: string} [buka sekarang?, teks jam kerja hari ini]
     */
    private function clinicHours(): array
    {
        $hasPractice = ! ClinicHours::isClosedDay(now()->dayOfWeekIso) && Schedule::where('day_of_week', now()->dayOfWeekIso)->exists();
        $closure     = ClinicClosure::whereDate('date', today())->exists();

        $open  = $hasPractice && ! $closure && ClinicHours::isOpenNow();
        $hours = $hasPractice && ! $closure ? ClinicHours::label() : 'Libur hari ini';

        return [$open, $hours];
    }
}
