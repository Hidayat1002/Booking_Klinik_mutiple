@extends('platform.layout')
@section('title', 'Klinik pelanggan')
@section('heading', 'Klinik pelanggan')
@section('subheading', 'Pantau langganan semua klinik. Klik “Buka klinik” untuk masuk ke menu klinik, lalu pilih masuk sebagai Admin, Petugas, atau Pasien.')
@section('content')
@php
  $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.');
  $max = max(1, $revenue->max('value'));
  $colors = ['active' => '#b72b68', 'trial' => '#e8a7c3', 'expired' => '#f5b731', 'suspended' => '#c9bfc4'];
  $labels = ['active' => 'Aktif', 'trial' => 'Uji coba', 'expired' => 'Menunggu bayar', 'suspended' => 'Ditangguhkan'];
  $total = max(1, $totalClinics);
  $acc = 0; $stops = [];
  foreach ($colors as $k => $c) {
    $n = (int) ($byStatus[$k] ?? 0);
    if (! $n) continue;
    $from = $acc / $total * 100; $acc += $n; $to = $acc / $total * 100;
    $stops[] = "$c {$from}% {$to}%";
  }
  $gradient = $stops ? implode(',', $stops) : '#e9e2e6 0 100%';
  $attention = $expiredClinics->count() + $endingSoon->count();
@endphp

<section class="grid4" aria-label="Ringkasan">
  <div class="card kpi"><small>Klinik aktif</small><div class="v">{{ (int) ($byStatus['active'] ?? 0) }}</div><div class="n">dari {{ $totalClinics }} klinik terdaftar</div></div>
  <div class="card kpi"><small>Sedang uji coba</small><div class="v">{{ $trialClinics }}</div><div class="n">belum memilih paket</div></div>
  <div class="card kpi"><small>Jatuh tempo 7 hari</small><div class="v">{{ $endingSoon->count() }}</div><div class="n">perlu diingatkan</div></div>
  <div class="card kpi"><small>Pendapatan bulanan</small><div class="v">{{ $rp($mrr) }}</div><div class="n">dari paket berbayar · {{ number_format($totalPatients, 0, ',', '.') }} pasien</div></div>
</section>

@if($attention > 0)
<section class="alert" aria-labelledby="perhatian" style="display:flex;flex-direction:column;gap:12px">
  <h2 id="perhatian" style="color:#4a2f00">Perlu ditindaklanjuti</h2>
  @foreach($expiredClinics as $c)
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid #f3e4b8">
      <div style="flex:1 1 220px;min-width:0"><b>{{ $c->name }}</b><div style="color:#5c4a1f;font-size:14px">Masa aktif sudah berakhir. Halaman klinik ditutup sampai pembayaran dikonfirmasi.</div></div>
      <a class="btn sm" href="{{ route('platform.payments') }}">Konfirmasi pembayaran</a>
    </div>
  @endforeach
  @foreach($endingSoon as $c)
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid #f3e4b8">
      <div style="flex:1 1 220px;min-width:0"><b>{{ $c->name }}</b><div style="color:#5c4a1f;font-size:14px">{{ $c->effective_status === 'trial' ? 'Uji coba' : 'Langganan' }} berakhir dalam {{ $c->days_left }} hari.</div></div>
      <a class="btn sm" href="{{ route('platform.payments') }}">Catat pembayaran</a>
    </div>
  @endforeach
</section>
@endif

<section class="card" aria-labelledby="semua" style="padding:22px 24px">
  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px">
    <h2 id="semua" style="margin:0">Semua klinik</h2>
    <div class="tools">
      <input id="cari" type="search" placeholder="Cari nama klinik" style="width:240px" aria-label="Cari nama klinik">
      <a href="{{ route('platform.clinics.create') }}" class="btn dark">+ Tambah klinik</a>
    </div>
  </div>
  <div id="daftar">
  @forelse($allClinics as $c)
    <div class="klinik" data-nama="{{ strtolower($c->name . ' ' . $c->slug . ' ' . $c->city) }}" style="display:flex;flex-wrap:wrap;align-items:center;gap:12px 24px;padding:16px 0;border-top:1px solid var(--line)">
      <div style="flex:1 1 260px;min-width:0">
        <div style="font-weight:800;font-size:16px">{{ $c->name }}</div>
        <div class="muted" style="font-size:13.5px">Alamat: {{ preg_replace('#^https?://#', '', $c->url) }}{{ $c->city ? ' · ' . $c->city : '' }}</div>
      </div>
      <div style="width:110px"><small class="muted" style="display:block;font-size:12.5px">Paket</small><b>{{ $c->plan?->name ?? '—' }}</b></div>
      <div style="width:130px"><small class="muted" style="display:block;font-size:12.5px">Berlaku sampai</small><b>{{ $c->expires_at ? $c->expires_at->translatedFormat('j M Y') : 'Tanpa batas' }}</b></div>
      <span class="pill p-{{ $c->effective_status }}" style="min-width:104px;text-align:center">{{ $c->status_label }}</span>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn sm" href="{{ route('platform.clinics.open', $c->id) }}">Buka klinik →</a>
        <a class="btn ghost sm" href="{{ route('platform.users.index', $c->id) }}">Kelola akun</a>
        <a class="btn ghost sm" href="{{ route('platform.payments') }}">Perpanjang</a>
        <a class="btn ghost sm" href="{{ route('platform.clinics.edit', $c->id) }}">Edit</a>
      </div>
    </div>
  @empty
    <p class="muted" style="margin:16px 0 0">Belum ada klinik. <a href="{{ route('platform.clinics.create') }}" style="color:var(--pink);font-weight:700">Tambah klinik pertama</a>.</p>
  @endforelse
  </div>
  <p id="kosong" class="muted" style="display:none;margin:16px 0 0">Tidak ada klinik yang cocok.</p>
</section>

<div class="row2">
  <div class="card">
    <h2>Grafik pendapatan</h2><p class="hint">Pembayaran lunas 6 bulan terakhir</p>
    <div class="bars">
      @foreach($revenue as $m)
        <div class="b" title="{{ $rp($m['value']) }}"><i style="height:{{ max(3, $m['value'] / $max * 88) }}%"></i><span>{{ $m['label'] }}</span></div>
      @endforeach
    </div>
    @if($revenue->sum('value') === 0)<p class="hint" style="margin:10px 0 0">Belum ada pembayaran tercatat.</p>@endif
  </div>
  <div class="card">
    <h2>Status langganan</h2><p class="hint">Sebaran status klinik</p>
    <div class="donutwrap">
      <div class="donut" style="background:conic-gradient({{ $gradient }})"><div><span><b>{{ $totalClinics }}</b><small>Klinik</small></span></div></div>
      <div class="legend">
        @foreach($colors as $k => $c)
          <div><i style="background:{{ $c }}"></i>{{ $labels[$k] }} <b>{{ (int) ($byStatus[$k] ?? 0) }}</b></div>
        @endforeach
      </div>
    </div>
  </div>
</div>

<script>
  (function () {
    var box = document.getElementById('cari');
    if (!box) return;
    box.addEventListener('input', function () {
      var q = box.value.trim().toLowerCase(), shown = 0;
      document.querySelectorAll('#daftar .klinik').forEach(function (el) {
        var hit = el.getAttribute('data-nama').indexOf(q) !== -1;
        el.style.display = hit ? 'flex' : 'none';
        if (hit) shown++;
      });
      document.getElementById('kosong').style.display = shown ? 'none' : 'block';
    });
  })();
</script>
@endsection
