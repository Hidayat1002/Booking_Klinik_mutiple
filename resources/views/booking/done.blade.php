@extends('layouts.app')
@section('width', 'max-w-lg')
@section('content')
<x-stepper :step="4" />
<div class="pt-4 text-center">
  <div class="pop mx-auto mb-5 grid h-20 w-20 place-items-center rounded-full bg-emerald-100 ring-8 ring-emerald-50">
    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
  </div>
  <h1 class="text-2xl font-extrabold">Booking terkirim</h1>
  <span class="badge badge-{{ $b->status }} mt-2">{{ $b->status_label }}</span>
  <p class="mx-auto mt-3 max-w-xs text-sm text-neutral-500">Klinik akan mengecek slot dan mengonfirmasi booking Bunda. Notifikasi dikirim via WhatsApp.</p>
</div>

<div class="card fade-up mt-7 space-y-3 text-sm">
  <div class="flex justify-between"><span class="text-neutral-500">Layanan</span><b>{{ $b->service->name }}</b></div>
  <div class="flex justify-between"><span class="text-neutral-500">Jadwal</span><b>{{ $b->booking_date->translatedFormat('D, j M') }} · {{ $b->time_short }}</b></div>
  <div class="flex items-center justify-between border-t border-dashed pt-3"><span class="text-neutral-500">Kode booking</span><b class="rounded-lg bg-soft px-2.5 py-1 font-mono text-brand">{{ $b->code }}</b></div>
</div>

<div class="mt-8 space-y-2">
  <a href="{{ route('booking.index') }}" class="btn">Lihat kunjungan saya</a>
  <a href="{{ route('home') }}" class="block py-2 text-center text-sm font-semibold text-brand">Kembali ke beranda</a>
</div>
@endsection
