@extends('platform.layout')
@section('title', 'Paket Subscription')
@section('heading', 'Paket Subscription')
@section('subheading', 'Harga & batas fitur tiap paket. Klinik memilih satu paket.')
@section('content')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px">
@foreach($plans as $p)
  <form method="POST" action="{{ route('platform.plans.update', $p->id) }}" class="card stack">
    @csrf @method('PUT')
    <div style="display:flex;justify-content:space-between;align-items:center"><h2 style="font-size:16px">{{ $p->name }}</h2><span class="pill p-trial">{{ $p->clinics_count }} klinik</span></div>
    <div class="f2">
      <div><label>Nama</label><input name="name" value="{{ $p->name }}"></div>
      <div><label>Harga / bulan (Rp)</label><input type="number" name="price" value="{{ $p->price }}" min="0"></div>
    </div>
    <div><label>Maks. bidan <span class="muted">(kosong = tanpa batas)</span></label><input type="number" name="max_practitioners" value="{{ $p->max_practitioners }}" min="1"></div>
    <div><label>Deskripsi</label><input name="description" value="{{ $p->description }}"></div>
    <label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="whatsapp_enabled" value="1" style="width:auto" @checked($p->whatsapp_enabled)> Pengingat WhatsApp otomatis</label>
    <label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="is_active" value="1" style="width:auto" @checked($p->is_active)> Paket aktif (bisa dipilih untuk klinik baru)</label>
    @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
    <button class="btn">Simpan paket</button>
  </form>
@endforeach
</div>
@endsection
