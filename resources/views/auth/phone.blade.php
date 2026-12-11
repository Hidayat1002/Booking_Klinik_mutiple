@extends('layouts.app')
@section('width', 'max-w-lg')
@section('content')
<h1 class="text-xl font-bold">Lengkapi nomor HP</h1>
<p class="mb-5 mt-1 text-xs text-neutral-500">Nomor WhatsApp dipakai klinik untuk mengirim pengingat jadwal (H-3 dan H-1).</p>
<form method="POST" action="{{ route('phone.save') }}" class="space-y-3">@csrf
  <input name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" placeholder="0812 3456 7890">
  @error('phone')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
  <button class="btn">Simpan</button>
</form>
@endsection
