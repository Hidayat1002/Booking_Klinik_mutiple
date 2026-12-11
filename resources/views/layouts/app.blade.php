<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title', config('clinic.brand') . ' — ' . config('clinic.tagline'))</title>
  <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-ink antialiased">
  @guest
  <div class="min-h-screen lg:grid lg:grid-cols-2">
    <div class="hero hidden rounded-none p-12 lg:flex lg:flex-col lg:justify-center xl:p-20" style="border-radius:0">
      <div class="relative z-10">
        <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-lg shadow-black/10">
          <img src="{{ asset('images/temubunda-logo.png') }}" alt="" class="h-11 w-11 object-contain">
          <span class="text-2xl font-extrabold leading-none"><span class="text-brand">Temu</span><span class="text-leaf">Bunda</span></span>
        </a>
        <h2 class="text-4xl font-extrabold leading-tight xl:text-5xl">Periksa ke bidan,<br>tanpa antre lama.</h2>
        <p class="mt-4 max-w-md text-base opacity-90">Pilih layanan dan jam yang cocok, lalu tunggu konfirmasi lewat WhatsApp. Sehari sebelumnya kami ingatkan Bunda.</p>
        <ol class="mt-9 space-y-4 text-base font-bold">
          <li class="flex items-center gap-4"><span class="grid h-10 w-10 place-items-center rounded-full bg-white/25">1</span> Pilih layanan dan jam praktik bidan</li>
          <li class="flex items-center gap-4"><span class="grid h-10 w-10 place-items-center rounded-full bg-white/25">2</span> Terima konfirmasi lewat WhatsApp</li>
          <li class="flex items-center gap-4"><span class="grid h-10 w-10 place-items-center rounded-full bg-white/25">3</span> Dapat pengingat sehari sebelum kunjungan</li>
        </ol>
      </div>
    </div>
    <div class="mx-auto w-full max-w-md px-5 py-8 sm:px-6 lg:flex lg:max-w-none lg:items-center lg:justify-center lg:bg-blush lg:p-10">
      <div class="w-full lg:max-w-md">
        <a href="{{ route('home') }}" class="mb-6 flex items-center gap-2 text-xl font-extrabold lg:hidden"><img src="{{ asset('images/temubunda-logo.png') }}" alt="" class="h-10 w-10 object-contain"><span><span class="text-brand">Temu</span><span class="text-leaf">Bunda</span></span></a>
        @if(config('clinic.name'))
        <div class="mb-5 rounded-2xl border border-line bg-white px-5 py-3">
          <p class="text-[11px] font-extrabold uppercase tracking-widest text-plum">Klinik</p>
          <p class="text-base font-extrabold">{{ config('clinic.name') }}</p>
        </div>
        @endif
        <div class="fade-up">@yield('content')</div>
      </div>
    </div>
  </div>
  @endguest
  @auth
  @php
  $me = auth()->user();
  $isPatient = $me->role === 'patient';

  // URL sekarang tanpa awalan /{slug-klinik}, supaya pola menu ('admin', 'jadwal/*', ...) tetap berlaku
  $slug = \App\Support\Tenant::clinic()?->slug;
  $rel = trim(\Illuminate\Support\Str::after('/' . request()->path(), '/' . $slug), '/');
  $navOn = fn($patterns) => collect((array) $patterns)->contains(fn($x) => $x === '/' ? $rel === '' : \Illuminate\Support\Str::is($x, $rel));

  // Menu per peran: r = route, l = label, p = pola URL aktif, s = label pendek, i = ikon mobile, k = ikon sidebar, g = kelompok sidebar
  $nav = match (true) {
  $isPatient => [
  ['r' => 'home', 'l' => 'Beranda', 'p' => '/', 'i' => '🏠', 'k' => 'home'],
  ['r' => 'schedule.practitioners', 'l' => 'Jadwal Bidan', 'p' => 'jadwal-bidan*', 's' => 'Bidan', 'i' => '🩺', 'k' => 'heart'],
  ['r' => 'booking.index', 'l' => 'Jadwal Bunda', 'p' => ['jadwal', 'jadwal/*'], 's' => 'Jadwal', 'i' => '📅', 'k' => 'calendar'],
  ],
  $me->isMidwife() => [
  ['r' => 'bidan.dashboard', 'l' => 'Dashboard Bidan', 's' => 'Dashboard', 'p' => 'bidan*', 'i' => '📊', 'k' => 'home'],
  ['r' => 'admin.bookings', 'l' => 'Booking', 'p' => 'admin/booking*', 'i' => '📝', 'k' => 'calendar'],
  ['r' => 'schedule.practitioners', 'l' => 'Jadwal Bidan', 'p' => 'jadwal-bidan*', 's' => 'Bidan', 'i' => '🩺', 'k' => 'heart'],
  ],
  default => array_values(array_filter([
  ['r' => 'admin.dashboard', 'l' => 'Dashboard', 'p' => 'admin', 'i' => '📊', 'k' => 'home', 'g' => 'Harian'],
  ['r' => 'admin.bookings', 'l' => 'Booking', 'p' => 'admin/booking*', 'i' => '📝', 'k' => 'calendar', 'g' => 'Harian'],
  ['r' => 'admin.patients.index', 'l' => 'Pasien', 'p' => 'admin/pasien*', 'i' => '👥', 'k' => 'user', 'g' => 'Harian'],
  ['r' => 'schedule.practitioners', 'l' => 'Jadwal Bidan', 'p' => 'jadwal-bidan*', 's' => 'Bidan', 'i' => '🩺', 'k' => 'heart', 'g' => 'Harian'],
  ['r' => 'admin.clinic.index', 'l' => 'Jadwal Pelayanan', 'p' => 'admin/jadwal-pelayanan*', 's' => 'Atur Jadwal', 'i' => '🗓️', 'k' => 'clock', 'g' => 'Harian'],
  ['r' => 'admin.services.index', 'l' => 'Layanan', 'p' => 'admin/layanan*', 'i' => '🛎️', 'k' => 'tag', 'g' => 'Pengaturan'],
  ['r' => 'admin.reminders.index', 'l' => 'Pengingat', 'p' => 'admin/pengingat*', 'i' => '⏰', 'k' => 'bell', 'g' => 'Pengaturan'],
  ['r' => 'admin.reports', 'l' => 'Laporan', 'p' => 'admin/laporan*', 'i' => '📈', 'k' => 'chart', 'g' => 'Pengaturan'],
  $me->isOwner() ? ['r' => 'admin.users.index', 'l' => 'Petugas', 'p' => 'admin/petugas*', 'i' => '🔑', 'k' => 'users', 'g' => 'Pengaturan'] : null,
  ])),
  };

  // Ikon garis (24x24) untuk sidebar
  $icons = [
  'home' => 'M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z',
  'calendar' => 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM9 16l2 2 4-4',
  'user' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
  'clock' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 6v6l4 2',
  'heart' => 'M12 21s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9z',
  'tag' => 'M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8zM7.5 7.5h.01',
  'bell' => 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0',
  'chart' => 'M12 20V10M18 20V4M6 20v-4',
  'users' => 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
  'out' => 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9',
  ];
  $svg = fn($k) => '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . ($icons[$k] ?? $icons['heart']) . '"/></svg>';
  @endphp

  <div class="lg:flex">
    {{-- Sidebar (desktop) --}}
    <aside class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col overflow-y-auto border-r border-line bg-white px-4 py-5 lg:flex print:hidden">
      <a href="{{ route('home') }}" class="flex items-center gap-2.5 px-1">
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white">{!! $svg('heart') !!}</span>
        <span class="text-xl font-extrabold"><span class="text-brand">Temu</span><span class="text-leaf">Bunda</span></span>
      </a>
      @if(config('clinic.name'))<div class="mt-4 rounded-xl bg-soft px-3 py-2 text-xs font-bold text-plum">{{ config('clinic.name') }}</div>@endif

      <nav class="mt-2 flex-1">
        @php $lastGroup = null; @endphp
        @foreach($nav as $n)
          @if(! empty($n['g']) && $n['g'] !== $lastGroup)
            <p class="side-grp">{{ $n['g'] }}</p>
            @php $lastGroup = $n['g']; @endphp
          @endif
          <a href="{{ route($n['r']) }}" class="side-link mb-1" @if($navOn($n['p'])) data-on @endif>{!! $svg($n['k'] ?? 'heart') !!}<span>{{ $n['l'] }}</span></a>
        @endforeach
      </nav>

      <div class="mt-4 border-t border-line pt-4">
        <div class="mb-3 flex items-center gap-3 px-1">
          <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-soft text-sm font-extrabold text-brand">{{ strtoupper(substr($me->name, 0, 1)) }}</span>
          <span class="min-w-0"><span class="block truncate text-sm font-bold">{{ $me->name }}</span><span class="block text-[11px] font-semibold text-mute">{{ $me->role_label }}</span></span>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="side-link w-full text-brand">{!! $svg('out') !!}<span>Keluar</span></button></form>
      </div>
    </aside>

    <div class="min-w-0 flex-1">
      @if(\App\Support\Impersonation::active())
      <div class="print:hidden" role="status" style="position:sticky;top:0;z-index:40;background:#2a1a22;color:#fff;padding:10px 16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;font-size:14px">
        <span>Super Admin sedang masuk sebagai <b>{{ $me->name }}</b> ({{ $me->role_label }}) di {{ config('clinic.name') }}. Perubahan tersimpan sungguhan.</span>
        <form method="POST" action="{{ route('platform.impersonate.stop') }}" style="margin:0">@csrf<button style="background:#fff;color:#2a1a22;border:0;border-radius:10px;padding:8px 14px;font-weight:800;cursor:pointer">Kembali ke Super Admin</button></form>
      </div>
      @endif
      <main class="mx-auto w-full @yield('width', 'max-w-6xl') px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-10 lg:pt-8">
        @if(($notifFailCount ?? 0) > 0)
        <a href="{{ route('admin.reminders.index') }}#gagal" class="fade-up mb-4 flex items-center justify-between gap-3 rounded-xl border border-red-300 bg-red-50 p-3 text-xs font-semibold text-red-800 transition hover:bg-red-100 print:hidden">
          <span>🚨 {{ $notifFailCount }} notifikasi WhatsApp gagal terkirim ke pasien. Segera cek dan kirim ulang.</span>
          <span class="shrink-0 underline">Lihat ›</span>
        </a>
        @endif
        @if(session('ok'))<div class="fade-up mb-4 rounded-xl border border-green-200 bg-green-50 p-3 text-xs text-green-800">✅ {{ session('ok') }}</div>@endif
        @if(session('error'))<div class="fade-up mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">⚠️ {{ session('error') }}</div>@endif
        @yield('content')
      </main>
    </div>
  </div>

  {{-- Menu bawah (mobile) --}}
  <nav class="no-scrollbar fixed inset-x-3 bottom-3 z-30 mx-auto flex max-w-3xl overflow-x-auto rounded-2xl border border-line bg-white/95 py-1 text-[9px] shadow-xl shadow-neutral-300/50 backdrop-blur-md lg:hidden print:hidden">
    @foreach($nav as $n)
    @php $on = $navOn($n['p']); @endphp
    <a href="{{ route($n['r']) }}" @if($on) data-active @endif class="flex min-w-[3.8rem] flex-1 flex-col items-center rounded-xl px-1 py-1 {{ $on ? 'bg-soft font-bold text-brand' : 'text-neutral-500' }}">
      <span class="text-base leading-none">{{ $n['i'] }}</span>{{ $n['s'] ?? $n['l'] }}
    </a>
    @endforeach
    <form method="POST" action="{{ route('logout') }}" class="flex min-w-[3.8rem] flex-1">@csrf<button class="flex w-full flex-col items-center rounded-xl px-1 py-1 text-neutral-500"><span class="text-base leading-none">🚪</span>Keluar</button></form>
  </nav>
  @endauth
  <script>document.querySelector('nav [data-active]')?.scrollIntoView({inline: 'center', block: 'nearest'});</script>
  @stack('scripts')
</body>

</html>
