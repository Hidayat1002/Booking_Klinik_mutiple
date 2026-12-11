@extends('platform.layout')
@section('title', $clinic ? 'Edit Klinik' : 'Tambah Klinik')
@section('heading', $clinic ? 'Edit ' . $clinic->name : 'Tambah Klinik')
@section('subheading', $clinic ? 'Hati-hati saat mengubah slug: link klinik yang sudah dibagikan akan putus.' : 'Cukup isi nama klinik. Sisanya otomatis dan bisa diubah nanti.')
@section('content')
@php $v = fn($k, $d = null) => old($k, $clinic?->{$k} ?? $d); @endphp
<form method="POST" action="{{ $clinic ? route('platform.clinics.update', $clinic->id) : route('platform.clinics.store') }}" class="card stack" style="max-width:760px">
  @csrf @if($clinic) @method('PUT') @endif
  <div class="f3">
    <div><label>Kode klinik</label><input name="clinic_code" value="{{ $v('clinic_code') }}" placeholder="otomatis: KLN-001" {{ $clinic ? 'required' : '' }}>@error('clinic_code')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label>Nama klinik</label><input name="name" value="{{ $v('name') }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label>Slug (alamat web)</label>
      <input name="slug" value="{{ old('slug', $clinic?->slug) }}" placeholder="otomatis dari nama" {{ $clinic ? 'required' : '' }}>
      @if($clinic)<div class="muted" style="font-size:11px;margin-top:3px">⚠ Mengubah slug mengubah link klinik (link lama putus).</div>@endif
      @error('slug')<div class="err">{{ $message }}</div>@enderror
    </div>
  </div>
  @unless($clinic)
  <details><summary style="cursor:pointer;color:var(--pink);font-weight:700;margin-bottom:12px">Pengaturan lanjutan (opsional)</summary><div class="stack">
  @endunless
  <div class="f2">
    <div><label>Kota</label><input name="city" value="{{ $v('city') }}"></div>
    <div><label>No. telepon klinik</label><input name="phone" value="{{ $v('phone') }}"></div>
  </div>
  <div><label>Alamat</label><input name="address" value="{{ $v('address') }}"></div>
  <div><label>Tentang klinik <span class="muted">(tampil di portal klinik, maks. 1000 karakter)</span></label><textarea name="about" rows="3" maxlength="1000">{{ $v('about') }}</textarea>@error('about')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="f3">
    <div><label>Paket</label>
      <select name="plan_id" required>@foreach($plans as $p)<option value="{{ $p->id }}" @selected((int) $v('plan_id') === $p->id)>{{ $p->name }} — Rp {{ number_format($p->price, 0, ',', '.') }}/bln</option>@endforeach</select>
      @error('plan_id')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label>Status</label>
      <select name="status">@foreach(['trial' => 'Uji coba', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan'] as $k => $l)<option value="{{ $k }}" @selected($v('status', 'trial') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label>Aktif sampai</label><input type="date" name="expires_at" value="{{ $v('expires_at') ? \Illuminate\Support\Carbon::parse($v('expires_at'))->format('Y-m-d') : (! $clinic ? today()->addDays(14)->format('Y-m-d') : '') }}">
      <div class="muted" style="font-size:11px;margin-top:3px">Kosong = tanpa batas</div>@error('expires_at')<div class="err">{{ $message }}</div>@enderror</div>
  </div>
  <div class="f2">
    <div><label>Jam buka</label><input name="open_time" value="{{ $v('open_time', '08:00') }}" placeholder="08:00"></div>
    <div><label>Jam tutup</label><input name="close_time" value="{{ $v('close_time', '21:00') }}" placeholder="21:00">@error('close_time')<div class="err">{{ $message }}</div>@enderror</div>
  </div>
  @php $closed = old('closed_days', $clinic?->closed_days_list ?? []); @endphp
  <div><label>Hari libur mingguan <span class="muted">(centang hari klinik tutup)</span></label>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      @foreach(\App\Support\ClinicHours::DAY_NAMES as $n => $label)
        <label style="display:flex;gap:6px;align-items:center;font-weight:500;border:1px solid var(--line);border-radius:10px;padding:6px 10px;margin:0;cursor:pointer">
          <input type="checkbox" name="closed_days[]" value="{{ $n }}" style="width:auto" @checked(in_array($n, array_map('intval', (array) $closed), true))>{{ $label }}
        </label>
      @endforeach
    </div>
  </div>
  <div><label>Catatan internal</label><textarea name="notes" rows="2">{{ $v('notes') }}</textarea></div>

  @unless($clinic)
  </div></details>
  @endunless
  @unless($clinic)
    <hr style="border:0;border-top:1px solid var(--line);margin:6px 0 14px">
    <h2>Akun Owner klinik <span class="muted" style="font-weight:500">(opsional)</span></h2>
    <p class="hint" style="margin:0 0 10px">Isi email & nama kalau owner sudah siap. Sandi dibuatkan otomatis dan ditampilkan sekali. HP dan NIK Karyawan dilengkapi owner sendiri saat login pertama.</p>
    <div class="f2">
      <div><label>Email owner</label><input type="email" name="owner_email" value="{{ old('owner_email') }}">@error('owner_email')<div class="err">{{ $message }}</div>@enderror</div>
      <div><label>Nama owner</label><input name="owner_name" value="{{ old('owner_name') }}">@error('owner_name')<div class="err">{{ $message }}</div>@enderror</div>
    </div>
    <div><label>Sandi awal <span class="muted">— kosong = dibuatkan otomatis</span></label><input type="text" name="owner_password" value="{{ old('owner_password') }}">@error('owner_password')<div class="err">{{ $message }}</div>@enderror</div>
  @endunless

  <div style="display:flex;gap:8px"><button class="btn">Simpan</button><a href="{{ route('platform.clinics') }}" class="btn ghost">Batal</a></div>
</form>
@endsection
