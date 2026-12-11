@extends('layouts.app')
@section('width', 'max-w-4xl')
@section('content')
<a href="{{ route('booking.index') }}" class="inline-flex text-xs font-semibold text-brand">‹ Kunjungan saya</a>

@if($b->status === 'cancelled')
{{-- Booking dibatalkan --}}
<div class="mx-auto max-w-lg pt-6 text-center">
  <div class="pop mx-auto mb-5 grid h-20 w-20 place-items-center rounded-full bg-red-100 ring-8 ring-red-50">
    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
  </div>
  <h1 class="text-2xl font-extrabold">Booking dibatalkan</h1>
  <span class="badge badge-cancelled mt-2">{{ $b->status_label }}</span>
  <p class="mx-auto mt-3 max-w-xs text-sm text-neutral-500">Slot {{ $b->booking_date->translatedFormat('l, j M') }} {{ $b->time_short }} sudah dilepas untuk pasien lain.</p>
  @if($b->cancel_reason)<p class="mx-auto mt-3 max-w-xs rounded-xl bg-red-50 p-3 text-xs text-red-800"><b>Alasan:</b> {{ $b->cancel_reason }}</p>@endif
  <div class="mt-8 space-y-2"><a href="{{ route('booking.services') }}" class="btn">Booking jadwal baru</a><a href="{{ route('home') }}" class="block py-2 text-sm font-semibold text-brand">Kembali ke beranda</a></div>
</div>
@else
<div class="mb-5 mt-3 flex items-start justify-between gap-3">
  <h1 class="text-2xl font-extrabold sm:text-3xl">Detail kunjungan</h1>
  <span class="badge badge-{{ $b->status }} mt-2 shrink-0">{{ $b->status_label }}</span>
</div>

<div class="grid gap-5 lg:grid-cols-5">
  <div class="space-y-4 lg:col-span-3">
    <div class="card space-y-3 text-sm">
      @foreach([['Layanan', $b->service->name], ['Tanggal', $b->booking_date->translatedFormat('l, j M Y')], ['Jam', $b->time_short . ' WIB'], ['Bidan', $b->practitioner->title . ' ' . $b->practitioner->name], ['Kode booking', $b->code]] as [$k, $v])
      <div class="flex justify-between gap-3 {{ $loop->last ? 'border-t border-dashed pt-3' : '' }}"><span class="text-neutral-500">{{ $k }}</span><b class="text-right {{ $loop->last ? 'font-mono text-brand' : '' }}">{{ $v }}</b></div>
      @endforeach
    </div>

    @if($b->previous_schedule)
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900"><b>Jadwal diubah oleh klinik</b><br>Jadwal lama: <s>{{ $b->previous_schedule }}</s>@if($b->note)<br>Catatan: {{ $b->note }}@endif</div>
    @elseif($b->note)
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900"><b>Catatan dari klinik</b><br>{{ $b->note }}</div>
    @endif
  </div>

  <div class="space-y-4 lg:col-span-2">
    @if($b->status === 'pending')
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900"><p class="font-bold">⏳ Menunggu konfirmasi</p><p class="mt-1">Petugas sedang mengecek slot. Kami kabari lewat WhatsApp ke {{ auth()->user()->phone }}.</p></div>
    @elseif($b->status === 'confirmed')
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900"><p class="font-bold">✅ Jadwal sudah dikonfirmasi</p><p class="mt-1">Pengingat dikirim otomatis via WhatsApp ke {{ auth()->user()->phone }}.</p></div>
    @endif
    <div class="rounded-2xl border border-brand/20 bg-soft p-4 text-xs text-brand-dark"><p class="font-bold">🎟️ Saat tiba di klinik</p><p class="mt-1">Tunjukkan kode booking <b>{{ $b->code }}</b> kepada petugas.</p></div>

    @if($b->can_change)
    <div class="space-y-2 pt-1">
      <a href="{{ route('booking.cancel.form', $b) }}" class="btn-out !border-red-300 !text-red-600 hover:!bg-red-50">Batalkan booking</a>
      <p class="text-center text-[11px] text-neutral-500">Pembatalan paling lambat H-1.</p>
    </div>
    @endif
  </div>
</div>
@endif
@endsection
