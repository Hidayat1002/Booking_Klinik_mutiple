@extends('layouts.app')
@section('width', 'max-w-6xl')
@section('title', 'Dashboard Bidan — ' . config('clinic.brand'))
@section('content')
@php
  $h = now()->hour;
  $greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
  $days = \App\Http\Controllers\ClinicScheduleController::DAYS;
@endphp

<section class="hero fade-up p-6 sm:p-8">
  <div class="relative z-10 flex items-start justify-between gap-4">
    <div>
      <p class="text-xs opacity-80">{{ $greet }},</p>
      <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $me->practitioner?->full_name ?? $me->name }}</h1>
      <p class="mt-1 text-sm opacity-90">{{ $today->translatedFormat('l, j F Y') }}</p>
    </div>
    <a href="{{ route('schedule.practitioners') }}" class="shrink-0 rounded-full bg-white/25 px-4 py-2 text-xs font-semibold backdrop-blur transition hover:bg-white/35">Jadwal bidan ›</a>
  </div>
</section>

@unless($me->practitioner_id)
<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
  ⚠️ Akun Anda belum terhubung ke data bidan, jadi booking belum bisa ditampilkan. Minta owner membuka menu Petugas lalu menyimpan ulang akun ini.
</div>
@endunless

{{-- Ringkasan --}}
<div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
  <div class="card"><div class="text-2xl font-bold text-brand">{{ $stats['today'] }}</div><div class="text-xs text-neutral-500">Pasien hari ini</div></div>
  <div class="card {{ $stats['pending'] ? 'border-amber-300 bg-amber-50/60' : '' }}"><div class="text-2xl font-bold text-brand">{{ $stats['pending'] }}</div><div class="text-xs text-neutral-500">Menunggu persetujuan</div></div>
  <div class="card"><div class="text-2xl font-bold text-brand">{{ $stats['week'] }}</div><div class="text-xs text-neutral-500">7 hari ke depan</div></div>
  <div class="card"><div class="text-2xl font-bold text-leaf">{{ $stats['done'] }}</div><div class="text-xs text-neutral-500">Selesai bulan ini</div></div>
</div>

{{-- Perlu persetujuan --}}
<div class="mt-7 flex items-center justify-between">
  <h2 class="text-sm font-semibold">Menunggu persetujuan Anda</h2>
  <a href="{{ route('admin.bookings') }}" class="text-xs text-brand">Semua booking ›</a>
</div>
<div class="mt-2">@include('admin._table', ['items' => $pending, 'empty' => 'Tidak ada booking yang menunggu. Semua sudah diproses.', 'showDate' => true])</div>

{{-- Hari ini --}}
<h2 class="mt-7 text-sm font-semibold">Jadwal pasien hari ini</h2>
<div class="mt-2">@include('admin._table', ['items' => $todayList, 'empty' => 'Belum ada pasien terjadwal hari ini.', 'showDate' => false])</div>

<div class="mt-7 grid gap-5 lg:grid-cols-2">
  {{-- 7 hari ke depan --}}
  <section>
    <h2 class="text-sm font-semibold">7 hari ke depan</h2>
    <div class="card mt-2 space-y-3">
      @forelse($upcoming as $date => $list)
      <div>
        <p class="text-xs font-bold text-brand">{{ \Carbon\Carbon::parse($date)->translatedFormat('l, j M') }}</p>
        <ul class="mt-1 space-y-1 text-sm">
          @foreach($list as $b)
          <li class="flex items-center justify-between gap-2">
            <span class="min-w-0 truncate"><b class="mr-2 text-xs text-neutral-500">{{ $b->time_short }}</b>{{ $b->user->name }} · {{ $b->service->name }}</span>
            <span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span>
          </li>
          @endforeach
        </ul>
      </div>
      @empty
      <p class="text-sm text-neutral-500">Belum ada booking untuk 7 hari ke depan.</p>
      @endforelse
    </div>
  </section>

  {{-- Jam praktik --}}
  <section>
    <h2 class="text-sm font-semibold">Jam praktik saya</h2>
    <div class="card mt-2">
      @forelse($weekly as $d => $list)
      <div class="flex items-center justify-between border-b border-dashed py-2 text-sm last:border-0">
        <span class="font-medium">{{ $days[$d] ?? $d }}</span>
        <span class="text-neutral-600">{{ $list->map(fn($s) => substr($s->start_time, 0, 5) . '–' . substr($s->end_time, 0, 5))->implode(', ') }}</span>
      </div>
      @empty
      <p class="text-sm text-neutral-500">Jam praktik belum diatur. Hubungi petugas atau owner.</p>
      @endforelse
    </div>
  </section>
</div>
@endsection
