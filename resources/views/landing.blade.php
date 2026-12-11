<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $clinic->name }} · {{ config('clinic.brand') }} — {{ config('clinic.tagline') }}</title>
  <meta name="description" content="{{ $clinic->name }}: booking pemeriksaan dari rumah. Jadwal bidan jelas, konfirmasi dan pengingat lewat WhatsApp.">
  <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-neutral-800 antialiased">
  @php $location = collect([$clinic->address, $clinic->city])->filter()->implode(', '); @endphp
  {{-- Bar atas --}}
  <header class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
    <a href="{{ route('home') }}" class="flex items-center gap-2.5">
      <img src="{{ asset('images/temubunda-logo.png') }}" alt="" class="h-11 w-11 object-contain">
      <span class="leading-tight">
        <span class="block text-xl font-extrabold"><span class="text-brand">Temu</span><span class="text-leaf">Bunda</span></span>
        <span class="hidden text-[11px] text-neutral-500 sm:block">{{ config('clinic.tagline') }}</span>
      </span>
    </a>
    <nav class="flex items-center gap-2 text-sm">
      <a href="{{ route('login') }}" class="rounded-full px-4 py-2 font-semibold text-neutral-700 transition hover:bg-soft hover:text-brand">Masuk</a>
      <a href="{{ route('register') }}" class="rounded-full bg-brand px-5 py-2 font-semibold text-white shadow-sm shadow-brand/30 transition hover:bg-brand-dark">Daftar</a>
    </nav>
  </header>

  <main>
    {{-- Hero: poster fitur adalah elemen utama --}}
    <section class="mx-auto grid max-w-6xl items-center gap-8 px-4 pb-12 pt-4 sm:px-6 lg:grid-cols-[1.05fr_.95fr] lg:gap-12 lg:px-8 lg:pb-20 lg:pt-10">
      <div>
        <p class="mb-3 text-[11px] font-extrabold uppercase tracking-widest text-plum">Selamat datang di</p>
        <p class="mb-4 text-2xl font-extrabold text-neutral-900">{{ $clinic->name }}@if($clinic->city)<span class="text-base font-semibold text-neutral-500"> · {{ $clinic->city }}</span>@endif</p>
        <div class="mb-5 inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-1.5 text-xs shadow-sm ring-1 ring-black/5">
          @if($open)<span class="live-dot"></span>@else<span class="h-2 w-2 rounded-full bg-neutral-300"></span>@endif
          Klinik {{ $open ? 'buka' : 'tutup' }} · {{ $hours }}
        </div>
        <h1 class="text-4xl font-extrabold leading-[1.1] tracking-tight text-neutral-900 sm:text-5xl">
          Jadwal ke bidan <span class="text-brand">teratur</span>, tanpa antre panjang.
        </h1>
        <p class="mt-5 max-w-lg text-base text-neutral-600">
          Pilih layanan dan jam sesuai jadwal bidan. Setelah bidan menyetujui, jadwal final dikirim ke WhatsApp Bunda, dan pengingat datang sehari sebelumnya.
        </p>
        <div class="mt-7 flex flex-wrap gap-3">
          <a href="{{ route('register') }}" class="rounded-full bg-brand px-7 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand/30 transition hover:bg-brand-dark">Daftar dan booking</a>
          <a href="{{ route('login') }}" class="rounded-full border border-neutral-300 bg-white px-7 py-3.5 text-sm font-bold text-neutral-700 transition hover:border-brand hover:text-brand">Sudah punya akun</a>
        </div>
        <ul class="mt-8 grid max-w-lg gap-3 text-sm text-neutral-700">
          <li class="flex items-start gap-3"><span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-leaf-soft text-xs text-leaf">✓</span> Pasien bisa daftar layanan dan memilih jadwal sendiri</li>
          <li class="flex items-start gap-3"><span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-leaf-soft text-xs text-leaf">✓</span> Pengingat jadwal otomatis lewat WhatsApp, bidan tidak perlu mengingatkan satu per satu</li>
          <li class="flex items-start gap-3"><span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-leaf-soft text-xs text-leaf">✓</span> Daftar pasien hari ini terlihat jelas oleh bidan dan petugas</li>
        </ul>
      </div>
      <div class="relative mx-auto w-full max-w-md lg:max-w-none">
        <div class="absolute -inset-3 -z-10 rounded-[2rem] bg-gradient-to-br from-soft via-white to-leaf-soft"></div>
        <img src="{{ asset('images/poster-fitur.jpg') }}" alt="Pendaftaran dan penjadwalan klinik bidan dengan TemuBunda: daftar pasien, pengingat WhatsApp, jadwal rapi"
          width="1080" height="1080" class="w-full rounded-3xl shadow-2xl shadow-brand/20 ring-1 ring-black/5">
      </div>
    </section>

    @if($announcement)
    <section class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
      <div class="flex flex-wrap items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm">
        <span class="text-xl">📢</span>
        <div class="min-w-0 flex-1">
          <p class="font-bold text-amber-900">{{ $announcement->title }}</p>
          <p class="mt-0.5 text-amber-900/90">{{ $announcement->body }}</p>
        </div>
      </div>
    </section>
    @endif

    {{-- Perkenalan klinik: tentang, kontak, bidan (khusus klinik ini) --}}
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
      <h2 class="max-w-xl text-2xl font-extrabold sm:text-3xl">Tentang {{ $clinic->name }}</h2>
      <p class="mt-3 max-w-xl text-neutral-600">
        @if(filled($clinic->about)){!! nl2br(e($clinic->about)) !!}@else{{ $clinic->name }} memakai TemuBunda untuk pendaftaran pasien, jadwal bidan, dan pengingat kunjungan lewat WhatsApp.@endif
      </p>
      <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
        @if($location)<div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5"><dt class="text-xs font-bold uppercase tracking-widest text-plum">Alamat</dt><dd class="mt-1 font-semibold">{{ $location }}</dd></div>@endif
        @if(filled($clinic->phone))<div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5"><dt class="text-xs font-bold uppercase tracking-widest text-plum">Telepon</dt><dd class="mt-1 font-semibold">{{ $clinic->phone }}</dd></div>@endif
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5"><dt class="text-xs font-bold uppercase tracking-widest text-plum">Jam kerja</dt><dd class="mt-1 font-semibold">{{ $hoursLabel }}</dd></div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5"><dt class="text-xs font-bold uppercase tracking-widest text-plum">Libur mingguan</dt><dd class="mt-1 font-semibold">{{ $closedLabel ?: 'Buka setiap hari' }}</dd></div>
      </dl>

      @if($practitioners->isNotEmpty())
        <h3 class="mt-10 text-xl font-extrabold">Bidan kami</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          @foreach($practitioners as $p)
            <div class="flex gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
              <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-soft text-lg font-extrabold text-brand">{{ $p['initial'] }}</span>
              <div class="min-w-0">
                <p class="font-extrabold">{{ $p['name'] }}</p>
                @forelse($p['schedule'] as $line)
                  <p class="text-sm text-neutral-600">{{ $line }}</p>
                @empty
                  <p class="text-sm text-neutral-600">Jadwal praktik belum diatur.</p>
                @endforelse
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    {{-- Cara kerja: urutan nyata, jadi bernomor --}}
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
      <h2 class="max-w-xl text-2xl font-extrabold sm:text-3xl">Tiga langkah dari booking sampai kunjungan</h2>
      <ol class="mt-8 grid gap-4 md:grid-cols-3">
        <li class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-black/5">
          <span class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-bold text-white">1</span>
          <h3 class="mt-4 text-lg font-bold">Pilih layanan dan jam</h3>
          <p class="mt-1.5 text-sm text-neutral-600">Lihat slot yang masih kosong, lalu booking. Pesan "booking diterima" langsung masuk ke WhatsApp.</p>
        </li>
        <li class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-black/5">
          <span class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-bold text-white">2</span>
          <h3 class="mt-4 text-lg font-bold">Bidan menyetujui</h3>
          <p class="mt-1.5 text-sm text-neutral-600">Setelah bidan mengonfirmasi, jadwal final dikirim lewat WhatsApp. Jangan datang sebelum ada konfirmasi.</p>
        </li>
        <li class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-black/5">
          <span class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-bold text-white">3</span>
          <h3 class="mt-4 text-lg font-bold">Datang sesuai jadwal</h3>
          <p class="mt-1.5 text-sm text-neutral-600">Pengingat H-1 dikirim otomatis. Tunjukkan kode booking saat check-in.</p>
        </li>
      </ol>
    </section>

    {{-- Layanan & harga --}}
    @if($services->isNotEmpty())
    <section class="bg-white/70 py-14 lg:py-20">
      <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-extrabold sm:text-3xl">Layanan klinik</h2>
        <div class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          @foreach($services as $s)
          <div class="flex items-center justify-between gap-4 rounded-2xl border border-neutral-100 bg-white p-5">
            <div class="min-w-0">
              <p class="font-bold">{{ $s->name }}</p>
              <p class="mt-0.5 truncate text-xs text-neutral-500">{{ $s->description ?: 'Sekitar ' . $s->duration_minutes . ' menit' }}</p>
            </div>
            <p class="shrink-0 font-extrabold text-brand">Rp{{ number_format($s->price, 0, ',', '.') }}</p>
          </div>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    {{-- Untuk bidan --}}
    <section class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:gap-14 lg:px-8 lg:py-20">
      <img src="{{ asset('images/poster-bu-bidan.jpg') }}" alt="Bu Bidan, masih catat pasien di buku register? Beralih ke TemuBunda"
        width="1080" height="1080" loading="lazy" class="mx-auto w-full max-w-md rounded-3xl shadow-xl shadow-leaf/20 ring-1 ring-black/5 lg:order-first">
      <div>
        <h2 class="text-2xl font-extrabold sm:text-3xl">Bu Bidan, masih catat pasien di buku register?</h2>
        <p class="mt-4 max-w-lg text-neutral-600">
          Pendaftaran, penjadwalan, dan pengingat pasien berjalan di satu tempat. Bidan menyetujui booking dari dashboard, melihat pasien hari ini, dan rekap pelayanan bulanan siap dicetak.
        </p>
        <ul class="mt-6 space-y-2.5 text-sm text-neutral-700">
          <li class="flex gap-3"><span class="text-leaf">●</span> Dashboard bidan: booking menunggu persetujuan dan jadwal hari ini</li>
          <li class="flex gap-3"><span class="text-leaf">●</span> Atur jam praktik, libur klinik, dan pengumuman sendiri</li>
          <li class="flex gap-3"><span class="text-leaf">●</span> Rekap pelayanan dan pendapatan per bulan, per layanan, per bidan</li>
        </ul>
        <p class="mt-6 text-sm text-neutral-500">Akun bidan, petugas, dan owner dibuat oleh owner klinik.</p>
      </div>
    </section>
  </main>

  <footer class="border-t border-neutral-200/70 bg-white/60 py-8 text-center text-xs text-neutral-500">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-2 px-4">
      <img src="{{ asset('images/temubunda-logo.png') }}" alt="" class="h-8 w-8 object-contain">
      <p><b class="text-neutral-700">{{ config('clinic.brand') }}</b> · {{ config('clinic.tagline') }}</p>
      @if(config('clinic.name'))<p>{{ config('clinic.name') }}@if(config('clinic.address')) · {{ config('clinic.address') }}@endif</p>@endif
      @if(filled($clinic->phone))<p>Telepon {{ $clinic->phone }}</p>@endif
    </div>
  </footer>
</body>

</html>
