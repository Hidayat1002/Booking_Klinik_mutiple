@php
$notifier = app(\App\Services\BookingNotifier::class);
$waEnabled = (bool) config('services.fonnte.enabled');
@endphp

<div class="mt-8">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold">📤 Kirim Notifikasi Manual</h2>
            <p class="text-xs text-neutral-500">Daftar booking berstatus <b>Dikonfirmasi</b> yang akan datang. Klik tombol untuk mengirim WhatsApp.</p>
        </div>
        @if(!$waEnabled)
        <span class="rounded-full bg-amber-100 px-3 py-1 text-[11px] font-semibold text-amber-700">
            ⚠️ Fonnte belum aktif — cek .env
        </span>
        @else
        <span class="rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-semibold text-emerald-700">
            ✅ Fonnte Aktif
        </span>
        @endif
    </div>

    <div class="card divide-y p-0">
        @forelse($confirmedBookings as $b)
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-neutral-50">
            {{-- Info Pasien --}}
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <div class="w-14 shrink-0 text-center">
                    <div class="text-base font-bold text-brand">{{ $b->time_short }}</div>
                    <div class="text-[10px] text-neutral-500">{{ \Carbon\Carbon::parse($b->booking_date)->translatedFormat('d M') }}</div>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">
                        {{ $b->user->name }}
                        <span class="text-xs font-normal text-neutral-400">· {{ $b->code }}</span>
                    </p>
                    <p class="truncate text-xs text-neutral-500">
                        {{ $b->service->name }} · {{ $b->practitioner->title }} {{ $b->practitioner->name }}
                    </p>
                    <p class="text-[11px] text-neutral-400">
                        📱 {{ $b->user->phone ?? 'No HP tidak ada' }}
                    </p>
                    @php
                    $rs = $b->reminder_status;
                    $rsClass = ['sent' => 'text-emerald-700', 'failed' => 'font-semibold text-red-600', 'none' => 'text-neutral-500'][$rs['state']];
                    $rsIcon = ['sent' => '✅', 'failed' => '❌', 'none' => '⏳'][$rs['state']];
                    @endphp
                    <p class="text-[11px] {{ $rsClass }}">{{ $rsIcon }} {{ $rs['label'] }}@if($rs['at']) · {{ $rs['at']->translatedFormat('j M, H:i') }}@endif</p>
                </div>
            </div>

            {{-- 2 Baris Tombol Kirim --}}
            <div class="flex shrink-0 flex-col gap-1">
                {{-- Baris 1: KONFIRMASI --}}
                <div class="flex items-center gap-1">
                    <span class="w-24 text-right text-[10px] font-semibold text-blue-600">Konfirmasi:</span>
                    <a href="{{ $notifier->linkKonfirmasi($b) }}" target="_blank"
                        class="rounded bg-blue-100 px-2 py-1 text-[10px] font-semibold text-blue-700 hover:bg-blue-200"
                        title="Buka WhatsApp dengan template Konfirmasi">
                        📱 Buka
                    </a>
                    <form action="{{ route('admin.bookings.kirim_notif', [$b, 'konfirmasi']) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                            class="rounded bg-blue-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                            {{ !$waEnabled ? 'disabled' : '' }}>
                            ⚡ Kirim
                        </button>
                    </form>
                </div>

                {{-- Baris 2: D-1 --}}
                <div class="flex items-center gap-1">
                    <span class="w-24 text-right text-[10px] font-semibold text-amber-600">Pengingat H-1:</span>
                    <a href="{{ $notifier->linkD1($b) }}" target="_blank"
                        class="rounded bg-amber-100 px-2 py-1 text-[10px] font-semibold text-amber-700 hover:bg-amber-200"
                        title="Buka WhatsApp dengan template H-1">
                        📱 Buka
                    </a>
                    <form action="{{ route('admin.bookings.kirim_notif', [$b, 'd1']) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                            class="rounded bg-amber-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-50"
                            {{ !$waEnabled ? 'disabled' : '' }}>
                            ⚡ Kirim
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="p-8 text-center text-sm text-neutral-500">
            Belum ada booking berstatus <b>Dikonfirmasi</b> yang akan datang.
            <br>
            <span class="text-xs">Konfirmasi booking dulu di menu <a href="{{ route('admin.bookings') }}" class="text-brand underline">Booking</a>.</span>
        </div>
        @endforelse
    </div>
</div>