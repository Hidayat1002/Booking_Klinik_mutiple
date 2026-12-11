@extends('platform.layout')
@section('title', 'Tagihan & Pembayaran')
@section('heading', 'Tagihan & Pembayaran')
@section('subheading', 'Catat pembayaran klinik. Masa aktif diperpanjang otomatis.')
@section('content')
@php $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<div class="row2" style="grid-template-columns:1fr 1.5fr;align-items:start">
  <form method="POST" action="{{ route('platform.payments.store') }}" class="card stack">
    @csrf
    <h2>Catat pembayaran</h2>
    <div><label>Klinik</label>
      <select name="clinic_id" required>@foreach($clinics as $c)<option value="{{ $c->id }}" data-plan="{{ $c->plan_id }}" @selected(old('clinic_id') == $c->id)>{{ $c->clinic_code }} — {{ $c->name }} ({{ $c->status_label }})</option>@endforeach</select></div>
    <div class="f2">
      <div><label>Paket</label><select name="plan_id" id="plan">@foreach($plans as $p)<option value="{{ $p->id }}" data-price="{{ $p->price }}">{{ $p->name }}</option>@endforeach</select></div>
      <div><label>Durasi</label><select name="months" id="months">@foreach([1 => '1 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    </div>
    <div><label>Nominal (Rp) <span class="muted">— kosong = harga paket × durasi</span></label><input type="number" name="amount" id="amount" min="0" placeholder="otomatis"></div>
    <div><label>Catatan</label><input name="note" placeholder="mis. transfer BCA 4 Nov"></div>
    @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
    <button class="btn">Catat lunas & perpanjang</button>
  </form>

  <div class="card" style="padding:0">
    <div style="padding:16px 16px 0"><h2>Riwayat pembayaran</h2><p class="hint">Total lunas: <b>{{ $rp($totalPaid) }}</b></p></div>
    <div class="tw"><table>
      <tr><th>Invoice</th><th>Klinik</th><th>Periode</th><th class="right">Nominal</th></tr>
      @forelse($payments as $s)
        <tr>
          <td>{{ $s->invoice_no }}<small>{{ $s->paid_at?->format('d M Y') }}</small></td>
          <td><b>{{ $s->clinic?->name }}</b><small>{{ $s->plan?->name }} · {{ $s->months }} bln</small></td>
          <td>{{ $s->period_start->format('d/m/y') }} – {{ $s->period_end->format('d/m/y') }}</td>
          <td class="right"><b>{{ $rp($s->amount) }}</b><small>{{ $s->note }}</small></td>
        </tr>
      @empty
        <tr><td colspan="4" class="muted">Belum ada pembayaran.</td></tr>
      @endforelse
    </table></div>
  </div>
</div>
<script>
  // Pilih klinik -> paket otomatis mengikuti paket klinik itu
  const sel = document.querySelector('[name=clinic_id]'), plan = document.getElementById('plan');
  const sync = () => { const p = sel.selectedOptions[0]?.dataset.plan; if (p) plan.value = p; };
  sel.addEventListener('change', sync); sync();
</script>
@endsection
