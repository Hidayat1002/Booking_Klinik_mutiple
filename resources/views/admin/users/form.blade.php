@extends('layouts.app')
@section('width', 'max-w-lg')
@section('content')
@php
$editing = $user !== null;
$isStaffForm = $mode === 'users';
$noun = $isStaffForm ? 'petugas' : 'pasien';
$self = $editing && $user->id === auth()->id();
$roleNow = old('role', $user->role ?? 'staff');
@endphp

<x-page-head :title="($editing ? 'Edit ' : 'Tambah ') . ($isStaffForm ? 'akun petugas' : 'pasien')" :back="route($base . '.index')" :back-label="$isStaffForm ? 'Petugas & Hak Akses' : 'Kelola pasien'" />

<form method="POST" action="{{ $editing ? route($base . '.update', $user) : route($base . '.store') }}" class="card space-y-3 text-sm" autocomplete="off"
   >
    @csrf
    @if($editing) @method('PUT') @endif

    @if($isStaffForm)
    {{-- Peran dipilih lebih dulu: menentukan isian lain --}}
    <div>
        <label class="text-xs font-semibold">Peran</label>
        @if($self)
        <input type="hidden" name="role" value="{{ $user->role }}">
        <p class="input bg-neutral-100 text-neutral-500">{{ $user->role_label }} (peran akun sendiri tidak bisa diubah)</p>
        @else
        <div class="mt-1 grid grid-cols-3 gap-2" id="role-pick">
            @foreach(['owner' => ['Owner', 'Pemilik klinik. Akses penuh.'], 'staff' => ['Petugas', 'Admin harian klinik.'], 'midwife' => ['Bidan', 'Menyetujui booking pasiennya.']] as $k => [$label, $hint])
            <label class="cursor-pointer rounded-xl border p-3 text-center transition has-[:checked]:border-brand has-[:checked]:bg-soft">
                <input type="radio" name="role" value="{{ $k }}" class="sr-only" @checked($roleNow === $k)>
                <span class="block font-bold">{{ $label }}</span>
                <span class="mt-0.5 block text-[10px] leading-tight text-neutral-500">{{ $hint }}</span>
            </label>
            @endforeach
        </div>
        @error('role')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        @endif
    </div>
    @endif

    <div>
        <label class="text-xs">Nama lengkap</label>
        <input name="name" value="{{ old('name', $user->name ?? '') }}" class="input" placeholder="Contoh: Rina Putri">
    </div>

    {{-- Khusus bidan: gelar + hubungkan dengan data bidan lama --}}
    @if($isStaffForm)
    <div id="midwife-fields" class="space-y-3 rounded-xl border border-leaf/30 bg-leaf-soft/50 p-3 {{ $roleNow === 'midwife' ? '' : 'hidden' }}">
        <div>
            <label class="text-xs">Gelar yang tampil di jadwal &amp; WhatsApp</label>
            <input name="title" value="{{ old('title', $user?->practitioner?->title ?? 'Bd.') }}" class="input" maxlength="20" placeholder="Bd.">
        </div>
        @if(! $editing && $freeBidan->isNotEmpty())
        <div>
            <label class="text-xs">Hubungkan ke data bidan yang sudah ada (jadwal &amp; booking lama ikut)</label>
            <select name="link_practitioner" class="input">
                <option value="">Buat data bidan baru</option>
                @foreach($freeBidan as $p)
                <option value="{{ $p->id }}" @selected((string) old('link_practitioner') === (string) $p->id)>{{ $p->full_name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <p class="text-[11px] text-leaf">Saat disimpan, bidan otomatis muncul di jadwal dan bisa dipilih pasien. Atur jam praktiknya di menu Jadwal Pelayanan.</p>
    </div>
    @endif

    <div>
        <label class="text-xs">Nomor HP (WhatsApp)</label>
        <input name="phone" value="{{ old('phone', $user->phone ?? '') }}" class="input" inputmode="tel" placeholder="0812 3456 7890">
    </div>
    <div>
        <label class="text-xs">Email</label>
        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="input" placeholder="nama@email.com">
    </div>

    @if($isStaffForm)
    <div>
        <label class="text-xs">NIK Karyawan</label>
        <input name="employee_id" value="{{ old('employee_id', $user->employee_id ?? '') }}" class="input font-mono uppercase" maxlength="30" placeholder="mis. KLN-001">
    </div>
    @endif

    @unless($isStaffForm)
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label class="text-xs">NIK (16 digit)</label>
            <input name="nik" value="{{ old('nik', $user?->nik_hash ? $user->nik : '') }}" class="input font-mono" inputmode="numeric" maxlength="16" placeholder="3273xxxxxxxxxxxx">
        </div>
        <div>
            <label class="text-xs">Tanggal lahir</label>
            <input type="date" name="birth_date" value="{{ old('birth_date', $user?->birth_date?->toDateString()) }}" class="input">
        </div>
    </div>
    <div>
        <label class="text-xs">Alamat lengkap</label>
        <textarea name="address" rows="2" maxlength="255" class="input resize-none" placeholder="Jl., RT/RW, kelurahan, kecamatan, kota">{{ old('address', $user?->address) }}</textarea>
    </div>
    @endunless

    <div>
        <label class="text-xs">Kata sandi {{ $editing ? '(kosongkan jika tidak diubah)' : '' }}</label>
        <input type="password" name="password" class="input" autocomplete="new-password" placeholder="Minimal 8 karakter">
    </div>

    @if($errors->any())
    <div class="rounded-lg bg-red-50 p-3 text-xs text-red-700">
        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
    @endif

    <button class="w-full rounded-lg bg-brand py-3 text-sm font-semibold text-white">{{ $editing ? 'Simpan perubahan' : 'Buat akun' }}</button>
</form>

@if($isStaffForm)
@push('scripts')
<script>
  // Tampilkan isian bidan hanya kalau peran "Bidan" dipilih
  const box = document.getElementById('midwife-fields');
  document.querySelectorAll('#role-pick input[name=role]').forEach(r =>
    r.addEventListener('change', () => box.classList.toggle('hidden', r.value !== 'midwife' || !r.checked)));
  @if($self && $user->role === 'midwife') box.classList.remove('hidden'); @endif
</script>
@endpush
@endif
@endsection
