@extends('layouts.app')
@section('width', 'max-w-4xl')
@section('content')
@php $editing = $service !== null; @endphp
<x-page-head :title="($editing ? 'Edit' : 'Tambah') . ' layanan'" :back="route('admin.services.index')" back-label="Data Layanan" />

<div class="grid gap-5 lg:grid-cols-5">
  <form method="POST" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}" class="card space-y-4 lg:col-span-3" autocomplete="off">
    @csrf @if($editing) @method('PUT') @endif
    <div><label class="label" for="name">Nama layanan</label><input id="name" name="name" value="{{ old('name', $service->name ?? '') }}" class="input" placeholder="Contoh: Pemeriksaan kehamilan"></div>
    <div><label class="label" for="description">Deskripsi singkat</label><input id="description" name="description" maxlength="255" value="{{ old('description', $service->description ?? '') }}" class="input" placeholder="Tampil di kartu pilihan pasien"></div>
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="label" for="price">Harga (Rp)</label>
        <input id="price" name="price" value="{{ old('price', $service->price ?? '') }}" class="input" inputmode="numeric" placeholder="75000">
      </div>
      <div>
        <label class="label" for="duration_minutes">Durasi (menit)</label>
        <input id="duration_minutes" type="number" min="5" max="480" name="duration_minutes" value="{{ old('duration_minutes', $service->duration_minutes ?? 15) }}" class="input">
      </div>
    </div>
    <label class="flex cursor-pointer items-center gap-3 rounded-xl bg-neutral-50 p-3 text-sm">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-[#c94c73]" @checked(old('is_active', $service->is_active ?? true))>
      <span><b>Layanan aktif</b><span class="block text-xs text-neutral-500">Nonaktif = tidak muncul di pilihan pasien. Booking lama tidak terpengaruh.</span></span>
    </label>
    @if($errors->any())<div class="rounded-xl bg-red-50 p-3 text-xs text-red-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <button class="btn">{{ $editing ? 'Simpan perubahan' : 'Tambah layanan' }}</button>
  </form>

  <aside class="lg:col-span-2">
    <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-neutral-400">Tampilan untuk pasien</p>
    <div class="card flex flex-col p-5">
      <div class="flex items-start justify-between">
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-soft text-2xl">🌸</span>
        <span class="rounded-full bg-neutral-100 px-2.5 py-1 text-[11px] text-neutral-600">± <span id="pvDur">15</span> menit</span>
      </div>
      <p id="pvName" class="mt-4 text-lg font-bold">Nama layanan</p>
      <p id="pvDesc" class="mt-1 text-xs text-neutral-500">Deskripsi singkat</p>
      <div class="mt-4 flex items-center justify-between border-t border-dashed pt-3">
        <p class="font-extrabold text-brand">Rp<span id="pvPrice">0</span></p>
        <span class="text-xs font-semibold text-brand">Pilih jadwal ›</span>
      </div>
    </div>
  </aside>
</div>
@endsection

@push('scripts')
<script>
  const $ = id => document.getElementById(id);
  const fmt = v => (parseInt(String(v).replace(/\D/g, '')) || 0).toLocaleString('id-ID');
  const sync = () => {
    $('pvName').textContent = $('name').value || 'Nama layanan';
    $('pvDesc').textContent = $('description').value || 'Deskripsi singkat';
    $('pvPrice').textContent = fmt($('price').value);
    $('pvDur').textContent = $('duration_minutes').value || 15;
  };
  ['name', 'description', 'price', 'duration_minutes'].forEach(i => $(i).addEventListener('input', sync));
  sync();
</script>
@endpush
