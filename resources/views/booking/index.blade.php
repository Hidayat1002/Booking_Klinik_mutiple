@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
@php $tab = request('tab') === 'riwayat' ? 'riwayat' : 'akan'; @endphp
<x-page-head title="Kunjungan saya" sub="Semua jadwal kunjungan Bunda di satu tempat.">
  <a href="{{ route('booking.services') }}" class="b-pri">+ Booking baru</a>
</x-page-head>

<div class="flex flex-wrap gap-2">
  <a href="{{ route('booking.index') }}" class="chip {{ $tab === 'akan' ? 'chip-on' : '' }}">Akan datang ({{ $upcoming->count() }})</a>
  <a href="{{ route('booking.index', ['tab' => 'riwayat']) }}" class="chip {{ $tab === 'riwayat' ? 'chip-on' : '' }}">Riwayat</a>
</div>

<div class="stagger mt-4 grid gap-3 md:grid-cols-2">
@if($tab === 'akan')
  @forelse($upcoming as $b) @include('booking._row', ['b' => $b])
  @empty
  <div class="card py-10 text-center md:col-span-full">
    <p class="text-4xl">🗓️</p>
    <p class="mt-2 text-sm text-neutral-500">Belum ada jadwal.</p>
    <a href="{{ route('booking.services') }}" class="mt-3 inline-block text-sm font-semibold text-brand">Buat booking pertama ›</a>
  </div>
  @endforelse
@else
  @forelse($history as $b) @include('booking._row', ['b' => $b])
  @empty <p class="card py-10 text-center text-sm text-neutral-500 md:col-span-full">Belum ada riwayat.</p>
  @endforelse
@endif
</div>
@endsection
