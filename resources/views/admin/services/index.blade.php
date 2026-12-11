@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
<x-page-head title="Data Layanan" sub="Jenis konsultasi yang bisa dipilih pasien saat booking.">
  <a href="{{ route('admin.services.create') }}" class="b-pri"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Tambah layanan</a>
</x-page-head>

@if($errors->has('service'))<div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">⚠️ {{ $errors->first('service') }}</div>@endif

<div class="flex flex-wrap items-center gap-2">
  <a href="{{ route('admin.services.index') }}" class="chip {{ $tab !== 'trashed' ? 'chip-on' : '' }}">Aktif &amp; nonaktif</a>
  <a href="{{ route('admin.services.index', ['tab' => 'trashed']) }}" class="chip {{ $tab === 'trashed' ? 'chip-on' : '' }}">Dihapus ({{ $trashedCount }})</a>
  <form method="GET" class="ml-auto flex gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari layanan" class="input !w-44 !py-1.5">
  </form>
</div>

<div class="stagger mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
@forelse($services as $s)
  @php
    $n = strtolower($s->name);
    $icon = str_contains($n, 'usg') ? '🩻' : (str_contains($n, 'kb') ? '💊' : (str_contains($n, 'hamil') ? '🤰' : (str_contains($n, 'imunisasi') ? '💉' : (str_contains($n, 'bayi') ? '👶' : (str_contains($n, 'konsultasi') ? '💬' : '🌸')))));
  @endphp
  <div class="card flex flex-col p-5 {{ ! $s->is_active || $s->trashed() ? 'opacity-75' : '' }}">
    <div class="flex items-start justify-between">
      <span class="grid h-12 w-12 place-items-center rounded-2xl bg-soft text-2xl">{{ $icon }}</span>
      @if($s->trashed())<span class="badge badge-cancelled">Dihapus</span>
      @elseif($s->is_active)<span class="badge badge-confirmed">Aktif</span>
      @else<span class="badge badge-done">Nonaktif</span>@endif
    </div>
    <p class="mt-3 text-lg font-bold">{{ $s->name }}</p>
    <p class="mt-1 flex-1 text-xs text-neutral-500">{{ $s->description ?: 'Tanpa deskripsi' }}</p>
    <div class="mt-3 flex items-center justify-between border-t border-dashed pt-3 text-sm">
      <b class="text-brand">Rp{{ number_format($s->price, 0, ',', '.') }}</b>
      <span class="text-xs text-neutral-500">± {{ $s->duration_minutes }} mnt · {{ $s->bookings_count }} booking</span>
    </div>

    <div class="mt-3 flex flex-wrap gap-2 text-xs">
      @if($s->trashed())
        <form method="POST" action="{{ route('admin.services.restore', $s->id) }}">@csrf<button class="rounded-lg border px-3 py-1.5">Pulihkan</button></form>
      @else
        <a href="{{ route('admin.services.edit', $s) }}" class="rounded-lg border px-3 py-1.5 hover:bg-soft">Edit</a>
        <form method="POST" action="{{ route('admin.services.toggle', $s) }}">@csrf<button class="rounded-lg border px-3 py-1.5 hover:bg-neutral-50">{{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
        <form method="POST" action="{{ route('admin.services.destroy', $s) }}" onsubmit="return confirm('Hapus layanan ini? Riwayat booking lama tetap aman. Bisa dipulihkan dari tab Dihapus.')">@csrf @method('DELETE')<button class="rounded-lg border border-red-300 px-3 py-1.5 text-red-600 hover:bg-red-50">Hapus</button></form>
      @endif
    </div>
  </div>
@empty
  <p class="card py-10 text-center text-sm text-neutral-500 sm:col-span-2 lg:col-span-3">Belum ada layanan.</p>
@endforelse
</div>
@endsection
