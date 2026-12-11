@props(['step'])
<div {{ $attributes->merge(['class' => 'mb-5']) }}>
<ol class="grid grid-cols-4 gap-2.5" aria-label="Langkah booking">
  @foreach(['Layanan', 'Jadwal', 'Periksa', 'Terkirim'] as $i => $label)
  <li @if($i + 1 === (int) $step) aria-current="step" @endif>
    <div class="h-1.5 rounded-full {{ $i + 1 <= $step ? 'bg-brand' : 'bg-[#ebd3dd]' }}"></div>
    <p class="mt-2 text-[13.5px] {{ $i + 1 === (int) $step ? 'font-extrabold' : 'font-semibold text-mute' }}">{{ $i + 1 }}. {{ $label }}</p>
  </li>
  @endforeach
</ol>
@if((int) $step < 4)<p class="mt-2 text-xs text-mute">Langkah {{ $step }} dari 3</p>@endif
</div>
