@extends('layouts.app')
@section('content')
@php
  $blocked = auth()->user()->isBlacklisted();
  $h = now()->hour;
  $greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
  $first = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');
@endphp
<header class="hero flex flex-wrap items-center justify-between gap-3 px-7 py-6">
  <div class="relative z-10">
    <p class="text-[15px] opacity-90">{{ $greet }},</p>
    <h1 class="text-[28px] font-extrabold leading-tight tracking-tight">Bunda {{ $first }}</h1>
  </div>
  <div class="relative z-10 inline-flex items-center gap-2.5 rounded-full bg-white/20 px-4 py-2 text-sm font-semibold">
    @if($open)<span class="live-dot"></span>@else<span class="h-2 w-2 rounded-full bg-white/60"></span>@endif
    Klinik {{ $open ? 'buka' : 'tutup' }} · {{ $hours }}
  </div>
</header>

<div class="mt-5 space-y-5">
    @if($blocked)
    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
      <p class="font-bold">⛔ Akun Bunda sedang tidak dapat membuat booking baru</p>
      <p class="mt-1 text-xs">Silakan hubungi klinik untuk informasi lebih lanjut.</p>
    </div>
    @endif

    @if($next)
    <section class="card !rounded-3xl">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="text-[13px] font-bold text-mute">Kunjungan berikutnya</p>
          <h2 class="!text-[26px] font-extrabold">{{ $next->service->name }}</h2>
          <p class="mt-1 text-[15.5px] font-semibold text-[#4a3540]">{{ $next->booking_date->translatedFormat('l, j M Y') }}, pukul {{ $next->time_short }} WIB</p>
        </div>
        <div class="rounded-[14px] bg-[#f8eef2] px-3.5 py-2 text-right">
          <p class="text-xs font-bold text-mute">Kode booking</p>
          <p class="text-[15px] font-extrabold tracking-wide">{{ $next->code }}</p>
        </div>
      </div>
      @php $at = $next->status === 'pending' ? 1 : 2; @endphp
      <ol class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
        @foreach(['Terkirim', $at === 1 ? 'Menunggu konfirmasi' : 'Dikonfirmasi', 'Datang ke klinik', 'Selesai'] as $i => $label)
        <li>
          <div class="h-1.5 rounded-full {{ $i < $at ? 'bg-brand' : ($i === $at && $at === 1 ? 'bg-brand/50' : 'bg-[#ebd3dd]') }}"></div>
          <p class="mt-2 text-[13.5px] font-bold {{ $i <= $at ? 'text-plum' : 'text-mute' }}">{{ $label }}</p>
        </li>
        @endforeach
      </ol>
      @if($next->status === 'pending')
      <p class="mt-4 rounded-[14px] border border-[#f3dda0] bg-[#fff8e6] px-4 py-3 text-[14.5px] text-[#5c3f00]"><b>Klinik sedang memeriksa jadwal Bunda.</b> Jadwal pasti dikirim lewat WhatsApp. Mohon belum berangkat sebelum ada konfirmasi.</p>
      @endif
      <div class="mt-4 flex flex-wrap gap-3">
        <a href="{{ route('booking.show', $next) }}" class="b-plain">Lihat detail</a>
      </div>
    </section>
    @else
    <div class="card py-8 text-center text-sm text-mute">Belum ada kunjungan terjadwal.</div>
    @endif

    <div class="flex flex-wrap gap-4">
      @if($blocked)
      <span class="btn flex-[2_1_280px] !cursor-not-allowed !py-4 opacity-40" aria-disabled="true">+ Booking kunjungan baru</span>
      @else
      <a href="{{ route('booking.services') }}" class="btn flex-[2_1_280px] !py-4">+ Booking kunjungan baru</a>
      @endif
      <a href="{{ route('schedule.practitioners') }}" class="b-out !h-auto min-h-12 flex-[1_1_220px]">Jam praktik bidan</a>
    </div>

<div class="flex flex-wrap items-start gap-5">
  <div class="min-w-0 flex-[3_1_380px]">
    {{-- Layanan yang dilayani klinik --}}
    <section>
      <div class="flex flex-wrap items-end justify-between gap-2">
        <h2 class="sec-title">Layanan klinik</h2>
        <p class="text-[11px] text-neutral-500">Jam kerja {{ \App\Support\ClinicHours::labelDots() }}@if(\App\Support\ClinicHours::closedDaysLabel()) · Libur {{ \App\Support\ClinicHours::closedDaysLabel() }}@endif</p>
      </div>
      <div class="mt-3 space-y-3">
        @forelse($services as $svc)
        @if($blocked)<div class="card flex items-center justify-between gap-4">@else<a href="{{ route('booking.slots', $svc) }}" class="card flex items-center justify-between gap-4">@endif
          <div class="min-w-0">
            <p class="font-bold">{{ $svc->name }}</p>
            <p class="mt-0.5 text-xs text-neutral-500">{{ $svc->description ?: 'Layanan klinik bidan' }}</p>
            <p class="mt-1 text-[11px] text-neutral-400">⏱ ± {{ $svc->duration_minutes }} menit</p>
          </div>
          <p class="shrink-0 font-extrabold text-brand">Rp{{ number_format($svc->price, 0, ',', '.') }}</p>
        @if($blocked)</div>@else</a>@endif
        @empty
        <p class="card text-sm text-neutral-500 ">Daftar layanan belum tersedia.</p>
        @endforelse
      </div>
    </section>
  </div>

  <aside class="min-w-0 flex-[2_1_280px] space-y-4">
    @if($announcement)
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
      <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Pengumuman klinik</p>
      <p class="mt-1 text-sm font-bold text-amber-900">{{ $announcement->title }}</p>
      <p class="mt-1 text-xs text-amber-900">{{ $announcement->body }}</p>
    </div>
    @endif
    <a href="{{ route('booking.index') }}" class="card flex items-center justify-between">
      <div><p class="text-[11px] text-neutral-500">Riwayat &amp; jadwal</p><p class="font-bold">Kunjungan saya</p></div>
      <span class="text-xl text-brand">›</span>
    </a>
  </aside>
</div>
</div>
@endsection
