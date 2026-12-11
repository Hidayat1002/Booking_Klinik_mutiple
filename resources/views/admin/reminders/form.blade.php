@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
@php $editing = $rule !== null; @endphp
<a href="{{ route('admin.reminders.index') }}" class="inline-flex text-xs font-semibold text-brand">‹ Pengingat Layanan</a>
<h1 class="mb-5 mt-3 text-2xl font-extrabold">{{ $editing ? 'Edit' : 'Tambah' }} aturan pengingat</h1>

<div class="grid gap-5 lg:grid-cols-5">
  <form method="POST" action="{{ $editing ? route('admin.reminders.update', $rule) : route('admin.reminders.store') }}" class="card space-y-4 lg:col-span-3" autocomplete="off">
    @csrf @if($editing) @method('PUT') @endif

    <div><label class="label" for="name">Nama aturan</label><input id="name" name="name" value="{{ old('name', $rule->name ?? '') }}" class="input" placeholder="Contoh: Pengingat H-3"></div>

    <div>
      <label class="label" for="service_id">Berlaku untuk</label>
      <select id="service_id" name="service_id" class="input">
        <option value="">Semua layanan</option>
        @foreach($services as $s)<option value="{{ $s->id }}" @selected((string) old('service_id', $rule->service_id ?? '') === (string) $s->id)>{{ $s->name }}</option>@endforeach
      </select>
    </div>

    <div class="rounded-2xl bg-soft/60 p-4">
      <p class="label">Kapan dikirim?</p>
      <div class="flex flex-wrap items-center gap-2 text-sm">
        <span>Kirim</span>
        <span class="inline-flex items-center rounded-xl border bg-white">
          <span class="pl-3 font-bold text-brand">H-</span>
          <input id="days_before" type="number" name="days_before" min="0" max="30" value="{{ old('days_before', $rule->days_before ?? 3) }}" class="w-16 rounded-xl border-0 bg-transparent py-2.5 pl-1 text-center font-bold outline-none">
        </span>
        <span>pukul</span>
        <input id="send_time" type="time" name="send_time" value="{{ old('send_time', isset($rule) ? $rule->time_short : '09:00') }}" class="input !w-auto font-bold">
        <span>WIB</span>
      </div>
      <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]">
        @foreach([[3, 'H-3'], [1, 'H-1'], [0, 'Hari-H']] as [$d, $l])
        <button type="button" data-days="{{ $d }}" class="rounded-full border bg-white px-2.5 py-1 hover:border-brand hover:text-brand">{{ $l }}</button>
        @endforeach
      </div>
      <p id="whenHint" class="mt-3 text-xs text-neutral-600"></p>
    </div>

    <div>
      <div class="flex items-end justify-between"><label class="label" for="message">Isi pesan WhatsApp</label><span id="count" class="mb-1.5 text-[11px] text-neutral-400"></span></div>
      <textarea id="message" name="message" rows="10" maxlength="1000" class="input font-mono text-[13px] leading-relaxed">{{ old('message', $rule->message ?? $defaultText) }}</textarea>
      <p class="mb-1.5 mt-2 text-[11px] text-neutral-500">Klik untuk menyisipkan data otomatis:</p>
      <div class="flex flex-wrap gap-1.5">
        @foreach($placeholders as $key => [$desc, $sample])
        <button type="button" data-ph="{{ $key }}" title="{{ $desc }}" class="rounded-full border bg-white px-2.5 py-1 font-mono text-[11px] hover:border-brand hover:text-brand">{{ '{' . $key . '}' }}</button>
        @endforeach
      </div>
    </div>

    <label class="flex cursor-pointer items-center gap-3 rounded-xl bg-neutral-50 p-3 text-sm">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-[#c94c73]" @checked(old('is_active', $rule->is_active ?? true))>
      <span><b>Aturan aktif</b><span class="block text-xs text-neutral-500">Matikan untuk menjeda tanpa menghapus.</span></span>
    </label>

    @if($errors->any())<div class="rounded-xl bg-red-50 p-3 text-xs text-red-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <button class="btn">{{ $editing ? 'Simpan perubahan' : 'Simpan aturan' }}</button>
  </form>

  <aside class="lg:col-span-2">
    <div class="lg:sticky lg:top-24">
      <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-neutral-400">Pratinjau di WhatsApp pasien</p>
      <div class="rounded-3xl p-4" style="background:#efeae2">
        <div class="max-w-[95%] rounded-2xl rounded-tl-sm bg-[#d9fdd3] p-3 shadow-sm">
          <p id="preview" class="whitespace-pre-wrap break-words text-[13px] leading-relaxed text-neutral-800"></p>
          <p class="mt-1 text-right text-[10px] text-neutral-500"><span id="pvTime">09:00</span> ✓✓</p>
        </div>
      </div>
      <p class="mt-2 text-[11px] text-neutral-400">Pratinjau memakai data contoh. Saat dikirim, diganti data booking pasien.</p>
    </div>
  </aside>
</div>
@endsection

@push('scripts')
<script>
  const PH = @json(collect($placeholders)->map(fn($v) => $v[1]));
  const $ = id => document.getElementById(id), msg = $('message');
  const preview = () => {
    $('preview').textContent = msg.value.replace(/\{(\w+)\}/g, (m, k) => PH[k] ?? m);
    $('count').textContent = msg.value.length + '/1000';
    $('pvTime').textContent = $('send_time').value || '09:00';
  };
  const hint = () => {
    const d = parseInt($('days_before').value); if (isNaN(d)) return $('whenHint').textContent = '';
    const visit = new Date(2026, 9, 15), send = new Date(visit); send.setDate(visit.getDate() - d);
    const f = x => x.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    $('whenHint').textContent = d === 0
      ? `Contoh: kunjungan ${f(visit)} → pengingat dikirim di hari yang sama, pukul ${$('send_time').value}.`
      : `Contoh: kunjungan ${f(visit)} → pengingat dikirim ${f(send)} pukul ${$('send_time').value}.`;
  };
  document.querySelectorAll('[data-ph]').forEach(b => b.addEventListener('click', () => {
    const t = '{' + b.dataset.ph + '}', s = msg.selectionStart, e = msg.selectionEnd;
    msg.setRangeText(t, s, e, 'end'); msg.focus(); preview();
  }));
  document.querySelectorAll('[data-days]').forEach(b => b.addEventListener('click', () => { $('days_before').value = b.dataset.days; hint(); }));
  ['input', 'change'].forEach(ev => [msg, $('days_before'), $('send_time')].forEach(el => el.addEventListener(ev, () => { preview(); hint(); })));
  preview(); hint();
</script>
@endpush
