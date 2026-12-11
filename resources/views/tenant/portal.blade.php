<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $clinic->name }} — TemuBunda</title>
  <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
@php
  $doors = [
    ['as' => 'admin', 'title' => 'Admin klinik', 'desc' => 'Pemilik klinik: layanan, petugas dan bidan, laporan, pengingat.', 'icon' => '🛡️'],
    ['as' => 'petugas', 'title' => 'Petugas atau bidan', 'desc' => 'Kelola booking harian, jadwal pasien, dan pelayanan.', 'icon' => '🩺'],
    ['as' => 'pasien', 'title' => 'Pasien', 'desc' => 'Lihat jadwal bidan, booking kunjungan, dan pengingat.', 'icon' => '🤍'],
  ];
@endphp
<main class="mx-auto flex min-h-screen w-full max-w-4xl flex-col justify-center px-5 py-10">
  @if($fromPlatform)
    <a href="{{ url('/platform') }}" class="mb-5 inline-flex w-fit items-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-neutral-700 transition hover:border-brand hover:text-brand">← Kembali ke Admin Platform</a>
  @endif

  <div class="rounded-[20px] border border-line bg-white p-6 sm:p-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="grid h-11 w-11 place-items-center rounded-xl bg-brand text-white">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9z"/></svg>
        </div>
        <span class="text-xl font-extrabold"><span class="text-brand">Temu</span><span class="text-leaf">Bunda</span></span>
      </div>
      <span class="pill {{ $clinic->effective_status === 'active' ? 'bg-leaf-soft text-leaf' : 'bg-amber-100 text-amber-800' }}">{{ $clinic->status_label }}</span>
    </div>

    <div class="mt-7 rounded-2xl border border-line bg-blush px-5 py-4">
      <p class="text-[11px] font-extrabold uppercase tracking-widest text-plum">Klinik</p>
      <h1 class="text-2xl font-extrabold">{{ $clinic->name }}</h1>
      @if($clinic->city || $clinic->address)<p class="text-sm text-mute">{{ $clinic->city ?: $clinic->address }}</p>@endif
    </div>

    <h2 class="mt-8 text-xl font-extrabold">Masuk sebagai siapa?</h2>
    <p class="mt-1 text-sm text-mute">Pilih peran Anda. Setiap peran masuk dengan akunnya sendiri di klinik ini.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-3">
      @foreach($doors as $d)
        <a href="{{ route('login', ['sebagai' => $d['as']]) }}" class="card group flex flex-col gap-2 p-5">
          <span class="grid h-11 w-11 place-items-center rounded-xl bg-soft text-xl">{{ $d['icon'] }}</span>
          <span class="text-base font-extrabold">{{ $d['title'] }}</span>
          <span class="text-sm text-mute">{{ $d['desc'] }}</span>
          <span class="mt-auto pt-2 text-sm font-bold text-brand group-hover:underline">Masuk →</span>
        </a>
      @endforeach
    </div>

    <p class="mt-6 text-center text-sm text-mute">Pasien baru? <a href="{{ route('register') }}" class="font-bold text-brand">Daftar di sini</a></p>
  </div>

  <section class="mt-8">
    <h2 class="text-xl font-extrabold">Tentang {{ $clinic->name }}</h2>
    <p class="mt-2 text-sm text-mute">@if(filled($clinic->about)){!! nl2br(e($clinic->about)) !!}@else{{ $clinic->name }} memakai TemuBunda untuk pendaftaran pasien, jadwal bidan, dan pengingat kunjungan lewat WhatsApp.@endif</p>

    <h3 class="mt-6 text-base font-extrabold">Bidan kami</h3>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
      @forelse($practitioners as $p)
        <div class="rounded-2xl border border-line bg-white p-5">
          <p class="font-extrabold">{{ $p['name'] }}</p>
          @forelse($p['schedule'] as $line)<p class="text-sm text-mute">{{ $line }}</p>@empty<p class="text-sm text-mute">Jadwal praktik belum diatur.</p>@endforelse
        </div>
      @empty
        <p class="text-sm text-mute">Data bidan belum ditambahkan.</p>
      @endforelse
    </div>

    <h3 class="mt-6 text-base font-extrabold">Layanan</h3>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
      @forelse($services as $s)
        <div class="flex items-center justify-between gap-4 rounded-2xl border border-line bg-white p-5">
          <p class="font-bold">{{ $s->name }}</p>
          <p class="shrink-0 font-extrabold text-brand">Rp{{ number_format($s->price, 0, ',', '.') }}</p>
        </div>
      @empty
        <p class="text-sm text-mute">Daftar layanan belum ditambahkan.</p>
      @endforelse
    </div>
  </section>
</main>
</body>
</html>
