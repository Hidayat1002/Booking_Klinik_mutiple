@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
<x-stepper :step="1" />
<x-page-head title="Mau periksa apa, Bunda?" sub="Pilih satu layanan. Jam dan bidan dipilih di langkah berikutnya." />

<div class="space-y-3.5">
@foreach($services as $s)
  @php
    $n = strtolower($s->name);
    $icon = str_contains($n, 'usg') ? '🩻' : (str_contains($n, 'kb') ? '💊' : (str_contains($n, 'hamil') ? '🤰' : (str_contains($n, 'imunisasi') ? '💉' : (str_contains($n, 'bayi') ? '👶' : (str_contains($n, 'konsultasi') ? '💬' : '🌸')))));
  @endphp
  <a href="{{ route('booking.slots', $s) }}" class="card flex flex-wrap items-center gap-x-5 gap-y-3">
    <span class="grid h-[52px] w-[52px] shrink-0 place-items-center rounded-2xl bg-soft text-2xl">{{ $icon }}</span>
    <span class="min-w-0 flex-[1_1_200px]">
      <span class="block text-lg font-extrabold">{{ $s->name }}</span>
      <span class="block text-[14.5px] text-mute">{{ $s->description }} · ± {{ $s->duration_minutes }} menit</span>
    </span>
    <span class="text-[17px] font-extrabold text-brand">Rp{{ number_format($s->price, 0, ',', '.') }}</span>
  </a>
@endforeach
</div>
<p class="mt-5 text-[11px] text-neutral-500">Harga dapat berubah sesuai tindakan di klinik.</p>
@endsection
