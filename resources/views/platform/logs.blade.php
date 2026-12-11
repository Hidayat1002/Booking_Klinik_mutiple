@extends('platform.layout')
@section('title', 'Log Sistem')
@section('heading', 'Log Sistem')
@section('subheading', 'Error terbaru. Tiap baris mencatat klinik, user, peran, dan URL tempat bug terjadi.')
@section('content')
<form method="GET" class="tools">
  <select name="file" onchange="this.form.submit()" style="max-width:260px">
    @forelse($files as $f)<option value="{{ $f }}" @selected($f === $current)>{{ $f }}</option>@empty<option>Belum ada file log error</option>@endforelse
  </select>
  <span class="muted">{{ count($entries) }} entri terakhir (terbaru di atas)</span>
</form>
@forelse($entries as $e)
  <div class="card" style="margin-bottom:10px">
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <span class="pill {{ in_array($e['level'], ['ERROR','CRITICAL','ALERT','EMERGENCY']) ? 'p-suspended' : 'p-expired' }}">{{ $e['level'] }}</span>
      <b>{{ $e['time'] }}</b>
      @if(! empty($e['ctx']['clinic']))<code>/{{ $e['ctx']['clinic'] }}</code>@endif
      @if(! empty($e['ctx']['user_id']))<span class="muted">user #{{ $e['ctx']['user_id'] }} ({{ $e['ctx']['role'] ?? '?' }})</span>@endif
    </div>
    <div style="margin:8px 0 4px;font-weight:600;word-break:break-word">{{ $e['message'] }}</div>
    <div class="muted" style="font-size:12px;word-break:break-all">{{ $e['ctx']['method'] ?? '' }} {{ $e['ctx']['url'] ?? '' }}</div>
    @if($e['exception'] || $e['trace'])
      <details style="margin-top:8px"><summary style="cursor:pointer;color:var(--pink);font-weight:600;font-size:12px">Detail & stack trace</summary>
        <pre style="white-space:pre-wrap;word-break:break-word;font-size:11px;background:#fff8fa;padding:10px;border-radius:10px;max-height:320px;overflow:auto">{{ $e['exception'] }}{{ "\n" }}{{ $e['trace'] }}</pre>
      </details>
    @endif
  </div>
@empty
  <div class="card muted">Tidak ada error tercatat. 🎉</div>
@endforelse
@endsection
