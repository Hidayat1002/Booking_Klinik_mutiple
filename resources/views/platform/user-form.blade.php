@extends('platform.layout')
@section('title', ($user ? 'Edit ' : 'Tambah ') . $info['noun'])
@section('heading', ($user ? 'Edit ' : 'Tambah ') . $info['noun'])
@section('subheading', $clinic->name)
@section('content')
@php
  $params = ['kid' => $clinic->id, 'kelompok' => $group];
  $roles = ['owner' => 'Owner (admin klinik)', 'staff' => 'Petugas', 'midwife' => 'Bidan'];
  // Saat edit boleh pindah peran; saat tambah mengikuti kelompoknya
  if (! $user) $roles = array_intersect_key($roles, array_flip($info['roles']));
  $roleNow = old('role', $user->role ?? $info['roles'][0]);
@endphp
<div><a class="btn ghost sm" href="{{ route('platform.users.index', $params) }}">← Kembali</a></div>
<form method="POST" class="card stack" style="max-width:640px" autocomplete="off"
      action="{{ $user ? route('platform.users.update', $params + ['user' => $user->id]) : route('platform.users.store', $params) }}">
  @csrf @if($user) @method('PUT') @endif
  @if($errors->any())<div class="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  @if($group !== 'pasien')
    <div><label for="role">Peran</label>
      <select id="role" name="role">@foreach($roles as $k => $l)<option value="{{ $k }}" @selected($roleNow === $k)>{{ $l }}</option>@endforeach</select></div>
  @endif
  <div><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required></div>
  <div class="f2">
    <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required></div>
    <div><label for="phone">Nomor HP (WhatsApp)</label><input id="phone" name="phone" inputmode="tel" value="{{ old('phone', $user->phone ?? '') }}" required></div>
  </div>

  @if($group !== 'pasien')
    <div class="f2">
      <div><label for="eid">NIK Karyawan</label><input id="eid" name="employee_id" maxlength="30" value="{{ old('employee_id', $user->employee_id ?? '') }}" required></div>
      <div><label for="title">Gelar (khusus bidan)</label><input id="title" name="title" maxlength="20" value="{{ old('title', $user?->practitioner?->title ?? 'Bd.') }}"></div>
    </div>
    @if($freeBidan->isNotEmpty())
      <div><label for="link">Hubungkan ke data bidan yang sudah ada (khusus bidan)</label>
        <select id="link" name="link_practitioner"><option value="">Buat data bidan baru</option>
          @foreach($freeBidan as $b)<option value="{{ $b->id }}">{{ $b->full_name }}</option>@endforeach
        </select></div>
    @endif
  @else
    <div class="f2">
      <div><label for="nik">NIK (16 digit)</label><input id="nik" name="nik" maxlength="16" inputmode="numeric" value="{{ old('nik', $user?->nik_hash ? $user->nik : '') }}" required></div>
      <div><label for="dob">Tanggal lahir</label><input id="dob" type="date" name="birth_date" value="{{ old('birth_date', $user?->birth_date?->toDateString()) }}" required></div>
    </div>
    <div><label for="address">Alamat</label><textarea id="address" name="address" rows="2" maxlength="255" required>{{ old('address', $user?->address) }}</textarea></div>
  @endif

  <div><label for="pw">Kata sandi {{ $user ? '(kosongkan jika tidak diubah)' : '(minimal 8 karakter)' }}</label>
    <input id="pw" type="password" name="password" autocomplete="new-password" @required(! $user)></div>
  <button class="btn">{{ $user ? 'Simpan perubahan' : 'Buat akun' }}</button>
</form>
@endsection
