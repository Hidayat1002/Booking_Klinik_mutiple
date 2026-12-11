<?php

namespace App\Http\Controllers;

use App\Models\{Announcement, Booking, ClinicClosure, Practitioner, Schedule};
use App\Support\ClinicHours;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pengelolaan Jadwal Pelayanan: jam praktik bidan, libur klinik, pengumuman. */
class ClinicScheduleController extends Controller
{
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function index()
    {
        $bidan = Practitioner::where('is_active', true)->with(['schedules' => fn($q) => $q->orderBy('day_of_week')->orderBy('start_time')])->orderBy('name')->get();

        return view('admin.clinic.index', [
            'days'          => self::DAYS,
            'bidan'         => $bidan,
            'hoursLabel'    => ClinicHours::label(),
            'closures'      => ClinicClosure::whereDate('date', '>=', today())->orderBy('date')->get(),
            'announcements' => Announcement::latest()->take(10)->get(),
        ]);
    }

    // ---------- Jam praktik ----------

    private function scheduleRules(): array
    {
        return [
            'practitioner_id' => ['required', Rule::exists('practitioners', 'id')->where('clinic_id', \App\Support\Tenant::id())->whereNull('deleted_at')],
            'start_time'      => ['required', 'date_format:H:i', $this->withinHours()],
            'end_time'        => ['required', 'date_format:H:i', 'after:start_time', $this->withinHours()],
            'slot_minutes'    => 'required|integer|between:10,240',
            'quota_per_slot'  => 'required|integer|between:1,20',
        ];
    }

    /** Jam praktik tidak boleh keluar dari jam kerja klinik (default 08.00 - 21.00 WIB) */
    private function withinHours(): \Closure
    {
        return function ($attr, $value, $fail) {
            if ($value < ClinicHours::open() || $value > ClinicHours::close()) {
                $fail(ClinicHours::rangeMessage());
            }
        };
    }

    private const MESSAGES = [
        'end_time.after'   => 'Jam selesai harus setelah jam mulai.',
        'days.required'    => 'Pilih minimal satu hari.',
        'days.min'         => 'Pilih minimal satu hari.',
        'slot_minutes.between' => 'Durasi slot 10-240 menit.',
        'quota_per_slot.between' => 'Kuota per slot 1-20.',
    ];

    /** true kalau jam bentrok dengan jadwal lain bidan yang sama di hari yang sama */
    private function overlaps(int $practitionerId, int $day, string $start, string $end, ?int $ignoreId = null): bool
    {
        return Schedule::where('practitioner_id', $practitionerId)->where('day_of_week', $day)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $end . ':00')->where('end_time', '>', $start . ':00')->exists();
    }

    public function storeSchedule(Request $r)
    {
        $d = $r->validate($this->scheduleRules() + ['days' => 'required|array|min:1', 'days.*' => ['integer', 'between:1,7', function ($attr, $value, $fail) {
            if (ClinicHours::isClosedDay((int) $value)) {
                $fail('Klinik libur hari ' . ClinicHours::DAY_NAMES[(int) $value] . ', jadwal praktik tidak bisa ditambahkan di hari itu.');
            }
        }]], self::MESSAGES);

        $made = 0;
        $skipped = [];
        foreach (array_unique($d['days']) as $day) {
            if ($this->overlaps($d['practitioner_id'], (int) $day, $d['start_time'], $d['end_time'])) {
                $skipped[] = self::DAYS[$day];
                continue;
            }
            Schedule::create([
                'practitioner_id' => $d['practitioner_id'], 'day_of_week' => $day,
                'start_time' => $d['start_time'], 'end_time' => $d['end_time'],
                'slot_minutes' => $d['slot_minutes'], 'quota_per_slot' => $d['quota_per_slot'],
            ]);
            $made++;
        }

        $msg = "{$made} jadwal praktik ditambahkan.";
        if ($skipped) $msg .= ' Dilewati karena bentrok: ' . implode(', ', $skipped) . '.';

        return redirect()->route('admin.clinic.index', ['tab' => 'praktik'])->with($made ? 'ok' : 'error', $msg);
    }

    public function editSchedule(Schedule $schedule)
    {
        return view('admin.clinic.edit', ['s' => $schedule->load('practitioner'), 'days' => self::DAYS]);
    }

    public function updateSchedule(Request $r, Schedule $schedule)
    {
        $d = $r->validate([
            'start_time' => ['required', 'date_format:H:i', $this->withinHours()],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time', $this->withinHours()],
            'slot_minutes' => 'required|integer|between:10,240', 'quota_per_slot' => 'required|integer|between:1,20',
        ], self::MESSAGES);

        if ($this->overlaps($schedule->practitioner_id, $schedule->day_of_week, $d['start_time'], $d['end_time'], $schedule->id)) {
            return back()->withInput()->withErrors(['start_time' => 'Jam bentrok dengan jadwal lain di hari yang sama.']);
        }
        if ($n = $this->affectedBookings($schedule, $d['start_time'], $d['end_time'])) {
            return back()->withInput()->withErrors(['start_time' => "Ada {$n} booking aktif ke depan di luar jam baru. Pindahkan/batalkan dulu."]);
        }

        $schedule->update($d);

        return redirect()->route('admin.clinic.index', ['tab' => 'praktik'])->with('ok', 'Jadwal praktik diperbarui.');
    }

    public function destroySchedule(Schedule $schedule)
    {
        if ($n = $this->affectedBookings($schedule, null, null)) {
            return back()->withErrors(['schedule' => "Ada {$n} booking aktif ke depan pada jadwal ini. Pindahkan/batalkan dulu."]);
        }
        $schedule->delete();

        return back()->with('ok', 'Jadwal praktik dihapus.');
    }

    /** Booking aktif ke depan yang jatuh di hari jadwal ini dan (kalau $start/$end diberikan) di luar jam baru. */
    private function affectedBookings(Schedule $s, ?string $start, ?string $end): int
    {
        return Booking::where('practitioner_id', $s->practitioner_id)
            ->whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', '>=', today())
            ->get(['booking_date', 'booking_time'])
            ->filter(function ($b) use ($s, $start, $end) {
                if ($b->booking_date->dayOfWeekIso !== (int) $s->day_of_week) return false;
                $t = substr($b->booking_time, 0, 5);
                if ($start === null) return $t >= substr($s->start_time, 0, 5) && $t < substr($s->end_time, 0, 5);
                // dalam jadwal lama, tapi tidak lagi dalam jam baru
                return $t >= substr($s->start_time, 0, 5) && $t < substr($s->end_time, 0, 5) && ! ($t >= $start && $t < $end);
            })->count();
    }

    // ---------- Libur klinik ----------

    public function storeClosure(Request $r)
    {
        $d = $r->validate(['date' => 'required|date_format:Y-m-d|after_or_equal:today', 'reason' => 'nullable|string|max:100']);
        if (ClinicClosure::whereDate('date', $d['date'])->exists()) {
            return back()->withErrors(['date' => 'Tanggal itu sudah ditandai libur.']);
        }
        ClinicClosure::create($d + ['user_id' => $r->user()->id]);

        $n = Booking::whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', $d['date'])->count();
        $msg = 'Libur klinik ditambahkan; pasien tidak bisa booking di tanggal itu.';
        if ($n) $msg .= " PERHATIAN: sudah ada {$n} booking aktif di tanggal itu. Hubungi pasien atau pindahkan jadwalnya.";

        return redirect()->route('admin.clinic.index', ['tab' => 'libur'])->with('ok', $msg);
    }

    public function destroyClosure(ClinicClosure $closure)
    {
        $closure->delete();

        return back()->with('ok', 'Libur klinik dihapus.');
    }

    // ---------- Pengumuman ----------

    public function storeAnnouncement(Request $r)
    {
        $d = $r->validate(['title' => 'required|string|max:100', 'body' => 'required|string|max:500']);
        Announcement::create($d + ['published_at' => now(), 'user_id' => $r->user()->id]);

        return redirect()->route('admin.clinic.index', ['tab' => 'pengumuman'])->with('ok', 'Pengumuman ditayangkan di beranda pasien.');
    }

    public function toggleAnnouncement(Announcement $announcement)
    {
        $announcement->update(['published_at' => $announcement->published_at ? null : now()]);

        return back()->with('ok', $announcement->published_at ? 'Pengumuman ditayangkan.' : 'Pengumuman disembunyikan.');
    }

    public function destroyAnnouncement(Announcement $announcement)
    {
        $announcement->delete();

        return back()->with('ok', 'Pengumuman dihapus.');
    }
}
