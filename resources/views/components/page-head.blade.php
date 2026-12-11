@props(['title', 'sub' => null, 'back' => null, 'backLabel' => 'Kembali'])
<header {{ $attributes->class('page-head') }}>
  <div class="min-w-0">
    @if($back)<a href="{{ $back }}" class="page-back print:hidden">← {{ $backLabel }}</a>@endif
    <h1 class="page-title">{{ $title }}</h1>
    @if($sub)<p class="page-sub">{{ $sub }}</p>@endif
  </div>
  @if(trim($slot))<div class="flex flex-wrap gap-2.5 print:hidden">{{ $slot }}</div>@endif
</header>
