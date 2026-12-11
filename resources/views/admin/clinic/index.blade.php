@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
@php
  $tab = in_array(request('tab'), ['praktik', 'libur', 'pengumuman'], true) ? request('tab') : 'praktik';
  $tabs = ['praktik' => 'Jam praktik bidan', 'libur' => 'Libur klinik', 'pengumuman' => 'Pengumuman'];
@endphp

<x-page-head title="Jadwal Pelayanan" sub="Jam yang diatur di sini menentukan slot yang bisa dibooking pasien." />

@if($errors->any())
<div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
  @foreach($errors->all() as $e)<p>⚠️ {{ $e }}</p>@endforeach
</div>
@endif

<div class="flex flex-wrap gap-2">
  @foreach($tabs as $k => $label)
  <a href="{{ route('admin.clinic.index', ['tab' => $k]) }}" class="chip {{ $tab === $k ? 'chip-on' : '' }}">{{ $label }}</a>
  @endforeach
</div>

{{-- ===== JAM PRAKTIK ===== --}}
@if($tab === 'praktik')
<div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
  <div class="space-y-4">
    <section class="card">
      <h2 class="sec-title">Gambaran satu minggu</h2>
      <p class="mb-4 text-sm text-mute">Hari yang kosong berarti belum ada bidan yang praktik.</p>
      <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 xl:grid-cols-7">
        @foreach($days as $n => $label)
        <div class="flex min-w-0 flex-col gap-2">
          <p class="rounded-[10px] bg-[#f8eef2] py-1.5 text-center text-[13.5px] font-extrabold">{{ $label }}</p>
          @php $any = false; @endphp
          @foreach($bidan as $p)
            @foreach($p->schedules->where('day_of_week', $n) as $s)
              @php $any = true; @endphp
              <div class="rounded-xl px-2.5 py-2 {{ $loop->parent->odd ? 'bg-soft text-[#6b1840]' : 'bg-leaf-soft text-[#0f513a]' }}">
                <p class="break-words text-[13px] font-extrabold leading-tight">{{ $p->full_name }}</p>
                <p class="text-[12.5px]">{{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }}</p>
              </div>
            @endforeach
          @endforeach
          @unless($any)<div class="grid min-h-16 place-items-center rounded-xl border-[1.5px] border-dashed border-[#e6cbd8] text-[13px] font-semibold text-mute">Kosong</div>@endunless
        </div>
        @endforeach
      </div>
    </section>
    @forelse($bidan as $p)
    <section class="card p-0">
      <div class="flex items-center justify-between border-b px-4 py-3">
        <p class="font-bold">{{ $p->full_name }}</p>
        <span class="badge">{{ $p->schedules->count() }} jadwal</span>
      </div>
      @forelse($p->schedules as $s)
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-dashed px-4 py-2.5 text-sm last:border-0">
        <div>
          <span class="inline-block w-16 font-semibold">{{ $days[$s->day_of_week] }}</span>
          {{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }}
          <span class="ml-1 text-xs text-neutral-500">slot {{ $s->slot_minutes }} mnt · kuota {{ $s->quota_per_slot }}</span>
        </div>
        <div class="flex gap-2 text-xs">
          <a href="{{ route('admin.clinic.schedule.edit', $s) }}" class="rounded-lg border px-3 py-1 hover:bg-soft">Edit</a>
          <form method="POST" action="{{ route('admin.clinic.schedule.destroy', $s) }}" onsubmit="return confirm('Hapus jadwal {{ $days[$s->day_of_week] }} ini?')">@csrf @method('DELETE')
            <button class="rounded-lg border border-red-300 px-3 py-1 text-red-600 hover:bg-red-50">Hapus</button>
          </form>
        </div>
      </div>
      @empty
      <p class="px-4 py-4 text-sm text-neutral-500">Belum ada jam praktik. Tambahkan lewat formulir di samping.</p>
      @endforelse
    </section>
    @empty
    <p class="card text-sm text-neutral-500">Belum ada bidan aktif. Owner dapat menambah bidan lewat menu Petugas.</p>
    @endforelse
  </div>

  <aside>
    <form method="POST" action="{{ route('admin.clinic.schedule.store') }}" class="card space-y-3 border-2 !border-[#e9a9c3] text-sm lg:sticky lg:top-6">
      @csrf
      <p class="font-bold">Tambah jam praktik</p>
      <div>
        <label class="text-xs">Bidan</label>
        <select name="practitioner_id" class="input" required>
          @foreach($bidan as $p)<option value="{{ $p->id }}" @selected(old('practitioner_id') == $p->id)>{{ $p->full_name }}</option>@endforeach
        </select>
      </div>
      <div>
        <label class="text-xs">Hari (boleh lebih dari satu)</label>
        <div class="mt-1 flex flex-wrap gap-1.5">
          @foreach($days as $n => $label)
          <label class="cursor-pointer rounded-full border px-3 py-1 text-xs transition has-[:checked]:border-brand has-[:checked]:bg-brand has-[:checked]:text-white">
            <input type="checkbox" name="days[]" value="{{ $n }}" class="sr-only" @checked(in_array($n, old('days', [])))>{{ $label }}
          </label>
          @endforeach
        </div>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="text-xs">Mulai</label><input type="time" min="{{ \App\Support\ClinicHours::open() }}" max="{{ \App\Support\ClinicHours::close() }}" name="start_time" value="{{ old('start_time', '08:00') }}" class="input" required></div>
        <div><label class="text-xs">Selesai</label><input type="time" min="{{ \App\Support\ClinicHours::open() }}" max="{{ \App\Support\ClinicHours::close() }}" name="end_time" value="{{ old('end_time', '16:00') }}" class="input" required></div>
        <div><label class="text-xs">Durasi slot (menit)</label><input type="number" name="slot_minutes" value="{{ old('slot_minutes', 60) }}" min="10" max="240" class="input" required></div>
        <div><label class="text-xs">Kuota / slot</label><input type="number" name="quota_per_slot" value="{{ old('quota_per_slot', 1) }}" min="1" max="20" class="input" required></div>
      </div>
      <p class="rounded-lg bg-soft px-3 py-2 text-[11px] text-brand-dark">🕘 Jam kerja klinik <b>{{ $hoursLabel }}</b>. Jam praktik harus berada di dalam rentang ini.</p>
      <button class="btn">Tambah jadwal</button>
    </form>
  </aside>
</div>
@endif

{{-- ===== LIBUR KLINIK ===== --}}
@if($tab === 'libur')
<div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
  <section class="card p-0">
    <p class="border-b px-4 py-3 font-bold">Libur yang akan datang</p>
    @forelse($closures as $c)
    <div class="flex items-center justify-between gap-2 border-b border-dashed px-4 py-3 text-sm last:border-0">
      <div>
        <p class="font-semibold">{{ $c->date->translatedFormat('l, j F Y') }}</p>
        <p class="text-xs text-neutral-500">{{ $c->reason ?: 'Tanpa keterangan' }}@if($c->user) · oleh {{ $c->user->name }}@endif</p>
      </div>
      <form method="POST" action="{{ route('admin.clinic.closure.destroy', $c) }}" onsubmit="return confirm('Hapus libur ini? Pasien bisa booking lagi di tanggal itu.')">@csrf @method('DELETE')
        <button class="rounded-lg border border-red-300 px-3 py-1 text-xs text-red-600 hover:bg-red-50">Hapus</button>
      </form>
    </div>
    @empty
    <p class="px-4 py-6 text-sm text-neutral-500">Belum ada libur terjadwal. Semua hari kerja bisa dibooking.</p>
    @endforelse
  </section>
  <aside>
    <form method="POST" action="{{ route('admin.clinic.closure.store') }}" class="card space-y-3 text-sm">
      @csrf
      <p class="font-bold">Tandai klinik libur</p>
      <div><label class="text-xs">Tanggal</label><input type="date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date') }}" class="input" required></div>
      <div><label class="text-xs">Alasan (opsional)</label><input name="reason" maxlength="100" value="{{ old('reason') }}" class="input" placeholder="Contoh: Cuti bersama"></div>
      <button class="btn">Simpan libur</button>
    </form>
  </aside>
</div>
@endif

{{-- ===== PENGUMUMAN ===== --}}
@if($tab === 'pengumuman')
<div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
  <section class="card p-0">
    <p class="border-b px-4 py-3 font-bold">Pengumuman</p>
    @forelse($announcements as $a)
    <div class="border-b border-dashed px-4 py-3 text-sm last:border-0">
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
          <p class="font-semibold">{{ $a->title }} @if($a->published_at)<span class="badge badge-confirmed ml-1">Tayang</span>@else<span class="badge badge-done ml-1">Disembunyikan</span>@endif</p>
          <p class="mt-0.5 text-xs text-neutral-600">{{ $a->body }}</p>
        </div>
        <div class="flex shrink-0 gap-2 text-xs">
          <form method="POST" action="{{ route('admin.clinic.announcement.toggle', $a) }}">@csrf<button class="rounded-lg border px-3 py-1 hover:bg-soft">{{ $a->published_at ? 'Sembunyikan' : 'Tayangkan' }}</button></form>
          <form method="POST" action="{{ route('admin.clinic.announcement.destroy', $a) }}" onsubmit="return confirm('Hapus pengumuman ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-300 px-3 py-1 text-red-600 hover:bg-red-50">Hapus</button></form>
        </div>
      </div>
    </div>
    @empty
    <p class="px-4 py-6 text-sm text-neutral-500">Belum ada pengumuman.</p>
    @endforelse
  </section>
  <aside>
    <form method="POST" action="{{ route('admin.clinic.announcement.store') }}" class="card space-y-3 text-sm">
      @csrf
      <p class="font-bold">Pengumuman baru</p>
      <p class="text-[11px] text-neutral-500">Pengumuman terbaru yang tayang muncul di beranda pasien dan halaman awal.</p>
      <div><label class="text-xs">Judul</label><input name="title" maxlength="100" value="{{ old('title') }}" class="input" placeholder="Perubahan jadwal USG" required></div>
      <div><label class="text-xs">Isi</label><textarea name="body" rows="3" maxlength="500" class="input resize-none" placeholder="Selama bulan ini layanan USG dibuka pukul 13.00–16.00." required>{{ old('body') }}</textarea></div>
      <button class="btn">Tayangkan</button>
    </form>
  </aside>
</div>
@endif
@endsection
