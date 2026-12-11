@extends('layouts.app')
@section('width', 'max-w-lg')
@section('content')
@php $isPatient = $user->role === 'patient'; @endphp
<div class="card fade-up mt-4 p-6 sm:p-8">
  <div class="mb-4 grid h-12 w-12 place-items-center rounded-2xl bg-soft text-2xl">🪪</div>
  <h1 class="text-2xl font-extrabold">Lengkapi data diri</h1>
  <p class="mb-5 mt-1 text-sm text-neutral-500">
    @if($isPatient) Data ini diperlukan klinik untuk identifikasi pasien dan mengirim konfirmasi lewat WhatsApp. Hanya sekali.
    @else Nomor WhatsApp dipakai klinik untuk mengirim pengingat jadwal, dan NIK Karyawan untuk identitas petugas. Hanya sekali. @endif
  </p>
  <form method="POST" action="{{ route('profile.save') }}" class="space-y-4">@csrf
    <div><label class="label" for="phone">Nomor WhatsApp</label><input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="input" inputmode="tel" placeholder="0812 3456 7890"></div>
    @if($isPatient) @include('auth._identity', ['user' => $user])
    @elseif($user->role !== 'superadmin')
      <div><label class="label" for="employee_id">NIK Karyawan</label><input id="employee_id" name="employee_id" value="{{ old('employee_id', $user->employee_id) }}" class="input font-mono uppercase" maxlength="30" placeholder="mis. KLN-001"></div>
    @endif
    @if($errors->any())<div class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <button class="btn">Simpan</button>
  </form>
</div>
@endsection
