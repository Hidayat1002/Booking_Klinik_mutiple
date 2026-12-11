@extends('platform.layout')
@section('title', $clinic->name)
@section('heading', $clinic->name)
@section('subheading', 'Pilih pintu masuk, lalu login dengan akun yang terdaftar.')
@section('content')
<div class="tools">
  <a class="btn ghost sm" href="{{ route('platform.dashboard') }}">← Semua klinik</a>
  <span class="pill p-{{ $clinic->effective_status }}">{{ $clinic->status_label }}</span>
  <a class="btn ghost sm" href="{{ $clinic->url }}/portal" style="margin-left:auto">Lihat halaman klinik</a>
</div>
@error('user_id')<div class="alert">{{ $message }}</div>@enderror
@unless($clinic->isOperational())
  <div class="alert">Klinik ini tidak aktif, jadi belum bisa dimasuki. Akunnya tetap bisa dikelola.</div>
@endunless
<h2 style="margin:0">Masuk sebagai siapa?</h2>
<div class="grid4">
  @foreach($doors as $key => $d)
    <div class="card" style="display:flex;flex-direction:column;gap:12px">
      <div><h2>{{ $d['label'] }}</h2><p class="hint" style="margin:0">{{ $d['desc'] }}</p></div>
      <p class="muted" style="margin:0">{{ $d['total'] ? $d['total'] . ' akun terdaftar' : 'Belum ada akun ' . $d['noun'] }}</p>
      @if($clinic->isOperational())
        <a class="btn" style="text-align:center" href="{{ $clinic->url }}/masuk?sebagai={{ $key }}">Masuk sebagai {{ $d['noun'] }}</a>
      @endif
      @if($key === 'admin')<p class="hint" style="margin:0">Akun Super Admin juga bisa dipakai di pintu ini.</p>@endif
      <a class="btn ghost sm" style="text-align:center;margin-top:auto" href="{{ route('platform.users.index', ['kid' => $clinic->id, 'kelompok' => $key]) }}">Kelola akun {{ $d['noun'] }}</a>
    </div>
  @endforeach
</div>
@endsection
