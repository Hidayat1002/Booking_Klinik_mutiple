@extends('layouts.app')
@section('content')
@include('auth._tabs', ['tab' => 'masuk'])
@if(! empty($asLabel))
  <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-soft px-3 py-1 text-xs font-extrabold text-plum">Masuk sebagai {{ $asLabel }} <a href="{{ route('portal') }}" class="font-bold text-brand underline">ganti</a></p>
@endif
<h1 class="text-3xl font-extrabold">{{ ! empty($asLabel) ? 'Masuk, ' . $asLabel : 'Selamat datang kembali' }}</h1>
<p class="mb-6 mt-1 text-sm text-mute">Pakai email atau nomor HP yang sudah terdaftar di klinik ini.</p>
<form method="POST" class="space-y-4">@csrf
  <input type="hidden" name="sebagai" value="{{ $as ?? '' }}">
  <div><label class="label" for="login">Nomor HP atau email</label><input id="login" name="login" value="{{ old('login') }}" class="input py-3" autocomplete="username" placeholder="nama@email.com / 0812 3456 7890"></div>
  <div>
    <label class="label" for="password">Kata sandi</label>
    <div class="relative">
      <input id="password" type="password" name="password" class="input py-3 pr-20" autocomplete="current-password">
      <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-plum"
              onclick="const i=this.previousElementSibling;i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Lihat':'Sembunyi'">Lihat</button>
    </div>
  </div>
  @error('login')<p class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-700">{{ $message }}</p>@enderror
  <button class="btn mt-2 py-3.5">Masuk</button>
</form>
@include('auth._google')
<p class="mt-5 text-center text-xs text-mute">Belum punya akun? Pilih “Daftar baru” di atas.</p>
<p class="mt-3 text-center text-xs"><a href="{{ route('portal') }}" class="text-mute underline">← Pilih peran lain</a></p>
@endsection
