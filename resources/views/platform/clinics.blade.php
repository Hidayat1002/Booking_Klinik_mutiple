@extends('platform.layout')
@section('title', 'Manajemen Klinik')
@section('heading', 'Manajemen Klinik')
@section('subheading', 'Tambah klinik, atur paket & masa aktif, atau tangguhkan akses.')
@section('content')
<form method="GET" class="tools">
  <input name="q" value="{{ $q }}" placeholder="Cari nama / slug / kota" style="max-width:260px">
  <select name="status" style="max-width:180px" onchange="this.form.submit()">
    <option value="">Semua status</option>
    @foreach(\App\Models\Clinic::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach
  </select>
  <button class="btn ghost">Cari</button>
  <a href="{{ route('platform.clinics.create') }}" class="btn" style="margin-left:auto">+ Tambah klinik</a>
</form>
<div class="card" style="padding:0"><div class="tw"><table>
  <tr><th>Klinik</th><th>Alamat web</th><th>Paket</th><th>Status</th><th>Masa aktif</th><th class="right">Aksi</th></tr>
  @forelse($clinics as $c)
    <tr>
      <td><b>{{ $c->name }}</b><small>{{ $c->city }}{{ $c->city ? ' · ' : '' }}{{ $c->open_time }}–{{ $c->close_time }}{{ $c->closed_days_list ? ' · libur ' . implode(', ', array_map(fn($d) => \App\Support\ClinicHours::DAY_NAMES[$d], $c->closed_days_list)) : ' · buka tiap hari' }}</small></td>
      <td><a href="{{ $c->url }}" target="_blank" style="color:var(--pink)"><code>/{{ $c->slug }}</code></a></td>
      <td>{{ $c->plan?->name ?? '—' }}</td>
      <td><span class="pill p-{{ $c->effective_status }}">{{ $c->status_label }}</span></td>
      <td>{{ $c->expires_at ? $c->expires_at->format('Y-m-d') : 'Tanpa batas' }}@if($c->days_left !== null && $c->days_left >= 0 && $c->days_left <= 7)<small style="color:var(--amber)">{{ $c->days_left }} hari lagi</small>@endif</td>
      <td class="right" style="white-space:nowrap">
        <a class="btn sm" href="{{ route('platform.clinics.open', $c->id) }}">Buka klinik →</a>
        <a class="btn ghost sm" href="{{ route('platform.users.index', $c->id) }}">Kelola akun</a>
        <a class="btn ghost sm" href="{{ route('platform.clinics.edit', $c->id) }}">Edit</a>
        <form method="POST" action="{{ route('platform.clinics.toggle', $c->id) }}" style="display:inline" onsubmit="return confirm('{{ $c->status === 'suspended' ? 'Aktifkan' : 'Tangguhkan' }} {{ $c->name }}?')">@csrf
          <button class="btn sm {{ $c->status === 'suspended' ? 'ghost' : 'danger' }}">{{ $c->status === 'suspended' ? 'Aktifkan' : 'Tangguhkan' }}</button>
        </form>
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">Tidak ada klinik.</td></tr>
  @endforelse
</table></div></div>
@endsection
