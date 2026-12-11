{{-- Tab Masuk / Daftar baru. Pakai: @include('auth._tabs', ['tab' => 'masuk']) --}}
<div class="mb-6 grid grid-cols-2 gap-1 rounded-2xl bg-soft p-1 text-center text-sm font-bold">
  <a href="{{ route('login') }}" class="rounded-xl px-4 py-2.5 transition {{ $tab === 'masuk' ? 'bg-white text-plum shadow-sm' : 'text-mute hover:text-brand' }}">Masuk</a>
  <a href="{{ route('register') }}" class="rounded-xl px-4 py-2.5 transition {{ $tab === 'daftar' ? 'bg-white text-plum shadow-sm' : 'text-mute hover:text-brand' }}">Daftar baru</a>
</div>
