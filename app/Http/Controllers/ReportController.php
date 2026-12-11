<?php

namespace App\Http\Controllers;

use App\Models\{Booking, User};
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /** Rentang tanggal dari filter (default: bulan ini, maksimal 1 tahun). */
    private function range(Request $r): array
    {
        $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);

        $from = $r->filled('from') ? Carbon::parse($r->from)->startOfDay() : now()->startOfMonth();
        $to   = $r->filled('to')   ? Carbon::parse($r->to)->endOfDay()   : now()->endOfMonth();

        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366)->startOfDay();
        }

        return [$from, $to];
    }

    private function base(Carbon $from, Carbon $to)
    {
        return Booking::query()
            ->whereBetween('bookings.booking_date', [$from->toDateString(), $to->toDateString()]);
    }

    public function index(Request $r)
    {
        [$from, $to] = $this->range($r);
        $all = $this->base($from, $to);

        // Jumlah per status (semua status)
        $byStatus = (clone $all)
            ->select('bookings.status', DB::raw('count(*) as total'))
            ->groupBy('bookings.status')
            ->pluck('total', 'status');

        $total      = (int) $byStatus->sum();
        $cancelled  = (int) ($byStatus['cancelled'] ?? 0);
        $done       = (int) ($byStatus['done'] ?? 0);     // dilayani
        $noShow     = (int) ($byStatus['no_show'] ?? 0);  // tidak datang
        $active     = $total - $cancelled;
        $cancelRate = $total > 0 ? round($cancelled / $total * 100, 1) : 0;

        // Booking per hari (tanpa yang dibatalkan), hari kosong diisi 0
        $perDay = (clone $all)
            ->where('bookings.status', '!=', 'cancelled')
            ->select('bookings.booking_date', DB::raw('count(*) as total'))
            ->groupBy('bookings.booking_date')
            ->pluck('total', 'booking_date');

        $dayLabels = [];
        $dayData = [];
        foreach (CarbonPeriod::create($from->toDateString(), $to->toDateString()) as $d) {
            $dayLabels[] = $d->translatedFormat('j M');
            $dayData[]   = (int) ($perDay[$d->toDateString()] ?? 0);
        }

        // Per layanan (nilai = estimasi, status dikonfirmasi/check-in/selesai)
        $perService = (clone $all)
            ->where('bookings.status', '!=', 'cancelled')
            ->join('services', 'services.id', '=', 'bookings.service_id')
            ->select(
                'services.name',
                DB::raw('count(*) as total'),
                DB::raw("sum(case when bookings.status in ('confirmed','checked_in','done') then bookings.price else 0 end) as nilai")
            )
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('total')
            ->get();

        // Per bidan
        $perPractitioner = (clone $all)
            ->where('bookings.status', '!=', 'cancelled')
            ->join('practitioners', 'practitioners.id', '=', 'bookings.practitioner_id')
            ->select(
                // concat() hanya ada di MySQL (dan SQLite baru); operator || dipakai untuk SQLite agar tes jalan di semua versi
                DB::raw((DB::connection()->getDriverName() === 'sqlite'
                    ? "(practitioners.title || ' ' || practitioners.name)"
                    : "concat(practitioners.title, ' ', practitioners.name)") . ' as name'),
                DB::raw('count(*) as total'),
                DB::raw("sum(case when bookings.status in ('confirmed','checked_in','done') then bookings.price else 0 end) as nilai")
            )
            ->join('services', 'services.id', '=', 'bookings.service_id')
            ->groupBy('practitioners.id', 'practitioners.title', 'practitioners.name')
            ->orderByDesc('total')
            ->get();

        // Jam tersibuk
        $perHour = (clone $all)
            ->where('bookings.status', '!=', 'cancelled')
            ->select(DB::raw('substr(bookings.booking_time, 1, 2) as jam'), DB::raw('count(*) as total'))
            ->groupBy('jam')
            ->orderBy('jam')
            ->pluck('total', 'jam');

        $valueTotal = (int) $perService->sum('nilai');

        $chart = [
            'perDay'     => ['labels' => $dayLabels, 'data' => $dayData],
            'perStatus'  => [
                'labels' => $byStatus->keys()->map(fn($s) => Booking::LABELS[$s] ?? $s)->values(),
                'data'   => $byStatus->values(),
            ],
            'perService' => ['labels' => $perService->pluck('name')->values(), 'data' => $perService->pluck('total')->values()],
            'perHour'    => ['labels' => $perHour->keys()->map(fn($h) => $h . ':00')->values(), 'data' => $perHour->values()],
        ];

        return view('admin.report', compact(
            'from',
            'to',
            'total',
            'active',
            'done',
            'noShow',
            'cancelled',
            'cancelRate',
            'valueTotal',
            'perService',
            'perPractitioner',
            'chart'
        ));
    }

    /**
     * Rekap Pelayanan (format laporan klinik): ringkasan, per jenis pelayanan, per bidan, rincian.
     * Default hanya pelayanan yang SELESAI (benar-benar dilayani). ?status=all menambah
     * yang sudah dikonfirmasi / check-in (estimasi).
     */
    public function rekap(Request $r)
    {
        [$from, $to] = $this->range($r);
        $scope    = $r->query('status') === 'all' ? 'all' : 'done';
        $statuses = $scope === 'done' ? ['done'] : ['confirmed', 'checked_in', 'done'];

        $rows = $this->base($from, $to)->whereIn('bookings.status', $statuses)
            ->with(['user', 'service', 'practitioner'])
            ->orderBy('bookings.booking_date')->orderBy('bookings.booking_time')->orderBy('bookings.id')
            ->get();

        $perService = $rows->groupBy('service_id')->map(fn($g) => [
            'name'  => $g->first()->service->name ?? '-',
            'count' => $g->count(),
            'sum'   => (int) $g->sum('price'),
        ])->sortKeys()->values();

        $perBidan = $rows->groupBy('practitioner_id')->map(fn($g) => [
            'name'  => $g->first()->practitioner->full_name ?? '-',
            'count' => $g->count(),
            'sum'   => (int) $g->sum('price'),
        ])->sortByDesc('count')->values();

        return view('admin.rekap', [
            'from'       => $from,
            'to'         => $to,
            'scope'      => $scope,
            'rows'       => $rows,
            'patients'   => $rows->pluck('user_id')->unique()->count(),
            'income'     => (int) $rows->sum('price'),
            // Dilayani = status selesai; tidak datang dihitung terpisah dari seluruh booking periode ini
            'served'     => $rows->where('status', 'done')->count(),
            'noShow'     => $this->base($from, $to)->where('bookings.status', 'no_show')->count(),
            'perService' => $perService,
            'perBidan'   => $perBidan,
            'printedBy'  => $r->user(),
            'ownerName'  => User::ownerName(),
        ]);
    }

    public function export(Request $r)
    {
        [$from, $to] = $this->range($r);

        $rows = $this->base($from, $to)
            ->with(['user', 'service', 'practitioner'])
            ->orderBy('bookings.booking_date')->orderBy('bookings.booking_time')
            ->get();

        $filename = 'laporan-booking-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Tanggal', 'Jam', 'Pasien', 'No HP', 'Layanan', 'Bidan', 'Harga', 'Status'], ';');

            foreach ($rows as $b) {
                fputcsv($out, [
                    $this->csvSafe($b->code),
                    $b->booking_date->format('Y-m-d'),
                    $b->time_short,
                    $this->csvSafe($b->user->name ?? '-'),
                    $this->csvSafe($b->user->phone ?? '-'),
                    $this->csvSafe($b->service->name ?? '-'),
                    $this->csvSafe(trim(($b->practitioner->title ?? '') . ' ' . ($b->practitioner->name ?? ''))),
                    $b->price,
                    $b->status_label,
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Cegah CSV injection: nama pasien diisi sendiri oleh pengguna
    private function csvSafe(?string $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }
}
