#!/usr/bin/env bash
# Jalankan di root project setelah sprint1b:  bash setup-sprint1c.sh
set -e

# ---------- CSS: komponen di @layer (supaya bisa di-override) + skala font per layar ----------
cat > resources/css/app.css <<'EOF'
@import 'tailwindcss';
@source '../views/**/*.blade.php';
@theme {
  --color-brand: #c94c73;
  --color-blush: #fff7f8;
  --color-soft: #fbe4ea;
  --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
/* Semua ukuran (rem) ikut membesar di layar lebar */
html { font-size: 16px; }
@media (min-width: 1280px) { html { font-size: 17px; } }
@media (min-width: 1536px) { html { font-size: 18px; } }

@layer components {
  .btn { @apply block w-full rounded-lg bg-brand py-3 text-center text-sm font-semibold text-white; }
  .btn-out { @apply block w-full rounded-lg border border-brand bg-white py-3 text-center text-sm font-semibold text-brand; }
  .input { @apply w-full rounded-lg border border-neutral-200 bg-white px-3 py-2.5 text-sm; }
  .card { @apply rounded-xl border border-neutral-100 bg-white p-4; }
  .badge { @apply inline-block rounded-full bg-soft px-2 py-0.5 text-[11px] font-medium text-brand; }
}
EOF

# ---------- Layout: HP (bottom nav) -> tablet/laptop (top nav) -> layar lebar (split auth) ----------
cat > resources/views/layouts/app.blade.php <<'EOF'
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Klinik Bidan Sehati</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-blush font-sans text-neutral-800">
@guest
<div class="min-h-screen lg:grid lg:grid-cols-2">
  <div class="hidden bg-brand p-12 text-white lg:flex lg:flex-col lg:justify-center xl:p-20">
    <h2 class="text-3xl font-bold xl:text-4xl">Klinik Bidan Sehati</h2>
    <p class="mt-3 max-w-sm text-sm opacity-90">Booking pemeriksaan, USG, dan KB dari rumah. Cek jadwal klinik, dapat pengingat, tanpa antre lama.</p>
  </div>
  <div class="mx-auto w-full max-w-md px-4 py-10 sm:px-6 lg:self-center lg:py-0">@yield('content')</div>
</div>
@endguest
@auth
<header class="hidden border-b bg-white md:block"><div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-3 lg:px-8">
  <a href="{{ route('home') }}" class="font-bold text-brand">Klinik Bidan Sehati</a>
  <nav class="flex items-center gap-6 text-sm">
    <a href="{{ route('home') }}" class="{{ request()->is('/') ? 'font-bold text-brand' : 'text-neutral-600' }}">Beranda</a>
    <a href="{{ route('booking.index') }}" class="{{ request()->is('jadwal*') ? 'font-bold text-brand' : 'text-neutral-600' }}">Jadwal Bunda</a>
    <span class="hidden text-neutral-400 lg:inline">{{ auth()->user()->name }}</span>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-neutral-600">Keluar</button></form>
  </nav></div></header>
<main class="mx-auto w-full @yield('width', 'max-w-6xl') px-4 pb-24 pt-6 sm:px-6 md:pb-10 md:pt-8 lg:px-8">
  @if(session('ok'))<div class="mb-3 rounded-lg bg-green-50 p-3 text-xs text-green-800">{{ session('ok') }}</div>@endif
  @yield('content')
</main>
<nav class="fixed bottom-0 left-0 flex w-full justify-around border-t bg-white py-2 text-[11px] md:hidden">
  <a href="{{ route('home') }}" class="px-4 py-1 {{ request()->is('/') ? 'font-bold text-brand' : 'text-neutral-500' }}">Beranda</a>
  <a href="{{ route('booking.index') }}" class="px-4 py-1 {{ request()->is('jadwal*') ? 'font-bold text-brand' : 'text-neutral-500' }}">Jadwal</a>
  <form method="POST" action="{{ route('logout') }}">@csrf<button class="px-4 py-1 text-neutral-500">Keluar</button></form>
</nav>
@endauth
</body></html>
EOF

# ---------- Beranda: 1 kolom (HP) -> 2/3 + 1/3 (laptop ke atas) ----------
cat > resources/views/home.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<div class="mb-5"><p class="text-xs text-neutral-500">Selamat datang,</p><h1 class="text-xl font-bold sm:text-2xl">{{ auth()->user()->name }}</h1></div>
<div class="grid gap-4 lg:grid-cols-3">
  <div class="space-y-3 lg:col-span-2">
    @if($next)
    <a href="{{ route('booking.show', $next) }}" class="block rounded-xl bg-brand p-5 text-white">
      <p class="text-[11px] opacity-80">Kunjungan berikutnya</p>
      <p class="text-lg font-bold sm:text-xl">{{ $next->service->name }}</p>
      <p class="text-xs">{{ $next->booking_date->translatedFormat('l, j M Y') }} · {{ $next->time_short }} WIB</p>
      <span class="mt-2 inline-block rounded-full bg-white/20 px-2 py-0.5 text-[11px]">{{ $next->status_label }}</span>
    </a>
    @else
    <div class="card text-sm text-neutral-500">Belum ada kunjungan terjadwal.</div>
    @endif
    <div class="sm:max-w-xs"><a href="{{ route('booking.services') }}" class="btn">+ Booking kunjungan</a></div>
  </div>
  <div class="space-y-3">
    <div class="card flex items-center justify-between">
      <div><p class="text-[11px] text-neutral-500">Status klinik hari ini</p><p class="font-bold">{{ $hours }}</p></div>
      <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $open ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500' }}">{{ $open ? 'Buka' : 'Tutup' }}</span>
    </div>
    @if($announcement)
    <div class="rounded-xl bg-amber-50 p-4"><p class="text-xs font-bold text-amber-800">{{ $announcement->title }}</p><p class="mt-1 text-xs text-amber-900">{{ $announcement->body }}</p></div>
    @endif
  </div>
</div>
@endsection
EOF

# ---------- Jadwal Bunda: 1 -> 2 -> 3 kolom ----------
cat > resources/views/booking/index.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<h1 class="text-xl font-bold sm:text-2xl">Jadwal Bunda</h1>
<p class="mb-4 text-xs text-neutral-500">Semua jadwal kunjungan Bunda di satu tempat.</p>
<h2 class="mb-2 text-sm font-bold">Akan datang</h2>
<div class="grid gap-2 md:grid-cols-2 lg:grid-cols-3">
@forelse($upcoming as $b) @include('booking._row', ['b' => $b])
@empty <p class="rounded-lg bg-white p-4 text-xs text-neutral-500 md:col-span-full">Belum ada jadwal. <a href="{{ route('booking.services') }}" class="font-semibold text-brand">Buat booking pertama</a></p>
@endforelse
</div>
@if($history->count())
<h2 class="mb-2 mt-6 text-sm font-bold">Riwayat terakhir</h2>
<div class="grid gap-2 md:grid-cols-2 lg:grid-cols-3">@foreach($history as $b) @include('booking._row', ['b' => $b]) @endforeach</div>
@endif
@endsection
EOF
sed -i 's/card mb-2 flex/card flex/' resources/views/booking/_row.blade.php

# ---------- Layanan & slot: kolom bertambah mengikuti lebar layar ----------
sed -i 's/<div class="grid gap-3 md:grid-cols-3">/<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">/' resources/views/booking/services.blade.php
sed -i 's/grid grid-cols-4 gap-2 md:grid-cols-8/grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8/' resources/views/booking/slots.blade.php
sed -i 's/<div class="mb-4 flex gap-2 overflow-x-auto">/<div class="mb-4 flex gap-2 overflow-x-auto md:flex-wrap md:overflow-visible">/' resources/views/booking/slots.blade.php
sed -i 's#<button class="btn mt-6">Lanjut</button>#<div class="mt-6 sm:max-w-xs"><button class="btn">Lanjut</button></div>#' resources/views/booking/slots.blade.php

echo "Selesai. Refresh browser (Ctrl+Shift+R)."
