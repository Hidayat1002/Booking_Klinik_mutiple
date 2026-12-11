@extends('layouts.app')
@section('width', 'max-w-md')
@section('content')
<a href="{{ route('admin.clinic.index', ['tab' => 'praktik']) }}" class="text-xs text-brand">‹ Jadwal Pelayanan</a>
<h1 class="mb-1 mt-3 text-xl font-bold">Edit jam praktik</h1>
<p class="mb-4 text-sm text-neutral-500">{{ $s->practitioner->full_name }} · {{ $days[$s->day_of_week] }}</p>

<form method="POST" action="{{ route('admin.clinic.schedule.update', $s) }}" class="card space-y-3 text-sm">
  @csrf @method('PUT')
  <div class="grid grid-cols-2 gap-3">
    <div><label class="text-xs">Mulai</label><input type="time" min="{{ \App\Support\ClinicHours::open() }}" max="{{ \App\Support\ClinicHours::close() }}" name="start_time" value="{{ old('start_time', substr($s->start_time, 0, 5)) }}" class="input" required></div>
    <div><label class="text-xs">Selesai</label><input type="time" min="{{ \App\Support\ClinicHours::open() }}" max="{{ \App\Support\ClinicHours::close() }}" name="end_time" value="{{ old('end_time', substr($s->end_time, 0, 5)) }}" class="input" required></div>
    <div><label class="text-xs">Durasi slot (menit)</label><input type="number" name="slot_minutes" value="{{ old('slot_minutes', $s->slot_minutes) }}" min="10" max="240" class="input" required></div>
    <div><label class="text-xs">Kuota / slot</label><input type="number" name="quota_per_slot" value="{{ old('quota_per_slot', $s->quota_per_slot) }}" min="1" max="20" class="input" required></div>
  </div>
  <p class="rounded-lg bg-soft px-3 py-2 text-[11px] text-brand-dark">🕘 Jam kerja klinik <b>{{ \App\Support\ClinicHours::label() }}</b>. Jam praktik harus berada di dalam rentang ini.</p>
  @if($errors->any())
  <div class="rounded-lg bg-red-50 p-3 text-xs text-red-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
  @endif
  <button class="btn">Simpan perubahan</button>
</form>
@endsection
