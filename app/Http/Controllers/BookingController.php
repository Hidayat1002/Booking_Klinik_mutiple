<?php

namespace App\Http\Controllers;

use App\Models\{Booking, ClinicClosure, Practitioner, Schedule, Service};
use App\Services\BookingNotifier;
use App\Support\ClinicHours;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public const CANCEL_REASONS = ['Ada keperluan mendadak', 'Sedang sakit', 'Ingin pindah ke klinik lain', 'Lainnya'];

    public static function slots(string $date): array
    {
        $d = Carbon::parse($date);
        $out = [];
        if (ClinicHours::isClosedDay($d->dayOfWeekIso)) return [];   // libur mingguan klinik (mis. Minggu)
        if (ClinicClosure::whereDate('date', $d)->exists()) return [];
        foreach (Schedule::where('day_of_week', $d->dayOfWeekIso)->get() as $s) {
            $end = Carbon::parse($d->toDateString() . ' ' . $s->end_time);
            for ($t = Carbon::parse($d->toDateString() . ' ' . $s->start_time); $t->lt($end); $t->addMinutes($s->slot_minutes)) {
                $time = $t->format('H:i');
                if (! ClinicHours::contains($time)) continue;   // di luar jam kerja klinik (08.00 - 21.00 WIB)
                $used = Booking::whereDate('booking_date', $d)->whereTime('booking_time', $time)
                    ->where('practitioner_id', $s->practitioner_id)->where('status', '!=', 'cancelled')->count();
                $left = $t->isPast() ? 0 : max(0, $s->quota_per_slot - $used);
                $out[$time] = ['left' => $left, 'practitioner_id' => $s->practitioner_id];
            }
        }
        ksort($out);
        return $out;
    }
    public function services()
    {
        return view('booking.services', ['services' => Service::where('is_active', true)->get()]);
    }
    public function pickSlot(Service $service, Request $r)
    {
        abort_unless($service->is_active, 404);   // layanan yang dinonaktifkan petugas tidak bisa dibooking
        $r->validate(['date' => 'nullable|date_format:Y-m-d']);
        $date = $r->query('date', today()->toDateString());

        // 14 hari ke depan; hari tanpa jadwal praktik / klinik tutup ditandai "off"
        $working = Schedule::pluck('day_of_week')->unique()->all();
        $closed  = ClinicClosure::whereDate('date', '>=', today())->get()->map(fn($c) => $c->date->toDateString())->all();
        $days = [];
        for ($i = 0; $i < 14; $i++) {
            $d = today()->addDays($i);
            $days[] = [
                'date'  => $d->toDateString(),
                'dow'   => $d->translatedFormat('D'),
                'day'   => $d->day,
                'month' => $d->translatedFormat('M'),
                'off'   => ClinicHours::isClosedDay($d->dayOfWeekIso) || ! in_array($d->dayOfWeekIso, $working, true) || in_array($d->toDateString(), $closed, true),
            ];
        }

        return view('booking.slots', [
            'service' => $service,
            'date'    => $date,
            'slots'   => self::slots($date),
            'days'    => $days,
            'bidan'   => Practitioner::all()->mapWithKeys(fn($p) => [$p->id => trim($p->title . ' ' . $p->name)]),
        ]);
    }
    private function resolve(Request $r): array
    {
        $r->validate(['service' => ['required', \Illuminate\Validation\Rule::exists('services', 'id')->where('clinic_id', \App\Support\Tenant::id())], 'date' => 'required|date|after_or_equal:today', 'time' => 'required|date_format:H:i']);
        $slot = self::slots($r->date)[$r->time] ?? null;
        abort_unless($slot && $slot['left'] > 0, 422, 'Slot sudah penuh, silakan pilih jam lain.');
        return [Service::where('is_active', true)->findOrFail($r->service), $slot];
    }
    public function confirm(Request $r)
    {
        [$service, $slot] = $this->resolve($r);
        return view('booking.confirm', ['service' => $service, 'date' => $r->date, 'time' => $r->time, 'practitioner' => \App\Models\Practitioner::find($slot['practitioner_id'])]);
    }
    public function store(Request $r, BookingNotifier $notifier)
    {
        [$service, $slot] = $this->resolve($r);
        $b = Booking::create([
            'code' => 'BK-' . strtoupper(Str::random(6)),
            'user_id' => auth()->id(),
            'service_id' => $service->id,
            'practitioner_id' => $slot['practitioner_id'],
            'booking_date' => $r->date,
            'booking_time' => $r->time,
        ]);
        $notifier->created($b); // email + WhatsApp "booking berhasil"
        return redirect()->route('booking.done', $b);
    }
    public function done(Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);
        return view('booking.done', ['b' => $booking->load('service')]);
    }
    public function index()
    {
        $q = Booking::with('service')->where('user_id', auth()->id());
        $upcoming = (clone $q)->whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', '>=', today())->orderBy('booking_date')->orderBy('booking_time')->get();
        $history = (clone $q)->whereNotIn('id', $upcoming->pluck('id'))->latest('booking_date')->take(10)->get();
        return view('booking.index', compact('upcoming', 'history'));
    }
    public function show(Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);
        return view('booking.show', ['b' => $booking->load('service', 'practitioner')]);
    }
    public function cancelForm(Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id() && $booking->can_change, 403, 'Pembatalan paling lambat H-1.');
        return view('booking.cancel', ['b' => $booking->load('service', 'practitioner'), 'reasons' => self::CANCEL_REASONS]);
    }
    public function cancel(Request $r, Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id() && $booking->can_change, 403, 'Pembatalan paling lambat H-1.');
        $r->validate(['reason' => ['required', Rule::in(self::CANCEL_REASONS)], 'note' => 'nullable|string|max:150']);

        $booking->update([
            'status' => 'cancelled',
            'cancel_reason' => $r->reason . ($r->filled('note') ? ' — ' . $r->note : ''),
        ]);

        // Slot otomatis terbuka lagi (status cancelled tidak dihitung di BookingController::slots)
        return redirect()->route('booking.show', $booking);
    }
}
