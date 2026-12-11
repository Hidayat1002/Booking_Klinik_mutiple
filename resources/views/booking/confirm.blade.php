@extends('layouts.app')
@section('width', 'max-w-4xl')
@section('content')
@php $d = \Carbon\Carbon::parse($date); @endphp
<x-stepper :step="3" />
<x-page-head title="Periksa sebelum dikirim" sub="Periksa kembali ringkasan sebelum dikirim ke klinik." :back="route('booking.slots', [$service, 'date' => $date])" back-label="Ubah jadwal" />

<div class="grid gap-5 lg:grid-cols-5">
  <div class="card overflow-hidden p-0 lg:col-span-3">
    <div class="flex items-center gap-4 bg-soft p-5">
      <div class="w-16 rounded-2xl bg-white py-2 text-center shadow-sm">
        <span class="block text-[10px] font-bold uppercase text-brand">{{ $d->translatedFormat('M') }}</span>
        <b class="text-2xl leading-none">{{ $d->day }}</b>
      </div>
      <div>
        <p class="text-lg font-extrabold">{{ $service->name }}</p>
        <p class="text-sm text-neutral-600">{{ $d->translatedFormat('l') }} · {{ $time }} WIB</p>
      </div>
    </div>
    <div class="space-y-3 p-5 text-sm">
      @foreach([['Layanan', $service->name], ['Tanggal', $d->translatedFormat('l, j M Y')], ['Jam', $time . ' WIB'], ['Bidan', $practitioner->title . ' ' . $practitioner->name]] as [$k, $v])
      <div class="flex justify-between gap-3"><span class="text-neutral-500">{{ $k }}</span><b class="text-right">{{ $v }}</b></div>
      @endforeach
      <div class="flex justify-between border-t border-dashed pt-3"><span class="text-neutral-500">Estimasi biaya</span><b class="text-lg text-brand">Rp{{ number_format($service->price, 0, ',', '.') }}</b></div>
    </div>
  </div>

  <div class="space-y-3 lg:col-span-2">
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900">
      <p class="font-bold">💬 Notifikasi WhatsApp</p>
      <p class="mt-1">Setelah petugas mengonfirmasi, jadwal final (tanggal, jam, bidan, konsultasi) dikirim ke WhatsApp Bunda.</p>
    </div>
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
      <p class="font-bold">⏳ Status awal: menunggu konfirmasi</p>
      <p class="mt-1">Klinik akan mengecek slot dan kuota bidan lebih dulu.</p>
    </div>
    <p class="px-1 text-[11px] text-neutral-500">Booking dapat dibatalkan paling lambat H-1.</p>

    <form method="POST" action="{{ route('booking.store') }}" class="space-y-2 pt-1">@csrf
      <input type="hidden" name="service" value="{{ $service->id }}"><input type="hidden" name="date" value="{{ $date }}"><input type="hidden" name="time" value="{{ $time }}">
      <button class="btn">Kirim booking</button>
      <a href="{{ route('booking.slots', [$service, 'date' => $date]) }}" class="btn-out">Ubah jadwal</a>
    </form>
  </div>
</div>
@endsection
