@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
@php
  $sel  = \Carbon\Carbon::parse($date);
  $left = collect($slots)->sum('left');
  $n    = strtolower($service->name);
  $icon = str_contains($n, 'usg') ? '🩻' : (str_contains($n, 'kb') ? '💊' : (str_contains($n, 'hamil') ? '🤰' : (str_contains($n, 'imunisasi') ? '💉' : (str_contains($n, 'bayi') ? '👶' : (str_contains($n, 'konsultasi') ? '💬' : '🌸')))));
@endphp
<x-stepper :step="2" />
<x-page-head title="Pilih hari dan jam" :sub="$service->name . ' · bidan dipilihkan otomatis'" :back="route('booking.services')" back-label="Ganti layanan" />

<form id="slotForm" method="GET" action="{{ route('booking.confirm') }}" class="mt-5 grid grid-cols-1 gap-6 pb-28 lg:grid-cols-3 lg:pb-0">
  <input type="hidden" name="service" value="{{ $service->id }}"><input type="hidden" name="date" value="{{ $date }}">

  <div class="min-w-0 space-y-6 lg:col-span-2">
    <div class="flex items-center justify-between rounded-2xl bg-soft px-4 py-3 text-sm">
      <span class="font-semibold text-brand">{{ $icon }} {{ $service->name }}</span>
      <a href="{{ route('booking.services') }}" class="text-xs font-bold text-brand underline-offset-2 hover:underline">Ubah</a>
    </div>

    <section>
      <h2 class="mb-2 text-sm font-bold">{{ $sel->translatedFormat('F Y') }}</h2>
      <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-2 md:mx-0 md:grid md:grid-cols-7 md:overflow-visible md:px-0">
        @foreach($days as $d)
        <a href="{{ route('booking.slots', [$service, 'date' => $d['date']]) }}"
           class="w-14 shrink-0 rounded-2xl border py-2.5 text-center transition md:w-auto
                  {{ $d['date'] === $date ? 'border-brand bg-brand text-white shadow-md shadow-brand/30' : ($d['off'] ? 'border-neutral-100 bg-neutral-50 text-neutral-300' : 'border-neutral-200 bg-white hover:border-brand/50') }}">
          <span class="block text-[10px] uppercase tracking-wide opacity-80">{{ $d['dow'] }}</span>
          <b class="block text-lg leading-tight">{{ $d['day'] }}</b>
          <span class="block text-[10px] opacity-70">{{ $d['off'] ? 'libur' : $d['month'] }}</span>
        </a>
        @endforeach
      </div>
    </section>

    <section>
      <h2 class="mb-2 text-sm font-bold">Jam tersedia</h2>
      @if(! $slots)
        <p class="rounded-2xl bg-neutral-100 p-4 text-sm text-neutral-600">😴 Klinik tidak praktik pada tanggal ini. Pilih tanggal lain.</p>
      @else
      <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4 md:grid-cols-5">
        @foreach($slots as $time => $s)
        <label class="group">
          <input type="radio" name="time" value="{{ $time }}" data-bidan="{{ $bidan[$s['practitioner_id']] ?? '' }}" class="peer sr-only" required @disabled($s['left'] < 1)>
          <span class="block cursor-pointer rounded-xl border border-neutral-200 bg-white py-3 text-center text-sm font-semibold transition
                       hover:border-brand/60 peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-checked:shadow-md peer-checked:shadow-brand/30
                       peer-focus-visible:ring-4 peer-focus-visible:ring-brand/20
                       peer-disabled:cursor-not-allowed peer-disabled:border-neutral-100 peer-disabled:bg-neutral-100 peer-disabled:text-neutral-300 peer-disabled:line-through">{{ $time }}</span>
        </label>
        @endforeach
      </div>
      <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-neutral-500">
        <span class="inline-flex items-center gap-1.5"><i class="h-3 w-3 rounded border bg-white"></i>Tersedia</span>
        <span class="inline-flex items-center gap-1.5"><i class="h-3 w-3 rounded bg-brand"></i>Dipilih</span>
        <span class="inline-flex items-center gap-1.5"><i class="h-3 w-3 rounded bg-neutral-200"></i>Penuh / lewat</span>
      </div>
      <p class="mt-2 text-xs text-neutral-500">Sisa kuota {{ $sel->translatedFormat('D, j M') }}: <b>{{ $left }} slot</b></p>
      @endif
    </section>
  </div>

  {{-- Ringkasan: kolom kanan di desktop, bar tetap di bawah pada HP --}}
  @if($slots)
  <aside class="fixed inset-x-4 bottom-20 z-20 lg:static lg:inset-auto">
    <div class="lg:sticky lg:top-24">
      <div class="card mb-3 hidden space-y-3 text-sm lg:block">
        <p class="text-xs font-bold uppercase tracking-wider text-neutral-400">Ringkasan</p>
        <div class="flex justify-between"><span class="text-neutral-500">Layanan</span><b>{{ $service->name }}</b></div>
        <div class="flex justify-between"><span class="text-neutral-500">Tanggal</span><b>{{ $sel->translatedFormat('D, j M Y') }}</b></div>
        <div class="flex justify-between"><span class="text-neutral-500">Jam</span><b id="sumTime" class="text-brand">Belum dipilih</b></div>
        <div class="flex justify-between"><span class="text-neutral-500">Bidan</span><b id="sumBidan">-</b></div>
        <div class="flex justify-between border-t border-dashed pt-3"><span class="text-neutral-500">Estimasi biaya</span><b>Rp{{ number_format($service->price, 0, ',', '.') }}</b></div>
      </div>
      <button id="goBtn" class="btn disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none disabled:hover:translate-y-0" disabled>Lanjut</button>
    </div>
  </aside>
  @endif
</form>
@endsection

@push('scripts')
<script>
  const btn = document.getElementById('goBtn');
  document.querySelectorAll('input[name=time]').forEach(r => r.addEventListener('change', () => {
    document.getElementById('sumTime').textContent = r.value + ' WIB';
    document.getElementById('sumBidan').textContent = r.dataset.bidan || '-';
    btn.disabled = false;
  }));
</script>
@endpush
