<?php

namespace App\Http\Controllers;

use App\Models\{Booking, ClinicClosure, Practitioner, Schedule};
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Jadwal bidan per hari. Dipakai SEMUA role:
 *  - petugas/admin : lihat nama pasien, layanan, status, + link edit
 *  - pasien        : hanya lihat slot terisi/kosong (data pasien lain disembunyikan),
 *                    booking miliknya sendiri ditandai
 */
class PractitionerScheduleController extends Controller
{
    public function index(Request $r)
    {
        $r->validate([
            'date'  => 'nullable|date_format:Y-m-d',
            'bidan' => 'nullable|integer',
        ]);

        $user    = $r->user();
        $isStaff = $user->isBackoffice();
        $date    = $r->filled('date') ? Carbon::createFromFormat('!Y-m-d', $r->date) : today();
        $closure = ClinicClosure::whereDate('date', $date)->first();

        $bidanId       = $r->filled('bidan') ? (int) $r->bidan : null;
        $allBidan      = Practitioner::where('is_active', true)->orderBy('name')->get();
        $practitioners = $bidanId ? $allBidan->where('id', $bidanId) : $allBidan;

        // Satu query untuk semua booking aktif di tanggal ini
        $bookings = Booking::with(['user', 'service'])
            ->whereDate('booking_date', $date)
            ->where('status', '!=', 'cancelled')
            ->orderBy('booking_time')
            ->get()
            ->groupBy('practitioner_id');

        $schedules = Schedule::where('day_of_week', $date->dayOfWeekIso)
            ->orderBy('start_time')->get()->groupBy('practitioner_id');

        $cards = [];
        foreach ($practitioners as $p) {
            $mine     = $bookings->get($p->id, collect());
            $sch      = $schedules->get($p->id, collect());
            $used     = [];                // jam booking yang cocok dengan slot
            $slots    = [];
            $capacity = 0;
            $free     = 0;

            foreach ($sch as $s) {
                $cursor = $date->copy()->setTimeFromTimeString($s->start_time);
                $end    = $date->copy()->setTimeFromTimeString($s->end_time);
                $step   = max(1, (int) $s->slot_minutes);

                while ($cursor->lt($end)) {
                    $time  = $cursor->format('H:i');
                    $in    = $mine->filter(fn($b) => substr($b->booking_time, 0, 5) === $time)->values();
                    $left  = max(0, $s->quota_per_slot - $in->count());
                    $past  = $cursor->isPast();

                    $state = match (true) {
                        $in->isEmpty() && $closure => 'closed',
                        $past                      => 'past',
                        $left === 0                => 'full',
                        $in->isNotEmpty()          => 'partial',
                        default                    => 'free',
                    };

                    $capacity += $s->quota_per_slot;
                    if (in_array($state, ['free', 'partial'], true)) $free += $left;

                    $used[]  = $time;
                    $slots[] = [
                        'time'  => $time,
                        'until' => $cursor->copy()->addMinutes($step)->format('H:i'),
                        'state' => $state,
                        'left'  => $left,
                        'quota' => $s->quota_per_slot,
                        'items' => $in->map(fn($b) => $this->present($b, $user->id, $isStaff))->all(),
                    ];
                    $cursor->addMinutes($step);
                }
            }

            // Booking yang jamnya tidak cocok dengan slot manapun (mis. diubah manual petugas)
            $orphans = $mine->reject(fn($b) => in_array(substr($b->booking_time, 0, 5), $used, true))
                ->map(fn($b) => $this->present($b, $user->id, $isStaff))->values()->all();

            $booked = $mine->count();
            $cards[] = [
                'practitioner' => $p,
                'working'      => $sch->isNotEmpty(),
                'hours'        => $sch->isEmpty() ? null
                    : substr($sch->min('start_time'), 0, 5) . ' - ' . substr($sch->max('end_time'), 0, 5),
                'slots'        => $slots,
                'orphans'      => $orphans,
                'booked'       => $booked,
                'free'         => $free,
                'percent'      => $capacity > 0 ? min(100, (int) round($booked / $capacity * 100)) : 0,
            ];
        }

        // Strip minggu (Senin-Minggu) + jumlah booking per hari
        $ws = $date->copy()->startOfWeek();
        $we = $date->copy()->endOfWeek();
        $counts = Booking::where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$ws->toDateString(), $we->toDateString()])
            ->get(['booking_date'])
            ->countBy(fn($b) => $b->booking_date->toDateString());
        $closedDays   = ClinicClosure::whereBetween('date', [$ws->toDateString(), $we->toDateString()])
            ->get()->map(fn($c) => $c->date->toDateString())->all();
        $workingDays  = Schedule::pluck('day_of_week')->unique()->all();

        $week = [];
        for ($d = $ws->copy(); $d->lte($we); $d->addDay()) {
            $key    = $d->toDateString();
            $week[] = [
                'date'   => $key,
                'dow'    => $d->translatedFormat('D'),
                'day'    => $d->day,
                'count'  => $counts->get($key, 0),
                'active' => $key === $date->toDateString(),
                'today'  => $d->isToday(),
                'off'    => in_array($key, $closedDays, true) || ! in_array($d->dayOfWeekIso, $workingDays),
            ];
        }

        return view('schedule.index', [
            'date'     => $date,
            'closure'  => $closure,
            'isStaff'  => $isStaff,
            'cards'    => $cards,
            'allBidan' => $allBidan,
            'bidanId'  => $bidanId,
            'week'     => $week,
            'prev'     => $date->copy()->subDay()->toDateString(),
            'next'     => $date->copy()->addDay()->toDateString(),
            'totals'   => [
                'booked' => collect($cards)->sum('booked'),
                'free'   => collect($cards)->sum('free'),
            ],
        ]);
    }

    /**
     * Data booking yang boleh tampil. Pasien lain TIDAK dikirim ke view sama sekali
     * (bukan sekadar disembunyikan di HTML) supaya tidak bocor lewat view-source.
     */
    private function present(Booking $b, int $viewerId, bool $isStaff): array
    {
        $mine   = $b->user_id === $viewerId;
        $detail = $isStaff || $mine;

        return [
            'mine'    => $mine,
            'detail'  => $detail,
            'time'    => $b->time_short,
            'name'    => $isStaff ? $b->user->name : null,
            'phone'   => $isStaff ? $b->user->phone : null,
            'service' => $detail ? $b->service->name : null,
            'status'  => $detail ? $b->status : null,
            'label'   => $detail ? $b->status_label : null,
            'code'    => $detail ? $b->code : null,
            'edit'    => $isStaff ? route('admin.bookings.edit', $b) : null,
        ];
    }
}
