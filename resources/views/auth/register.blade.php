@extends('layouts.app')
@section('content')
@include('auth._tabs', ['tab' => 'daftar'])
<h1 class="text-3xl font-extrabold">Buat akun pasien</h1>
<p class="mb-6 mt-1 text-sm text-neutral-500">Daftar untuk booking pemeriksaan, USG, dan KB tanpa antre lama.</p>
<form method="POST" class="space-y-4">@csrf
  <div><label class="label" for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" class="input" autocomplete="name" placeholder="Contoh: Rina Putri"></div>
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
    <div><label class="label" for="phone">Nomor HP (WhatsApp)</label><input id="phone" name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" autocomplete="off" placeholder="0812 3456 7890"></div>
    <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="input" autocomplete="off" placeholder="nama@email.com"></div>
  </div>
  @include('auth._identity')
  <div><label class="label" for="password">Kata sandi</label><input id="password" type="password" name="password" class="input" autocomplete="new-password" placeholder="Minimal 8 karakter"></div>
  @if($errors->any())<div class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
  <button class="btn mt-2">Daftar</button>
</form>
@include('auth._google')
<p class="mt-5 text-center text-xs text-neutral-500">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand">Masuk</a></p>
@endsection
