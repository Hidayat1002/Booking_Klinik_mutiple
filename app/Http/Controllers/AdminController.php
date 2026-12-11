<?php

namespace App\Http\Controllers;

use App\Models\{Booking, Practitioner, Schedule, Service};
use App\Services\BookingNotifier;
use App\Support\ClinicHours;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    // Warna grafik per layanan (senada dengan pink brand)
    private const COLORS = ['#c94c73', '#7b5ea7', '#2a9d8f', '#e9a23b', '#4c78c9'];

    // Rentang maksimal grafik mingguan (hari)
    private const MAX_WEEKLY_DAYS = 35;

    private function bookingQuery()
    {
        $q = Booking::with(['service', 'practitioner', 'user', 'notificationLogs'])
            ->orderBy('booking_date')->orderBy('booking_time');

        // Bidan hanya melihat booking miliknya sendiri
        $me = auth()->user();
        if ($me?->isMidwife()) {
            $q->where('practitioner_id', $me->practitioner_id ?? 0);
        }

        return $q;
    }

    /** Bidan hanya boleh memproses booking pasiennya sendiri, walau menebak ID booking lain. */
    private function authorizeBooking(Booking $booking): void
    {
        $me = auth()->user();
        abort_if($me->isMidwife() && (int) $booking->practitioner_id !== (int) $me->practitioner_id, 403, 'Booking ini bukan milik Anda.');
    }

    public function dashboard(Request $r)
    {
        $r->validate([
            'date'   => 'nullable|date_format:Y-m-d',
            'wfrom'  => 'nullable|date_format:Y-m-d',
            'wto'    => 'nullable|date_format:Y-m-d',
            'months' => 'nullable|in:1,2,3,4,5,6,7,8,9,10,11,12,ytd',
            'mto'    => 'nullable|date_format:Y-m',
        ]);

        $today = today();

        // Harian: satu tanggal
        $date = $r->filled('date') ? Carbon::parse($r->date)->startOfDay() : $today->copy();

        // Mingguan: rentang tanggal bebas (default 7 hari terakhir)
        $wto   = $r->filled('wto') ? Carbon::parse($r->wto)->startOfDay() : $today->copy();
        $wfrom = $r->filled('wfrom') ? Carbon::parse($r->wfrom)->startOfDay() : $wto->copy()->subDays(6);

        // Bulanan: N bulan ke belakang dari bulan akhir (default 6 bulan sampai bulan ini)
        $months = (string) $r->query('months', '6');
        $mto    = $r->filled('mto') ? Carbon::createFromFormat('!Y-m', $r->mto) : $today->copy()->startOfMonth();
        $mEnd   = $mto->copy()->endOfMonth();
        $mStart = $months === 'ytd'
            ? $mto->copy()->startOfYear()
            : $mto->copy()->startOfMonth()->subMonthsNoOverflow(((int) $months) - 1);

        // Angka ringkasan (booking dibatalkan tidak dihitung)
        $stats = [
            'total'    => Booking::where('status', '!=', 'cancelled')->count(),
            'today'    => Booking::where('status', '!=', 'cancelled')->whereDate('booking_date', $today)->count(),
            'upcoming' => Booking::where('status', '!=', 'cancelled')->whereDate('booking_date', '>', $today)->count(),
            'pending'  => Booking::where('status', 'pending')->whereDate('booking_date', '>=', $today)->count(),
        ];

        // Booking yang perlu tindakan (konfirmasi / tolak)
        $pending = $this->bookingQuery()->where('status', 'pending')
            ->whereDate('booking_date', '>=', $today)->get();

        // Semua booking dari hari ini ke depan, dikelompokkan per tanggal
        $upcomingByDate = $this->bookingQuery()
            ->whereNotIn('status', ['cancelled', 'pending'])   // yang menunggu konfirmasi diproses di menu Booking
            ->whereDate('booking_date', '>=', $today)
            ->get()
            ->groupBy(fn($b) => $b->booking_date->toDateString());

        // Pelayanan hari ini: pasien yang SUDAH dikonfirmasi (konfirmasi dilakukan di menu Booking)
        $todayBookings = $this->bookingQuery()->whereIn('status', ['confirmed', 'checked_in', 'done', 'no_show'])
            ->whereDate('booking_date', $today)->get();
        $todayStats = [
            'total'   => $todayBookings->count(),
            'waiting' => $todayBookings->where('status', 'confirmed')->count(),
            'serving' => $todayBookings->where('status', 'checked_in')->count(),
            'done'    => $todayBookings->where('status', 'done')->count(),
            'no_show' => $todayBookings->where('status', 'no_show')->count(),
        ];

        $dates = $upcomingByDate->keys();
        $rangeStart = $dates->isEmpty() ? null : Carbon::parse($dates->first());
        $rangeEnd   = $dates->isEmpty() ? null : Carbon::parse($dates->last());

        $schedules = Schedule::with('practitioner')
            ->where('day_of_week', $today->dayOfWeekIso)->orderBy('start_time')->get();

        // === Data untuk tampilan Dashboard Petugas ===
        // Jadwal pasien hari ini: semua status (termasuk menunggu jawaban dan dibatalkan)
        $todaySchedule = $this->bookingQuery()->whereDate('booking_date', $today)->get();

        // Booking 6 bulan terakhir (tanpa yang dibatalkan), tidak terpengaruh filter grafik lama
        $chartStart = $today->copy()->startOfMonth()->subMonthsNoOverflow(5);
        $chartRows  = Booking::where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$chartStart->toDateString(), $today->copy()->endOfMonth()->toDateString()])
            ->get(['booking_date']);
        $chart6 = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $chartStart->copy()->addMonthsNoOverflow($i);
            $chart6[] = [
                'label'   => $m->copy()->locale('id')->translatedFormat('M'),
                'value'   => $chartRows->filter(fn($b) => $b->booking_date->format('Y-m') === $m->format('Y-m'))->count(),
                'current' => $i === 5,
            ];
        }

        // Bidan lain yang tidak praktik hari ini: tampilkan hari praktiknya
        $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $practisingToday = Schedule::where('day_of_week', $today->dayOfWeekIso)->pluck('practitioner_id')->all();
        $otherPractice = Schedule::with('practitioner')
            ->where('day_of_week', '!=', $today->dayOfWeekIso)
            ->get()
            ->filter(fn($sch) => $sch->practitioner && ! in_array($sch->practitioner_id, $practisingToday, true))
            ->groupBy('practitioner_id')
            ->map(fn($g) => [
                'name' => $g->first()->practitioner->full_name,
                'days' => $g->pluck('day_of_week')->unique()->sort()->map(fn($d) => $dayNames[$d])->implode(', '),
            ])
            ->values();

        // Pengingat WhatsApp otomatis (Fonnte) aktif atau belum
        $waActive = (bool) config('services.fonnte.enabled') && filled(config('services.fonnte.token'));

        // Statistik grafik
        $services = Service::orderBy('id')->get(['id', 'name']);
        $daily    = $this->dailyStats($date, $services);
        $weekly   = $this->weeklyStats($wfrom, $wto, $services);
        $monthly  = $this->monthlyStats($mStart, $mEnd, $services);

        return view('admin.dashboard', compact(
            'today',
            'date',
            'months',
            'mto',
            'stats',
            'pending',
            'upcomingByDate',
            'rangeStart',
            'rangeEnd',
            'schedules',
            'todayBookings',
            'todayStats',
            'todaySchedule',
            'chart6',
            'otherPractice',
            'waActive',
            'daily',
            'weekly',
            'monthly'
        ));
    }

    /**
     * Hitung jumlah booking per layanan untuk tiap "bucket" (jam / hari / bulan).
     * Mengembalikan [series, totals].
     */
    private function buildSeries($services, array $buckets, $rows, callable $bucketOf): array
    {
        $series = [];
        foreach ($services as $i => $s) {
            $mine = $rows->where('service_id', $s->id);
            $series[] = [
                'name'  => $s->name,
                'color' => self::COLORS[$i % count(self::COLORS)],
                'data'  => array_map(
                    fn($b) => $mine->filter(fn($row) => $bucketOf($row) === $b)->count(),
                    $buckets
                ),
            ];
        }

        $totals = [];
        foreach (array_keys($buckets) as $k) {
            $totals[] = array_sum(array_column(array_column($series, 'data'), $k));
        }

        return [$series, $totals];
    }

    // Per jam, untuk satu tanggal
    private function dailyStats(Carbon $date, $services): array
    {
        $rows = Booking::where('status', '!=', 'cancelled')
            ->whereDate('booking_date', $date->toDateString())
            ->get(['service_id', 'booking_time']);

        // Rentang jam: jam kerja klinik (08.00 - 21.00 WIB),
        // diperluas kalau ada booking di luar rentang itu
        $open  = (int) substr(ClinicHours::open(), 0, 2);
        $close = (int) ceil((int) substr(ClinicHours::close(), 0, 2) + ((int) substr(ClinicHours::close(), 3, 2) > 0 ? 1 : 0));
        $used  = $rows->map(fn($b) => (int) substr($b->booking_time, 0, 2));

        $first = min($open, $used->min() ?? $open);
        $last  = max($close - 1, $used->max() ?? ($close - 1), $first);

        $hours  = range($first, $last);
        $labels = array_map(fn($h) => sprintf('%02d:00', $h), $hours);

        [$series, $totals] = $this->buildSeries(
            $services,
            $hours,
            $rows,
            fn($b) => (int) substr($b->booking_time, 0, 2)
        );

        return ['labels' => $labels, 'series' => $series, 'totals' => $totals, 'sum' => array_sum($totals)];
    }

    // Per hari, untuk rentang tanggal bebas (maks. 35 hari)
    private function weeklyStats(Carbon $from, Carbon $to, $services): array
    {
        $from = $from->copy()->startOfDay();
        $to   = $to->copy()->startOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        $capped = false;
        if ($from->diffInDays($to) > self::MAX_WEEKLY_DAYS - 1) {
            $from   = $to->copy()->subDays(self::MAX_WEEKLY_DAYS - 1);
            $capped = true;
        }

        $dayCount = (int) $from->diffInDays($to) + 1;

        $rows = Booking::where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])
            ->get(['service_id', 'booking_date']);

        $fmt = $dayCount > 14 ? 'j M' : 'D, j M';
        $days = [];
        $labels = [];
        foreach (CarbonPeriod::create($from, $to) as $d) {
            $days[]   = $d->toDateString();
            $labels[] = $d->translatedFormat($fmt);
        }

        [$series, $totals] = $this->buildSeries(
            $services,
            $days,
            $rows,
            fn($b) => $b->booking_date->toDateString()
        );

        return [
            'from' => $from,
            'to' => $to,
            'days' => $dayCount,
            'capped' => $capped,
            'labels' => $labels,
            'series' => $series,
            'totals' => $totals,
            'sum' => array_sum($totals),
        ];
    }

    // Per bulan, untuk rentang bulan yang sudah dihitung di dashboard()
    private function monthlyStats(Carbon $start, Carbon $end, $services): array
    {
        $rows = Booking::where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()])
            ->get(['service_id', 'booking_date']);

        $keys = [];
        $labels = [];
        for ($m = $start->copy(); $m->lte($end); $m->addMonthNoOverflow()) {
            $keys[]   = $m->format('Y-m');
            $labels[] = $m->translatedFormat('M Y');
        }

        [$series, $totals] = $this->buildSeries(
            $services,
            $keys,
            $rows,
            fn($b) => $b->booking_date->format('Y-m')
        );

        return [
            'from' => $start,
            'to' => $end,
            'labels' => $labels,
            'series' => $series,
            'totals' => $totals,
            'sum' => array_sum($totals),
        ];
    }

    public function bookings(Request $r)
    {
        $tab = $r->query('tab', 'pending');
        $q = $this->bookingQuery();

        if ($tab === 'pending') $q->where('status', 'pending');
        elseif ($tab === 'confirmed') $q->where('status', 'confirmed');

        if ($r->filled('date')) {
            $q->whereDate('booking_date', $r->date);
        }
        if ($r->filled('q')) {
            $term = $r->q;
            $q->where(function ($w) use ($term) {
                $w->where('code', 'like', "%{$term}%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"));
            });
        }

        return view('admin.bookings', ['tab' => $tab, 'bookings' => $q->get()]);
    }

    // === DIUBAH: Sekarang kirim WA otomatis via Fonnte (tidak redirect ke wa.me) ===
    public function confirm(Booking $booking, BookingNotifier $notifier)
    {
        $this->authorizeBooking($booking);
        abort_unless($booking->status === 'pending', 422, 'Booking ini sudah diproses.');
        $booking->update(['status' => 'confirmed']);

        // Kirim jadwal final ke pasien via Fonnte (otomatis, tanpa buka WhatsApp)
        $sent = $notifier->confirmed($booking);

        return back()->with('ok', "Booking {$booking->code} dikonfirmasi. "
            . ($sent
                ? 'Notifikasi WhatsApp sudah dikirim ke pasien via Fonnte.'
                : 'Gagal kirim WA. Cek FONNTE_ENABLED / storage/logs/laravel.log.'));
    }

    // === Kirim notifikasi manual / kirim ulang notifikasi yang gagal ===
    // tipe: diterima (booking diterima), konfirmasi, d1 (pengingat H-1), pengingat (pengingat umum)
    public function kirimNotifManual(Booking $booking, $tipe, BookingNotifier $notifier)
    {
        $allowed = $tipe === 'diterima' ? ['pending'] : ['confirmed'];
        if (! in_array($booking->status, $allowed, true)) {
            return back()->with('error', $tipe === 'diterima'
                ? 'Pesan "booking diterima" hanya untuk booking berstatus "Menunggu konfirmasi".'
                : 'Hanya booking berstatus "Dikonfirmasi" yang bisa dikirimi pengingat.');
        }

        switch ($tipe) {
            case 'diterima':
                $sent = $notifier->created($booking);
                $label = 'Booking diterima';
                break;
            case 'konfirmasi':
                $sent = $notifier->sendKonfirmasi($booking);
                $label = 'Konfirmasi';
                break;
            case 'd1':
                $sent = $notifier->sendD1($booking);
                $label = 'Pengingat H-1';
                break;
            case 'pengingat':
                $sent = $notifier->reminder($booking);
                $label = 'Pengingat';
                break;
            default:
                return back()->with('error', 'Tipe notifikasi tidak valid.');
        }

        return back()->with($sent ? 'ok' : 'error', "Pesan {$label} untuk {$booking->code} " . ($sent ? 'berhasil dikirim via Fonnte.' : 'gagal dikirim. Cek token Fonnte / log.'));
    }

    /**
     * Mulai layani (checked_in) / Selesai (done) / Tidak datang (no_show).
     * Hanya booking yang sudah dikonfirmasi dan harinya sudah tiba.
     * "confirmed" di sini = batalkan penandaan "tidak datang" (salah pencet).
     */
    public function progress(Booking $booking, string $to)
    {
        $this->authorizeBooking($booking);

        $allowed = [
            'checked_in' => ['confirmed'],
            'done'       => ['confirmed', 'checked_in'],
            'no_show'    => ['confirmed'],
            'confirmed'  => ['no_show'],
        ];
        abort_unless(isset($allowed[$to]), 404);
        abort_unless(in_array($booking->status, $allowed[$to], true), 422, 'Status booking tidak bisa diubah ke ' . (Booking::LABELS[$to] ?? $to) . '.');
        abort_if($booking->booking_date->isFuture() && ! $booking->booking_date->isToday(), 422, 'Kunjungan belum dimulai.');

        $booking->update(['status' => $to]);

        $msg = $to === 'confirmed'
            ? "Booking {$booking->code}: penandaan tidak datang dibatalkan, status kembali Dikonfirmasi."
            : "Booking {$booking->code}: " . Booking::LABELS[$to] . '.';

        return back()->with('ok', $msg);
    }

    public function reject(Request $r, Booking $booking)
    {
        $this->authorizeBooking($booking);
        abort_unless($booking->status === 'pending', 422, 'Booking ini sudah diproses.');
        $r->validate(['reason' => 'required|string|max:100']);

        // status 'cancelled' otomatis membuka slot lagi (lihat BookingController::slots)
        $booking->update(['status' => 'cancelled', 'cancel_reason' => 'Ditolak klinik: ' . $r->reason]);

        return back()->with('ok', "Booking {$booking->code} ditolak. Slot dibuka lagi.");
    }

    public function edit(Booking $booking)
    {
        return view('admin.edit', [
            'booking'       => $booking->load('user'),
            'services'      => Service::orderBy('name')->get(),
            'practitioners' => Practitioner::orderBy('name')->get(),
        ]);
    }

    public function update(Request $r, Booking $booking, BookingNotifier $notifier)
    {
        $data = $r->validate([
            'service_id'      => ['required', \Illuminate\Validation\Rule::exists('services', 'id')->where('clinic_id', \App\Support\Tenant::id())],
            'practitioner_id' => ['required', \Illuminate\Validation\Rule::exists('practitioners', 'id')->where('clinic_id', \App\Support\Tenant::id())],
            'booking_date'    => 'required|date',
            'booking_time'    => 'required|date_format:H:i',
            'status'          => ['required', Rule::in(array_keys(Booking::LABELS))],
            'note'            => 'nullable|string|max:255',
        ]);

        // Cek kuota slot (kecuali kalau statusnya dibatalkan)
        if ($data['status'] !== 'cancelled') {
            $quota = Schedule::where('practitioner_id', $data['practitioner_id'])
                ->where('day_of_week', Carbon::parse($data['booking_date'])->dayOfWeekIso)
                ->value('quota_per_slot') ?? 1;

            $used = Booking::where('id', '!=', $booking->id)
                ->where('practitioner_id', $data['practitioner_id'])
                ->whereDate('booking_date', $data['booking_date'])
                ->whereTime('booking_time', $data['booking_time'])
                ->where('status', '!=', 'cancelled')
                ->count();

            if ($used >= $quota) {
                return back()->withInput()
                    ->withErrors(['booking_time' => 'Slot itu sudah penuh untuk bidan tersebut.']);
            }
        }

        // Tanggal pindah -> pengingat hari H harus dikirim ulang
        if ($booking->booking_date->toDateString() !== $data['booking_date']) {
            $data['reminder_sent_at'] = null;
        }
        if ($data['status'] === 'cancelled' && ! $booking->cancel_reason) {
            $data['cancel_reason'] = 'Dibatalkan petugas';
        }

        $wasPending = $booking->status === 'pending';
        $booking->update($data);

        // Konfirmasi lewat form edit juga harus memberi tahu pasien
        if ($wasPending && $booking->status === 'confirmed') {
            $notifier->confirmed($booking->fresh());
        }

        return redirect()->route('admin.bookings')->with('ok', "Booking {$booking->code} diperbarui.");
    }

    public function destroy(Booking $booking)
    {
        $code = $booking->code;
        $booking->delete(); // soft delete: baris tetap ada di database dengan deleted_at terisi

        return redirect()->route('admin.bookings')->with('ok', "Booking {$code} dihapus.");
    }
}
