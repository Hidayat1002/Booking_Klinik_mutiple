@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
<x-page-head title="Pengingat Layanan" sub="Atur isi pesan, dikirim H-berapa, dan jam berapa.">
  <a href="{{ route('admin.reminders.create') }}" class="b-pri"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Tambah aturan</a>
</x-page-head>

@unless($waEnabled)
<div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
  ⚠️ <b>Pengiriman WhatsApp belum aktif</b>. Pastikan <code>FONNTE_ENABLED=true</code> dan <code>FONNTE_TOKEN</code> sudah diisi di file <code>.env</code>, lalu jalankan <code>php artisan config:clear</code>.
</div>
@endunless

<div class="mt-4 grid grid-cols-3 gap-3">
  <div class="card text-center"><b class="block text-2xl text-brand">{{ $rules->where('is_active', true)->count() }}</b><span class="text-[11px] text-neutral-500">Aturan aktif</span></div>
  <div class="card text-center"><b class="block text-2xl text-emerald-600">{{ $sent7 }}</b><span class="text-[11px] text-neutral-500">Terkirim 7 hari</span></div>
  <div class="card text-center"><b class="block text-2xl {{ $failed7 ? 'text-red-600' : 'text-neutral-400' }}">{{ $failed7 }}</b><span class="text-[11px] text-neutral-500">Gagal 7 hari</span></div>
</div>

{{-- Notifikasi WhatsApp yang gagal terkirim (percobaan terakhir gagal) --}}
<section id="gagal" class="mt-4">
  @if($failures->isNotEmpty())
  @php $notifier = app(\App\Services\BookingNotifier::class); @endphp
  <div class="rounded-2xl border border-red-300 bg-red-50 p-4">
    <h2 class="text-sm font-bold text-red-800">🚨 Notifikasi gagal terkirim ({{ $failures->count() }})</h2>
    <p class="mt-0.5 text-xs text-red-700">Pasien belum menerima pesan ini. Kirim ulang, atau hubungi pasien langsung. Peringatan hilang otomatis setelah pesan berhasil terkirim.</p>
    <div class="mt-3 divide-y divide-red-100 overflow-hidden rounded-xl border border-red-100 bg-white">
      @foreach($failures as $f)
      @php $fb = $f->booking; @endphp
      <div class="flex flex-wrap items-center justify-between gap-3 p-3 text-sm">
        <div class="min-w-0 flex-1">
          <p class="truncate font-semibold">{{ $fb->user->name }} <span class="font-normal text-neutral-400">· {{ $fb->code }}</span></p>
          <p class="text-xs text-neutral-500">{{ $fb->service->name }} · {{ $fb->booking_date->translatedFormat('l, j M Y') }} · {{ $fb->time_short }} WIB · 📱 {{ $fb->user->phone ?? 'No HP kosong' }}</p>
          <p class="mt-0.5 text-[11px] text-red-700"><b>{{ $f->kind_label }}</b> gagal · {{ $f->error ?: 'Pesan tidak terkirim.' }} · {{ $f->created_at->translatedFormat('j M, H:i') }}</p>
        </div>
        <div class="flex items-center gap-1">
          @if(in_array($f->kind, ['confirmed', 'd1'], true))
          <a href="{{ $f->kind === 'd1' ? $notifier->linkD1($fb) : $notifier->linkKonfirmasi($fb) }}" target="_blank" class="rounded bg-blue-100 px-2 py-1 text-[10px] font-semibold text-blue-700 hover:bg-blue-200">📱 Buka WA</a>
          @endif
          @if($f->resend_type)
          <form action="{{ route('admin.bookings.kirim_notif', [$fb, $f->resend_type]) }}" method="POST" class="inline">@csrf
            <button type="submit" class="rounded bg-red-600 px-3 py-1 text-[10px] font-semibold text-white hover:bg-red-700 disabled:opacity-50" {{ ! $waEnabled ? 'disabled' : '' }}>⚡ Kirim ulang</button>
          </form>
          @endif
        </div>
      </div>
      @endforeach
    </div>
  </div>
  @else
  <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800">✅ Tidak ada notifikasi yang gagal terkirim.</div>
  @endif
</section>

<div class="stagger mt-4 grid gap-4 md:grid-cols-2">
  @forelse($rules as $r)
  <div class="card flex flex-col p-5 {{ $r->is_active ? '' : 'opacity-70' }}">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="font-bold">{{ $r->name }}</p>
        <p class="mt-0.5 text-xs text-neutral-500">{{ $r->service?->name ? 'Layanan: ' . $r->service->name : 'Semua layanan' }}</p>
      </div>
      <span class="shrink-0 rounded-full bg-soft px-3 py-1 text-xs font-extrabold text-brand">⏰ {{ $r->when_label }}</span>
    </div>
    <div class="mt-3 flex-1 rounded-2xl rounded-tl-sm bg-[#d9fdd3] p-3 text-[12px] leading-relaxed text-neutral-800">
      <p class="line-clamp-5 whitespace-pre-line">{{ $r->message }}</p>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
      <a href="{{ route('admin.reminders.edit', $r) }}" class="rounded-lg border px-3 py-1.5 hover:bg-soft">Edit</a>
      <form method="POST" action="{{ route('admin.reminders.toggle', $r) }}">@csrf<button class="rounded-lg border px-3 py-1.5 hover:bg-neutral-50">{{ $r->is_active ? 'Jeda' : 'Aktifkan' }}</button></form>
      <form method="POST" action="{{ route('admin.reminders.destroy', $r) }}" onsubmit="return confirm('Hapus aturan ini beserta log pengirimannya?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-300 px-3 py-1.5 text-red-600 hover:bg-red-50">Hapus</button></form>
      <span class="ml-auto badge {{ $r->is_active ? 'badge-confirmed' : 'badge-done' }}">{{ $r->is_active ? 'Aktif' : 'Dijeda' }}</span>
    </div>
  </div>
  @empty
  <p class="card py-10 text-center text-sm text-neutral-500 md:col-span-2">Belum ada aturan pengingat.</p>
  @endforelse
</div>

<div class="mt-4 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-xs leading-relaxed text-sky-900">
  <b>Cara kerja:</b> pengingat hanya dikirim untuk booking berstatus <b>Dikonfirmasi</b>, tepat pada <i>H-berapa</i> sebelum tanggal kunjungan, mulai jam yang diatur (maksimal terlambat 5 menit). Setiap aturan hanya terkirim sekali per booking, dan booking yang baru dibuat setelah jam kirim tidak dikirimi pengingat langsung.
</div>

<h2 class="mb-2 mt-6 text-sm font-bold">Pengiriman terbaru</h2>
<div class="card overflow-x-auto p-0">
  <table class="w-full min-w-[560px] text-sm">
    <thead>
      <tr class="border-b text-left text-xs text-neutral-500">
        <th class="p-3">Pasien</th>
        <th class="p-3">Aturan</th>
        <th class="p-3">Kode</th>
        <th class="p-3">Status</th>
        <th class="p-3 text-right">Waktu</th>
      </tr>
    </thead>
    <tbody class="divide-y">
      @forelse($logs as $l)
      <tr>
        <td class="p-3 font-medium">{{ $l->booking?->user?->name ?? '-' }}</td>
        <td class="p-3">{{ $l->rule?->name }}</td>
        <td class="p-3 font-mono text-xs">{{ $l->booking?->code }}</td>
        <td class="p-3">@if($l->status === 'sent')<span class="badge badge-confirmed">Terkirim</span>@else<span class="badge badge-cancelled">Gagal ({{ $l->attempts }}x)</span>@endif</td>
        <td class="p-3 text-right text-xs text-neutral-500">{{ ($l->sent_at ?? $l->updated_at)->translatedFormat('j M, H:i') }}</td>
      </tr>
      @empty
      <tr>
        <td colspan="5" class="p-4 text-center text-neutral-500">Belum ada pengiriman.</td>
      </tr>
      @endforelse
    </tbody>
  </table>
</div>

{{-- Section kirim manual --}}
@include('admin.reminders._manual')

@endsection