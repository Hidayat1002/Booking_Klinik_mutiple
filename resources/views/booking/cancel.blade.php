@extends('layouts.app')
@section('width', 'max-w-lg')
@section('content')
<a href="{{ route('booking.show', $b) }}" class="inline-flex text-xs font-semibold text-brand">‹ Kembali</a>
<h1 class="mt-3 text-2xl font-extrabold">Batalkan booking?</h1>
<p class="mb-5 mt-1 text-sm text-neutral-500">{{ $b->service->name }} · {{ $b->booking_date->translatedFormat('l, j M') }} {{ $b->time_short }}</p>

<form method="POST" action="{{ route('booking.cancel', $b) }}" class="space-y-4">@csrf
  <fieldset>
    <legend class="label">Alasan pembatalan</legend>
    <div class="space-y-2">
      @foreach($reasons as $r)
      <label class="block">
        <input type="radio" name="reason" value="{{ $r }}" class="peer sr-only" @checked(old('reason', $reasons[0]) === $r)>
        <span class="flex items-center gap-3 rounded-2xl border border-neutral-200 bg-white px-4 py-3.5 text-sm transition hover:border-brand/50 peer-checked:border-brand peer-checked:bg-soft/60 peer-checked:font-semibold peer-checked:[&_b]:block peer-checked:[&_i]:border-brand peer-focus-visible:ring-4 peer-focus-visible:ring-brand/20">
          <i class="grid h-5 w-5 shrink-0 place-items-center rounded-full border-2 border-neutral-300"><b class="hidden h-2.5 w-2.5 rounded-full bg-brand"></b></i>{{ $r }}
        </span>
      </label>
      @endforeach
    </div>
  </fieldset>
  @error('reason')<p class="text-xs text-red-600">{{ $message }}</p>@enderror

  <div><label class="label" for="note">Catatan (opsional)</label><input id="note" name="note" maxlength="150" value="{{ old('note') }}" class="input" placeholder="Tulis catatan untuk klinik"></div>

  <div class="space-y-2 pt-2">
    <button class="w-full rounded-xl bg-red-600 py-3 text-sm font-semibold text-white shadow-md shadow-red-600/25 transition hover:bg-red-700 active:scale-[.98]">Ya, batalkan</button>
    <a href="{{ route('booking.show', $b) }}" class="block py-2 text-center text-sm font-semibold text-brand">Tidak jadi</a>
  </div>
</form>
@endsection
