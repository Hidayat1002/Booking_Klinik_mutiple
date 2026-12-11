@extends('layouts.app')
@section('width', 'max-w-lg')
@section('content')
<x-page-head :title="'Edit booking ' . $booking->code" :back="route('admin.bookings')" back-label="Kelola booking" />

<form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="card space-y-3 text-sm">
    @csrf @method('PUT')
    <p class="text-xs text-neutral-500">Pasien: <b>{{ $booking->user->name }}</b> · {{ $booking->user->phone }}</p>

    <div>
        <label class="text-xs">Layanan</label>
        <select name="service_id" class="input">
            @foreach($services as $s)
            <option value="{{ $s->id }}" @selected(old('service_id', $booking->service_id) == $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-xs">Bidan</label>
        <select name="practitioner_id" class="input">
            @foreach($practitioners as $p)
            <option value="{{ $p->id }}" @selected(old('practitioner_id', $booking->practitioner_id) == $p->id)>{{ $p->title }} {{ $p->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-xs">Tanggal</label>
        <input type="date" name="booking_date" class="input" value="{{ old('booking_date', $booking->booking_date->toDateString()) }}">
    </div>
    <div>
        <label class="text-xs">Jam</label>
        <input type="time" name="booking_time" class="input" value="{{ old('booking_time', $booking->time_short) }}">
    </div>
    <div>
        <label class="text-xs">Status</label>
        <select name="status" class="input">
            @foreach(\App\Models\Booking::LABELS as $k => $label)
            <option value="{{ $k }}" @selected(old('status', $booking->status) === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-xs">Catatan</label>
        <input type="text" name="note" class="input" value="{{ old('note', $booking->note) }}">
    </div>

    @if($errors->any())
    <div class="rounded-lg bg-red-50 p-3 text-xs text-red-700">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif

    <button class="w-full rounded-lg bg-brand py-3 text-sm font-semibold text-white">Simpan perubahan</button>
</form>
@endsection