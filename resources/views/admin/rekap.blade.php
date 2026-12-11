@extends('layouts.app')
@section('width', 'max-w-4xl')
@section('title', 'Rekap Pelayanan — ' . config('clinic.brand'))
@section('content')
@php
  $n = fn ($v) => number_format($v, 0, ',', '.');
  $presets = [
    'Bulan ini'  => [now()->startOfMonth(), now()->endOfMonth()],
    'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
  ];
@endphp

<style>
  .rekap table { width: 100%; border-collapse: collapse; font-size: 12px; }
  .rekap th, .rekap td { border: 1px solid #d4d4d8; padding: 5px 8px; }
  .rekap th { background: #fde6ec; text-align: left; font-weight: 700; }
  .rekap td.num, .rekap th.num { text-align: right; white-space: nowrap; }
  .rekap tfoot td { font-weight: 800; background: #fafafa; }
  .rekap h2 { margin: 18px 0 6px; font-size: 13px; font-weight: 800; }
  @page { size: A4; margin: 14mm; }
  @media print {
    body { background: #fff !important; }
    main { max-width: none !important; padding: 0 !important; }
    .rekap-sheet { box-shadow: none !important; border: 0 !important; padding: 0 !important; }
    .rekap tr { break-inside: avoid; }
  }
</style>

{{-- Kontrol (tidak ikut tercetak) --}}
<div class="mb-4 print:hidden">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <a href="{{ route('admin.reports', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="text-xs text-brand">‹ Laporan dan grafik</a>
      <h1 class="mt-1 text-xl font-bold">Rekap Pelayanan</h1>
    </div>
    <button type="button" onclick="window.print()" class="rounded-lg bg-brand px-5 py-2.5 text-xs font-semibold text-white">🖨️ Cetak / Simpan PDF</button>
  </div>

  <form method="GET" class="mt-3 flex flex-wrap items-end gap-2 text-xs">
    <div><label class="mb-1 block">Dari</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"></div>
    <div><label class="mb-1 block">Sampai</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto"></div>
    <div>
      <label class="mb-1 block">Yang dihitung</label>
      <select name="status" class="input w-auto">
        <option value="done" @selected($scope === 'done')>Hanya yang selesai</option>
        <option value="all" @selected($scope === 'all')>Selesai + sudah dikonfirmasi (estimasi)</option>
      </select>
    </div>
    <button class="rounded-lg border bg-white px-4 py-2 font-semibold">Tampilkan</button>
    @foreach($presets as $label => [$pf, $pt])
    <a href="{{ route('admin.reports.rekap', ['from' => $pf->toDateString(), 'to' => $pt->toDateString(), 'status' => $scope]) }}" class="px-2 py-2 text-brand">{{ $label }}</a>
    @endforeach
  </form>
  <p class="mt-2 text-[11px] text-neutral-500">Di jendela cetak, pilih tujuan <b>Simpan sebagai PDF</b> dan matikan "Header dan footer" supaya hasilnya bersih.</p>
</div>

{{-- Lembar rekap (format laporan klinik) --}}
<article class="rekap rekap-sheet rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
  <header class="flex items-start justify-between gap-4 border-b-2 border-brand pb-3">
    <div>
      <h1 class="text-base font-extrabold uppercase tracking-wide sm:text-lg">Rekap Pelayanan {{ config('clinic.name') }}</h1>
      <p class="mt-1 text-xs text-neutral-600">Periode: {{ $from->translatedFormat('d F Y') }} – {{ $to->translatedFormat('d F Y') }}</p>
      <p class="text-xs text-neutral-600">Alamat: {{ config('clinic.address') ?: '........................................................' }}</p>
      <p class="mt-1 text-xs text-neutral-700"><b>Pemilik / Bidan</b> : {{ $ownerName }}</p>
      <p class="text-xs text-neutral-700"><b>Dicetak oleh</b> : {{ $printedBy->name }} ({{ $printedBy->role_label }}) · {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
      @if($scope === 'all')<p class="mt-1 text-[11px] font-semibold text-amber-700">Termasuk booking yang sudah dikonfirmasi tetapi belum ditandai selesai (estimasi).</p>@endif
    </div>
    <img src="{{ asset('images/temubunda-logo.png') }}" alt="" class="h-12 w-12 shrink-0 object-contain">
  </header>

  <h2>A. Ringkasan</h2>
  <table>
    <thead><tr><th>Keterangan</th><th class="num">Jumlah</th></tr></thead>
    <tbody>
      <tr><td>Jumlah pasien (orang)</td><td class="num">{{ $patients }}</td></tr>
      <tr><td>Jumlah pelayanan / kunjungan</td><td class="num">{{ $rows->count() }}</td></tr>
      <tr><td>Pasien dilayani (selesai)</td><td class="num">{{ $served }}</td></tr>
      <tr><td>Pasien tidak datang</td><td class="num">{{ $noShow }}</td></tr>
      <tr><td>Total pendapatan</td><td class="num"><b>Rp {{ $n($income) }}</b></td></tr>
    </tbody>
  </table>

  <h2>B. Rekap per Jenis Pelayanan</h2>
  <table>
    <thead><tr><th style="width:40px">No</th><th>Jenis Pelayanan</th><th class="num">Jumlah</th><th class="num">Pendapatan (Rp)</th></tr></thead>
    <tbody>
      @forelse($perService as $i => $r)
      <tr><td>{{ $i + 1 }}</td><td>{{ $r['name'] }}</td><td class="num">{{ $r['count'] }}</td><td class="num">{{ $n($r['sum']) }}</td></tr>
      @empty
      <tr><td colspan="4" class="text-neutral-500">Belum ada pelayanan pada periode ini.</td></tr>
      @endforelse
    </tbody>
    <tfoot><tr><td colspan="2">TOTAL</td><td class="num">{{ $rows->count() }}</td><td class="num">{{ $n($income) }}</td></tr></tfoot>
  </table>

  <h2>C. Rekap per Bidan</h2>
  <table>
    <thead><tr><th style="width:40px">No</th><th>Nama Bidan</th><th class="num">Jumlah Pelayanan</th><th class="num">Pendapatan (Rp)</th></tr></thead>
    <tbody>
      @forelse($perBidan as $i => $r)
      <tr><td>{{ $i + 1 }}</td><td>{{ $r['name'] }}</td><td class="num">{{ $r['count'] }}</td><td class="num">{{ $n($r['sum']) }}</td></tr>
      @empty
      <tr><td colspan="4" class="text-neutral-500">Belum ada pelayanan pada periode ini.</td></tr>
      @endforelse
    </tbody>
    <tfoot><tr><td colspan="2">TOTAL</td><td class="num">{{ $rows->count() }}</td><td class="num">{{ $n($income) }}</td></tr></tfoot>
  </table>

  <h2>D. Rincian Pelayanan</h2>
  <div class="overflow-x-auto">
    <table>
      <thead>
        <tr><th style="width:36px">No</th><th>Tanggal</th><th>Kode Booking</th><th>Nama Pasien</th><th>Jenis Pelayanan</th><th>Bidan</th><th class="num">Harga (Rp)</th></tr>
      </thead>
      <tbody>
        @forelse($rows as $i => $b)
        <tr>
          <td>{{ $i + 1 }}</td>
          <td style="white-space:nowrap">{{ $b->booking_date->format('d/m/Y') }}</td>
          <td style="white-space:nowrap">{{ $b->code }}</td>
          <td>{{ $b->user->name ?? '-' }}</td>
          <td>{{ $b->service->name ?? '-' }}</td>
          <td style="white-space:nowrap">{{ $b->practitioner->full_name ?? '-' }}</td>
          <td class="num">{{ $n($b->price) }}</td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-neutral-500">Belum ada pelayanan pada periode ini. Tandai booking "Selesai" di halaman Booking supaya masuk rekap.</td></tr>
        @endforelse
      </tbody>
      <tfoot><tr><td colspan="6">TOTAL</td><td class="num">{{ $n($income) }}</td></tr></tfoot>
    </table>
  </div>

  <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs" style="break-inside: avoid">
    <div>
      <p>Mengetahui,</p>
      <p class="font-semibold">Pimpinan Klinik</p>
      <p class="mt-14">( {{ $ownerName !== '-' ? $ownerName : '..............................' }} )</p>
    </div>
    <div>
      <p>Dibuat oleh,</p>
      <p class="font-semibold">{{ $printedBy->role_label }}</p>
      <p class="mt-14">( {{ $printedBy->name }} )</p>
    </div>
  </div>
</article>
@endsection
