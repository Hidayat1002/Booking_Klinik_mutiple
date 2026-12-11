<?php

namespace App\Http\Controllers;

use App\Models\{Booking, Schedule};
use Illuminate\Http\Request;

/** Dashboard Bidan: hanya data bidan yang sedang login. */
class BidanController extends Controller
{
    public function dashboard(Request $r)
    {
        $me = $r->user();
        $pid = (int) $me->practitioner_id;
        $today = today();

        $mine = fn() => Booking::with(['service', 'user', 'practitioner'])->where('practitioner_id', $pid)
            ->orderBy('booking_date')->orderBy('booking_time');

        $stats = [
            'today'    => $mine()->whereDate('booking_date', $today)->where('status', '!=', 'cancelled')->count(),
            'pending'  => $mine()->where('status', 'pending')->whereDate('booking_date', '>=', $today)->count(),
            'week'     => $mine()->whereIn('status', ['pending', 'confirmed'])
                ->whereBetween('booking_date', [$today->copy()->addDay()->toDateString(), $today->copy()->addDays(7)->toDateString()])->count(),
            'done'     => $mine()->where('status', 'done')
                ->whereBetween('booking_date', [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()])->count(),
        ];

        return view('bidan.dashboard', [
            'me'        => $me,
            'today'     => $today,
            'stats'     => $stats,
            'pending'   => $mine()->where('status', 'pending')->whereDate('booking_date', '>=', $today)->get(),
            'todayList' => $mine()->whereDate('booking_date', $today)->where('status', '!=', 'cancelled')->get(),
            'upcoming'  => $mine()->whereIn('status', ['pending', 'confirmed'])
                ->whereDate('booking_date', '>', $today)->whereDate('booking_date', '<=', $today->copy()->addDays(7))
                ->get()->groupBy(fn($b) => $b->booking_date->toDateString()),
            'weekly'    => Schedule::where('practitioner_id', $pid)->orderBy('day_of_week')->orderBy('start_time')->get()->groupBy('day_of_week'),
        ]);
    }
}
