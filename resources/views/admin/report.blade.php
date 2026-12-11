@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
@php
$rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
$presets = [
'Bulan ini' => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
'30 hari terakhir' => [now()->subDays(29)->toDateString(), now()->toDateString()],
];
@endphp

@include('admin._print_meta', ['title' => 'Laporan Booking dan Pelayanan', 'from' => $from, 'to' => $to])

<x-page-head title="Laporan dan grafik" :sub="$from->translatedFormat('j M Y') . ' – ' . $to->translatedFormat('j M Y')">
    <a href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="b-plain">Unduh CSV</a>
    <a href="{{ route('admin.reports.rekap', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="b-pri">Rekap Pelayanan (PDF)</a>
</x-page-head>

<form method="GET" class="mt-4 flex flex-wrap items-end gap-2 text-xs print:hidden">
  <div>
    <label class="mb-1 block">Dari</label>
    <input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto">
  </div>
  <div>
    <label class="mb-1 block">Sampai</label>
    <input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto">
  </div>
  <button class="b-pri">Tampilkan</button>
  @foreach($presets as $label => [$pf, $pt])
  <a href="{{ route('admin.reports', ['from' => $pf, 'to' => $pt]) }}" class="chip">{{ $label }}</a>
  @endforeach
</form>

{{-- Ringkasan --}}
<div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
  <div class="card">
    <div class="text-2xl font-bold text-brand">{{ $total }}</div>
    <div class="text-xs text-neutral-500">Total booking</div>
  </div>
  <div class="card">
    <div class="text-2xl font-bold text-brand">{{ $active }}</div>
    <div class="text-xs text-neutral-500">Aktif (tidak batal)</div>
  </div>
  <div class="card">
    <div class="text-2xl font-bold text-leaf">{{ $done }}</div>
    <div class="text-xs text-neutral-500">Dilayani (Selesai)</div>
  </div>
  <div class="card {{ $noShow ? 'border-orange-300 bg-orange-50/60' : '' }}">
    <div class="text-2xl font-bold text-orange-600">{{ $noShow }}</div>
    <div class="text-xs text-neutral-500">Tidak datang</div>
  </div>
  <div class="card">
    <div class="text-2xl font-bold text-brand">{{ $cancelled }}</div>
    <div class="text-xs text-neutral-500">Dibatalkan ({{ $cancelRate }}%)</div>
  </div>
  <div class="card col-span-2 md:col-span-1">
    <div class="text-lg font-bold text-brand">{{ $rp($valueTotal) }}</div>
    <div class="text-xs text-neutral-500">Estimasi nilai layanan</div>
  </div>
</div>
<p class="mt-1 text-[11px] text-neutral-400">Estimasi nilai = harga layanan pada booking berstatus dikonfirmasi, check-in, atau selesai. Bukan catatan pembayaran.</p>

@if($total === 0)
<p class="card mt-4 text-sm text-neutral-500">Belum ada booking pada rentang tanggal ini.</p>
@endif

{{-- Grafik --}}
<div class="card mt-4">
  <h2 class="mb-2 text-sm font-semibold">Booking per hari</h2>
  <div class="relative h-64"><canvas id="chartPerDay"></canvas></div>
</div>

<div class="mt-4 grid gap-4 md:grid-cols-2">
  <div class="card">
    <h2 class="mb-2 text-sm font-semibold">Booking per layanan</h2>
    <div class="relative h-60"><canvas id="chartPerService"></canvas></div>
  </div>
  <div class="card">
    <h2 class="mb-2 text-sm font-semibold">Komposisi status</h2>
    <div class="relative h-60"><canvas id="chartPerStatus"></canvas></div>
  </div>
</div>

<div class="card mt-4">
  <h2 class="mb-2 text-sm font-semibold">Jam tersibuk</h2>
  <div class="relative h-56"><canvas id="chartPerHour"></canvas></div>
</div>

{{-- Tabel rekap --}}
<div class="mt-4 grid gap-4 md:grid-cols-2">
  <div class="card">
    <h2 class="mb-2 text-sm font-semibold">Rekap per layanan</h2>
    <table class="w-full text-sm">
      <thead class="text-left text-xs text-neutral-500">
        <tr>
          <th class="pb-1">Layanan</th>
          <th class="pb-1 text-right">Booking</th>
          <th class="pb-1 text-right">Estimasi nilai</th>
        </tr>
      </thead>
      <tbody class="divide-y">
        @forelse($perService as $row)
        <tr>
          <td class="py-1.5">{{ $row->name }}</td>
          <td class="py-1.5 text-right">{{ $row->total }}</td>
          <td class="py-1.5 text-right">{{ $rp($row->nilai) }}</td>
        </tr>
        @empty
        <tr>
          <td colspan="3" class="py-2 text-neutral-500">Tidak ada data.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card">
    <h2 class="mb-2 text-sm font-semibold">Rekap per bidan</h2>
    <table class="w-full text-sm">
      <thead class="text-left text-xs text-neutral-500">
        <tr>
          <th class="pb-1">Bidan</th>
          <th class="pb-1 text-right">Booking</th>
          <th class="pb-1 text-right">Estimasi nilai</th>
        </tr>
      </thead>
      <tbody class="divide-y">
        @forelse($perPractitioner as $row)
        <tr>
          <td class="py-1.5">{{ $row->name }}</td>
          <td class="py-1.5 text-right">{{ $row->total }}</td>
          <td class="py-1.5 text-right">{{ $rp($row->nilai) }}</td>
        </tr>
        @empty
        <tr>
          <td colspan="3" class="py-2 text-neutral-500">Tidak ada data.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  const D = @json($chart);
  const brand = '#b72b68';
  const palette = ['#b72b68', '#e9a9c3', '#7c3aed', '#10b981', '#f59e0b', '#3b82f6'];
  const base = {
    responsive: true,
    maintainAspectRatio: false
  };
  const yInt = {
    beginAtZero: true,
    ticks: {
      precision: 0
    }
  };
  // Booking per hari: skala 0-30 (kelipatan 5), melebar otomatis kalau ada hari >30
  const yDay = {
    beginAtZero: true,
    suggestedMax: 30,
    ticks: {
      precision: 0,
      stepSize: 5
    }
  };

  new Chart(document.getElementById('chartPerDay'), {
    type: 'line',
    data: {
      labels: D.perDay.labels,
      datasets: [{
        label: 'Booking',
        data: D.perDay.data,
        borderColor: brand,
        backgroundColor: 'rgba(201,76,115,.15)',
        fill: true,
        tension: 0.3,
        pointRadius: 2,
      }]
    },
    options: {
      ...base,
      plugins: {
        legend: {
          display: false
        }
      },
      scales: {
        y: yDay
      }
    },
  });

  new Chart(document.getElementById('chartPerService'), {
    type: 'bar',
    data: {
      labels: D.perService.labels,
      datasets: [{
        label: 'Booking',
        data: D.perService.data,
        backgroundColor: brand,
        borderRadius: 4,
      }]
    },
    options: {
      ...base,
      indexAxis: 'y',
      plugins: {
        legend: {
          display: false
        }
      },
      scales: {
        x: yInt
      }
    },
  });

  new Chart(document.getElementById('chartPerStatus'), {
    type: 'doughnut',
    data: {
      labels: D.perStatus.labels,
      datasets: [{
        data: D.perStatus.data,
        backgroundColor: palette
      }]
    },
    options: {
      ...base,
      plugins: {
        legend: {
          position: 'bottom'
        }
      }
    },
  });

  new Chart(document.getElementById('chartPerHour'), {
    type: 'bar',
    data: {
      labels: D.perHour.labels,
      datasets: [{
        label: 'Booking',
        data: D.perHour.data,
        backgroundColor: '#f2a3b8',
        borderRadius: 4,
      }]
    },
    options: {
      ...base,
      plugins: {
        legend: {
          display: false
        }
      },
      scales: {
        y: yInt
      }
    },
  });
</script>
@endsection