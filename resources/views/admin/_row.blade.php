@php
$notifier = app(\App\Services\BookingNotifier::class);
$waEnabled = (bool) config('services.fonnte.enabled');
$isMidwife = auth()->user()->isMidwife();
$showDate = $showDate ?? true;
// Mulai layani / Selesai / Tidak datang baru muncul pada hari kunjungan (atau sesudahnya)
$visitStarted = ! $b->booking_date->isFuture() || $b->booking_date->isToday();
$btn = 'inline-flex h-11 items-center justify-center whitespace-nowrap rounded-xl px-4 text-sm font-bold transition';
@endphp
<article data-dt-row class="card flex flex-wrap items-start gap-x-5 gap-y-3">
    {{-- Tanggal / jam --}}
    <div class="w-[72px] shrink-0 rounded-[14px] bg-soft py-2 text-center text-plum">
        @if($showDate)
        <p class="text-[22px] font-extrabold leading-tight">{{ $b->booking_date->format('j') }}</p>
        <p class="text-xs font-bold uppercase">{{ $b->booking_date->translatedFormat('M') }}</p>
        @else
        <p class="text-base font-extrabold">{{ $b->time_short }}</p>
        @endif
    </div>

    <div class="min-w-0 flex-[1_1_260px]">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[17px] font-extrabold">{{ $b->user->name }}</span>
            <span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span>
            @if($b->user->isBlacklisted())<span class="badge badge-blacklist" title="{{ $b->user->blacklist_reason }}">⛔ Blacklist</span>@endif
        </div>
        <p class="text-[14.5px] text-[#4a3540]">{{ $b->service->name }} · {{ $b->practitioner->title }} {{ $b->practitioner->name }} · pukul {{ $b->time_short }}</p>
        <p class="text-[13px] text-mute">{{ $b->booking_date->translatedFormat('D, j M Y') }} · {{ $b->user->phone }} · Kode {{ $b->code }}</p>
        @unless($isMidwife)
        @if($b->status === 'confirmed')
        @php
        $rs = $b->reminder_status;
        $rsClass = ['sent' => 'text-emerald-700', 'failed' => 'font-semibold text-red-600', 'none' => 'text-neutral-500'][$rs['state']];
        $rsIcon = ['sent' => '✅', 'failed' => '❌', 'none' => '⏳'][$rs['state']];
        @endphp
        <p class="mt-1 text-[11px] {{ $rsClass }}" title="Status pengingat WhatsApp">{{ $rsIcon }} {{ $rs['label'] }}@if($rs['at']) · {{ $rs['at']->translatedFormat('j M, H:i') }}@endif</p>
        @endif
        @foreach($b->failed_notifications as $fail)
        <div class="mt-1 flex items-center gap-1.5 rounded-md border border-red-200 bg-red-50 px-2 py-1 text-[11px] text-red-700">
            <span>🚨 Gagal kirim WA: <b>{{ $fail->kind_label }}</b></span>
            @if($fail->resend_type)
            <form action="{{ route('admin.bookings.kirim_notif', [$b, $fail->resend_type]) }}" method="POST" class="inline">@csrf
                <button type="submit" class="rounded bg-red-600 px-2 py-0.5 text-[10px] font-semibold text-white hover:bg-red-700 disabled:opacity-50" {{ ! $waEnabled ? 'disabled' : '' }}>Kirim ulang</button>
            </form>
            @endif
        </div>
        @endforeach
        @endunless
    </div>

    {{-- Aksi --}}
    <div class="flex max-w-full flex-col items-end gap-1">
        <div class="flex flex-wrap items-center justify-end gap-2">
            {{-- MENUNGGU: setujui / tolak --}}
            @if($b->status === 'pending')
            <form action="{{ route('admin.bookings.confirm', $b) }}" method="POST" class="inline">@csrf
                <button type="submit" class="{{ $btn }} bg-brand text-white hover:bg-brand-dark"
                    onclick="return confirm('Setujui booking ini? Pesan WhatsApp jadwal final akan dikirim otomatis ke pasien.')">Setujui</button>
            </form>
            <form action="{{ route('admin.bookings.reject', $b) }}" method="POST" class="inline">@csrf
                <input type="hidden" name="reason" value="">
                <button type="submit" class="{{ $btn }} border border-red-300 text-red-600 hover:bg-red-50"
                    onclick="var r = prompt('Alasan menolak (maks. 100 huruf):', 'Slot penuh'); if (!r) return false; this.form.reason.value = r.substring(0, 100); return true;">Tolak</button>
            </form>
            @endif

            {{-- DIKONFIRMASI / SEDANG DILAYANI --}}
            @if(in_array($b->status, ['confirmed', 'checked_in'], true) && $visitStarted)
            @if($b->status === 'confirmed')
            <form action="{{ route('admin.bookings.progress', [$b, 'checked_in']) }}" method="POST" class="inline">@csrf
                <button class="{{ $btn }} border border-sky-300 text-sky-700 hover:bg-sky-50">Mulai layani</button>
            </form>
            <form action="{{ route('admin.bookings.progress', [$b, 'no_show']) }}" method="POST" class="inline">@csrf
                <button class="{{ $btn }} border border-orange-300 text-orange-700 hover:bg-orange-50"
                    onclick="return confirm('Tandai pasien ini TIDAK DATANG?')">Tidak datang</button>
            </form>
            @endif
            <form action="{{ route('admin.bookings.progress', [$b, 'done']) }}" method="POST" class="inline">@csrf
                <button class="{{ $btn }} bg-leaf text-white hover:opacity-90"
                    onclick="return confirm('Tandai layanan ini selesai? Akan masuk rekap pelayanan dan pendapatan.')">Selesai</button>
            </form>
            @endif

            {{-- TIDAK DATANG: bisa dibatalkan kalau salah tandai --}}
            @if($b->status === 'no_show' && $visitStarted)
            <form action="{{ route('admin.bookings.progress', [$b, 'confirmed']) }}" method="POST" class="inline">@csrf
                <button class="text-[11px] text-neutral-500 underline hover:text-neutral-700">Salah tandai? Batalkan "tidak datang"</button>
            </form>
            @endif

            @if(! in_array($b->status, ['confirmed', 'checked_in', 'no_show', 'pending'], true))<span class="text-[11px] text-neutral-400">—</span>@endif
        </div>

        {{-- Menu lain (owner & petugas): edit, hapus, kirim WA manual --}}
        @unless($isMidwife)
        @if(in_array($b->status, ['pending', 'confirmed'], true))
        <details class="text-right text-[13px]">
            <summary class="cursor-pointer select-none text-neutral-500 hover:text-brand">Lainnya ▾</summary>
            <div class="mt-2 flex flex-wrap items-center justify-end gap-2">
                <a href="{{ route('admin.bookings.edit', $b) }}" class="{{ $btn }} border text-neutral-700 hover:bg-soft">Edit</a>
                @if($b->status === 'confirmed')
                <a href="{{ $notifier->linkKonfirmasi($b) }}" target="_blank" class="{{ $btn }} bg-blue-100 text-blue-700 hover:bg-blue-200" title="Buka WhatsApp dengan pesan Konfirmasi">📱 Konfirmasi</a>
                <form action="{{ route('admin.bookings.kirim_notif', [$b, 'konfirmasi']) }}" method="POST" class="inline">@csrf
                    <button type="submit" class="{{ $btn }} bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50" title="Kirim otomatis" {{ ! $waEnabled ? 'disabled' : '' }}>⚡</button>
                </form>
                <a href="{{ $notifier->linkD1($b) }}" target="_blank" class="{{ $btn }} bg-amber-100 text-amber-700 hover:bg-amber-200" title="Buka WhatsApp dengan pesan Pengingat H-1">📱 H-1</a>
                <form action="{{ route('admin.bookings.kirim_notif', [$b, 'd1']) }}" method="POST" class="inline">@csrf
                    <button type="submit" class="{{ $btn }} bg-amber-600 text-white hover:bg-amber-700 disabled:opacity-50" title="Kirim otomatis" {{ ! $waEnabled ? 'disabled' : '' }}>⚡</button>
                </form>
                @endif
                <form action="{{ route('admin.bookings.destroy', $b) }}" method="POST" class="inline" onsubmit="return confirm('Hapus booking ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="{{ $btn }} border border-red-300 text-red-600 hover:bg-red-50">Hapus</button>
                </form>
            </div>
        </details>
        @endif
        @endunless
    </div>
</article>
