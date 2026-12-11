@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
@php
  // Gaya tiap status slot: [kotak, titik, label]
  $look = [
    'free'    => ['border-emerald-200 bg-emerald-50', 'bg-emerald-500', 'Tersedia'],
    'partial' => ['border-amber-200 bg-amber-50',     'bg-amber-500',   'Sisa sedikit'],
    'full'    => ['border-rose-200 bg-rose-50',       'bg-rose-500',    'Penuh'],
    'past'    => ['border-neutral-200 bg-neutral-50', 'bg-neutral-300', 'Lewat'],
    'closed'  => ['border-neutral-200 bg-neutral-100','bg-neutral-400', 'Tutup'],
  ];
  $q = fn(array $extra = []) => array_filter(array_merge(['date' => $date->toDateString(), 'bidan' => $bidanId], $extra));
@endphp

{{-- HERO: tanggal + navigasi hari --}}
<section class="hero fade-up p-5 sm:p-7">
  <div class="relative z-10 flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-widest opacity-80">Jadwal Bidan</p>
      <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">{{ $date->translatedFormat('l, j F Y') }}</h1>
      <p class="mt-1 text-xs opacity-90">
        @if($date->isToday()) Hari ini · @elseif($date->isTomorrow()) Besok · @endif
        <b>{{ $totals['booked'] }}</b> terisi · <b>{{ $totals['free'] }}</b> slot kosong
      </p>
    </div>
    <form method="GET" class="flex w-full items-center gap-2 text-xs sm:w-auto">
      @if($bidanId)<input type="hidden" name="bidan" value="{{ $bidanId }}">@endif
      <a href="{{ route('schedule.practitioners', $q(['date' => $prev])) }}" class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/20 text-lg transition hover:bg-white/30" aria-label="Hari sebelumnya">‹</a>
      <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()"
             class="h-10 min-w-0 flex-1 rounded-full border-0 bg-white px-4 font-semibold text-neutral-700 outline-none sm:flex-none" aria-label="Cari tanggal">
      <a href="{{ route('schedule.practitioners', $q(['date' => $next])) }}" class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/20 text-lg transition hover:bg-white/30" aria-label="Hari berikutnya">›</a>
      @unless($date->isToday())
      <a href="{{ route('schedule.practitioners', array_filter(['bidan' => $bidanId])) }}" class="whitespace-nowrap rounded-full bg-white/20 px-3 py-2.5 font-semibold transition hover:bg-white/30">Hari ini</a>
      @endunless
    </form>
  </div>
</section>

{{-- Strip minggu --}}
<div class="stagger mt-4 grid grid-cols-7 gap-1.5 sm:gap-2">
  @foreach($week as $w)
  <a href="{{ route('schedule.practitioners', $q(['date' => $w['date']])) }}"
     class="flex min-h-[4.6rem] flex-col items-center justify-center rounded-2xl border py-2 text-center transition hover:-translate-y-0.5
            {{ $w['active'] ? 'border-brand bg-brand text-white shadow-md shadow-brand/30' : ($w['off'] ? 'border-neutral-100 bg-neutral-50 text-neutral-400' : 'border-neutral-100 bg-white') }}">
    <span class="block text-[10px] uppercase tracking-wide {{ $w['active'] ? 'opacity-80' : 'text-neutral-400' }}">{{ $w['dow'] }}</span>
    <b class="block text-base sm:text-lg">{{ $w['day'] }}</b>
    @if($w['off'])
      <span class="block text-[9px] sm:text-[10px]">libur</span>
    @elseif($w['count'] > 0)
      <span class="mt-0.5 inline-block rounded-full px-1.5 text-[10px] font-bold {{ $w['active'] ? 'bg-white/25' : 'bg-soft text-brand' }}">{{ $w['count'] }}<span class="hidden sm:inline"> booking</span></span>
    @else
      <span class="block text-[9px] sm:text-[10px] {{ $w['active'] ? 'opacity-80' : 'text-emerald-600' }}">kosong</span>
    @endif
    @if($w['today'] && ! $w['active'])<span class="mx-auto mt-0.5 block h-1 w-1 rounded-full bg-brand"></span>@endif
  </a>
  @endforeach
</div>

{{-- Filter bidan + legenda --}}
<div class="mt-4 flex flex-wrap items-center justify-between gap-3">
  <div class="flex flex-wrap gap-2 text-xs">
    <a href="{{ route('schedule.practitioners', ['date' => $date->toDateString()]) }}" class="rounded-full border px-3 py-1.5 {{ ! $bidanId ? 'border-brand bg-brand text-white' : 'bg-white text-neutral-600' }}">Semua bidan</a>
    @foreach($allBidan as $b)
    <a href="{{ route('schedule.practitioners', ['date' => $date->toDateString(), 'bidan' => $b->id]) }}" class="rounded-full border px-3 py-1.5 {{ $bidanId === $b->id ? 'border-brand bg-brand text-white' : 'bg-white text-neutral-600' }}">{{ $b->title }} {{ $b->name }}</a>
    @endforeach
  </div>
  <div class="flex flex-wrap gap-3 text-[11px] text-neutral-500">
    @foreach(['free', 'partial', 'full', 'past'] as $k)
    <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full {{ $look[$k][1] }}"></i>{{ $look[$k][2] }}</span>
    @endforeach
  </div>
</div>

@if($closure)
<div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
  🚧 <b>Klinik tutup pada tanggal ini</b>@if($closure->reason) — {{ $closure->reason }}@endif. Slot kosong tidak bisa dibooking.
</div>
@endif

{{-- Kartu per bidan --}}
<div class="stagger mt-4 grid items-start gap-4 lg:grid-cols-2">
@forelse($cards as $c)
  @php $p = $c['practitioner']; @endphp
  <section class="card p-0 {{ ! $c['working'] ? 'opacity-70' : '' }}">
    <header class="flex items-center gap-3 border-b border-neutral-100 p-4">
      <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl text-lg font-extrabold text-white"
           style="background-image:linear-gradient(135deg,#c94c73,#8b5cb0)">{{ strtoupper(substr($p->name, 0, 1)) }}</div>
      <div class="min-w-0 flex-1">
        <h2 class="truncate font-bold">{{ $p->title }} {{ $p->name }}</h2>
        <p class="text-xs text-neutral-500">
          @if($c['working']) Praktik {{ $c['hours'] }} WIB @else Tidak praktik hari ini @endif
        </p>
      </div>
      @if($c['working'])
      <div class="text-right text-[11px] text-neutral-500"><b class="text-sm text-brand">{{ $c['percent'] }}%</b><br>terisi</div>
      @endif
    </header>

    @if($c['working'])
    <div class="px-4 pt-3">
      <div class="h-2 overflow-hidden rounded-full bg-neutral-100">
        <div class="h-full rounded-full" style="width:{{ $c['percent'] }}%;background-image:linear-gradient(90deg,#c94c73,#8b5cb0)"></div>
      </div>
      <p class="mt-1 text-[11px] text-neutral-500">{{ $c['booked'] }} booking · {{ $c['free'] }} slot kosong</p>
    </div>

    <ol class="space-y-2 p-4">
      @foreach($c['slots'] as $s)
      @php [$box, $dot, $label] = $look[$s['state']]; @endphp
      <li class="flex gap-3">
        <div class="w-12 shrink-0 pt-2 text-right">
          <b class="block text-sm leading-none">{{ $s['time'] }}</b>
          <span class="text-[10px] text-neutral-400">{{ $s['until'] }}</span>
        </div>
        <div class="min-w-0 flex-1 rounded-xl border px-3 py-2 {{ $box }}">
          <div class="flex items-center justify-between gap-2 text-[11px] font-semibold">
            <span class="inline-flex items-center gap-1.5"><i class="h-2 w-2 rounded-full {{ $dot }}"></i>{{ $label }}</span>
            @if($s['quota'] > 1)<span class="font-normal text-neutral-500">{{ count($s['items']) }}/{{ $s['quota'] }}</span>@endif
          </div>

          @foreach($s['items'] as $it)
          <div class="mt-1.5 rounded-lg bg-white/80 px-2.5 py-1.5 text-xs {{ $it['mine'] ? 'ring-2 ring-brand/40' : '' }}">
            @if($isStaff)
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <a href="{{ $it['edit'] }}" class="block truncate font-bold hover:text-brand">{{ $it['name'] }}</a>
                  <span class="text-neutral-500">{{ $it['service'] }} · {{ $it['phone'] }}</span>
                </div>
                <span class="badge badge-{{ $it['status'] }} shrink-0">{{ $it['label'] }}</span>
              </div>
            @elseif($it['mine'])
              <div class="flex items-center justify-between gap-2">
                <span><b class="text-brand">Booking Bunda</b> · {{ $it['service'] }}</span>
                <span class="badge badge-{{ $it['status'] }}">{{ $it['label'] }}</span>
              </div>
            @else
              <span class="text-neutral-500">Sudah dibooking pasien lain</span>
            @endif
          </div>
          @endforeach

          @if($s['state'] === 'free' && ! $isStaff)
            <p class="mt-1 text-[11px] text-emerald-700">Masih kosong, bisa dibooking.</p>
          @endif
        </div>
      </li>
      @endforeach

      @if($c['orphans'])
      <li class="rounded-xl border border-dashed border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
        <b>Di luar jam slot</b>
        @foreach($c['orphans'] as $it)
          <div class="mt-1">{{ $it['time'] }} · @if($isStaff)<a href="{{ $it['edit'] }}" class="font-semibold underline">{{ $it['name'] }}</a> · {{ $it['service'] }}@else{{ $it['mine'] ? 'Booking Bunda' : 'Terisi' }}@endif</div>
        @endforeach
      </li>
      @endif
    </ol>
    @else
    <p class="p-4 pt-3 text-xs text-neutral-500">Belum ada jam praktik di hari {{ $date->translatedFormat('l') }}.</p>
    @endif
  </section>
@empty
  <p class="card text-sm text-neutral-500 lg:col-span-2">Belum ada data bidan aktif.</p>
@endforelse
</div>

@unless($isStaff)
<div class="mt-5 grid gap-3 sm:grid-cols-2">
  <a href="{{ route('booking.services') }}" class="btn sm:max-w-xs">+ Booking di jam kosong</a>
  <p class="self-center text-[11px] text-neutral-400">🔒 Data pasien lain disembunyikan demi privasi. Hanya booking Bunda sendiri yang tampil lengkap.</p>
</div>
@endunless
@endsection
