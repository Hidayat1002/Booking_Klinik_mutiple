{{-- Kolom data diri pasien: dipakai di Daftar & Lengkapi data. $user opsional (nilai awal) --}}
@php $u = $user ?? null; @endphp
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
  <div>
    <label class="label" for="nik">NIK (16 digit)</label>
    <input id="nik" name="nik" value="{{ old('nik', $u?->nik_hash ? $u->nik : '') }}" class="input font-mono tracking-wide" inputmode="numeric" maxlength="16" autocomplete="off" placeholder="3273xxxxxxxxxxxx">
  </div>
  <div>
    <label class="label" for="birth_date">Tanggal lahir</label>
    <input id="birth_date" type="date" name="birth_date" value="{{ old('birth_date', $u?->birth_date?->toDateString()) }}" max="{{ today()->subDay()->toDateString() }}" class="input" autocomplete="bday">
  </div>
</div>
<div>
  <label class="label" for="address">Alamat lengkap</label>
  <textarea id="address" name="address" rows="2" maxlength="255" class="input resize-none" autocomplete="street-address" placeholder="Jl., RT/RW, kelurahan, kecamatan, kota">{{ old('address', $u?->address) }}</textarea>
</div>
<p class="rounded-xl bg-soft/70 px-3 py-2 text-[11px] leading-relaxed text-neutral-600">🔒 NIK dipakai klinik untuk memastikan data medis Bunda tidak tertukar. Disimpan terenkripsi dan hanya dilihat petugas klinik.</p>
