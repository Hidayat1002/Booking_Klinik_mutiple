{{-- Keterangan yang hanya muncul saat dicetak: nama klinik, periode, pemilik bidan, dan siapa yang mencetak.
     Pakai: @include('admin._print_meta', ['title' => 'Laporan ...', 'from' => $from, 'to' => $to]) --}}
@php
  $printer = auth()->user();
  $owner = \App\Models\User::ownerName();
@endphp
<style>
  .print-only { display: none; }
  @media print { .print-only { display: block; } }
</style>
<div class="print-only mb-4 border-b-2 border-brand pb-3" style="font-size:12px;line-height:1.5">
  <div style="display:flex;justify-content:space-between;gap:16px;align-items:flex-start">
    <div>
      <div style="font-size:15px;font-weight:800;text-transform:uppercase">{{ $title }} — {{ config('clinic.name') }}</div>
      <div>Periode: {{ $from->translatedFormat('d F Y') }} – {{ $to->translatedFormat('d F Y') }}</div>
      @if(config('clinic.address'))<div>Alamat: {{ config('clinic.address') }}</div>@endif
    </div>
    <img src="{{ asset('images/temubunda-logo.png') }}" alt="" style="height:44px;width:44px;object-fit:contain">
  </div>
  <div style="margin-top:6px">
    <div><b>Pemilik / Bidan</b> : {{ $owner }}</div>
    <div><b>Dicetak oleh</b> : {{ $printer->name }} ({{ $printer->role_label }}) · {{ now()->translatedFormat('d F Y, H:i') }} WIB</div>
  </div>
</div>
