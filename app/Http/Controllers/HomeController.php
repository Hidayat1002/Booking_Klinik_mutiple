<?php

namespace App\Http\Controllers;

use App\Models\{Announcement, Booking, ClinicClosure, Practitioner, Schedule, Service};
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

        if ($user->needsProfile() && ! \App\Support\Impersonation::active()) {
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
            'fromPlatform' => (bool) session('from_platform'),
        ] + $this->profile());
    }

    private function landing()
    {
        [$open, $hours] = $this->clinicHours();

        return view('landing', [
            'open'         => $open,
            'hours'        => $hours,
            'announcement' => Announcement::whereNotNull('published_at')->latest('published_at')->latest('id')->first(),
        ] + $this->profile());
    }

    /** Profil klinik aktif untuk halaman depan & portal (semua query otomatis terbatas pada klinik ini). */
    private function profile(): array
    {
        $practitioners = Practitioner::where('is_active', true)
            ->with(['schedules' => fn($q) => $q->orderBy('day_of_week')->orderBy('start_time')])
            ->orderBy('name')->get()
            ->map(fn($p) => [
                'name'     => $p->full_name,
                'initial'  => mb_strtoupper(mb_substr($p->name, 0, 1)),
                'schedule' => $this->scheduleLines($p->schedules),
            ]);

        return [
            'clinic'        => \App\Support\Tenant::clinic(),
            'services'      => Service::where('is_active', true)->orderBy('name')->get(),
            'practitioners' => $practitioners,
            'hoursLabel'    => ClinicHours::label(),
            'closedLabel'   => ClinicHours::closedDaysLabel(),
        ];
    }

    /** Hari berurutan dengan jam sama digabung: "Senin–Jumat · 08:00–16:00" */
    private function scheduleLines($schedules): array
    {
        $groups = [];
        foreach ($schedules as $s) {
            $time = substr($s->start_time, 0, 5) . '–' . substr($s->end_time, 0, 5);
            $day  = (int) $s->day_of_week;
            $last = array_key_last($groups[$time] ?? []);
            if ($last !== null && $groups[$time][$last][1] === $day - 1) {
                $groups[$time][$last][1] = $day;
            } else {
                $groups[$time][] = [$day, $day];
            }
        }

        $lines = [];
        foreach ($groups as $time => $ranges) {
            $days = array_map(fn($r) => ClinicHours::DAY_NAMES[$r[0]] . ($r[1] > $r[0] ? '–' . ClinicHours::DAY_NAMES[$r[1]] : ''), $ranges);
            $lines[] = implode(', ', $days) . ' · ' . $time;
        }

        return $lines;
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
