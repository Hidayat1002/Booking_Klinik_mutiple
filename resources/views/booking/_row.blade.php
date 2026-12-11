<a href="{{ route('booking.show', $b) }}" class="card flex items-center gap-4">
  <div class="w-14 shrink-0 rounded-2xl bg-soft py-2 text-center text-brand">
    <span class="block text-[10px] font-bold">{{ strtoupper($b->booking_date->translatedFormat('M')) }}</span>
    <b class="text-xl leading-none">{{ $b->booking_date->day }}</b>
  </div>
  <div class="min-w-0 flex-1">
    <p class="font-bold leading-snug">{{ $b->service->name }}</p>
    <p class="text-[11px] text-neutral-500">{{ $b->booking_date->translatedFormat('l') }} · {{ $b->time_short }} WIB · {{ $b->practitioner->title }} {{ $b->practitioner->name }}</p>
    <div class="mt-1.5 flex flex-wrap gap-1">
      <span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span>
      @if($b->status === 'confirmed')<span class="badge">Reminder aktif</span>@endif
      @if($b->previous_schedule)<span class="badge">Jadwal diubah</span>@elseif($b->note)<span class="badge">Ada catatan</span>@endif
    </div>
  </div>
  <span class="text-lg text-neutral-300">›</span>
</a>
