@extends('layouts.app')
@section('width', 'max-w-6xl')
@section('content')
<x-page-head title="Kelola booking" sub="Setujui pendaftaran, catat kedatangan pasien, dan selesaikan kunjungan." />

<form method="GET" class="flex flex-wrap items-center gap-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama pasien, HP, atau kode booking" aria-label="Cari booking" class="input !w-auto min-w-0 flex-[1_1_280px]">
    <input type="date" name="date" value="{{ request('date') }}" class="input !w-auto" aria-label="Tanggal">
    <button class="b-pri">Cari</button>
    <a href="{{ route('admin.bookings', ['tab' => $tab]) }}" class="px-2 py-2 text-sm font-bold text-mute">Reset</a>
</form>

<div class="mt-4 flex flex-wrap gap-2">
    @foreach(['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'all' => 'Semua'] as $k => $label)
    <a href="{{ route('admin.bookings', ['tab' => $k]) }}" class="chip {{ $tab === $k ? 'chip-on' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="mt-4">
    @include('admin._table', ['items' => $bookings, 'empty' => 'Tidak ada booking.', 'showDate' => true])
</div>
@endsection
