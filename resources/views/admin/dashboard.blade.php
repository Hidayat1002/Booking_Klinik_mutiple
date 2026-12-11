@extends('layouts.app')
@section('title', 'Dashboard — ' . config('clinic.brand'))
@section('content')
@php
  $me = auth()->user();
  $hour = now()->hour;
  $sapa = $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));
  $time = fn($t) => str_replace(':', '.', substr((string) $t, 0, 5));
  $when = function ($b) use ($today, $time) {
      $d = $b->booking_date;
      $label = $d->isSameDay($today) ? 'Hari ini' : ($d->isSameDay($today->copy()->addDay()) ? 'Besok' : $d->copy()->locale('id')->translatedFormat('D, j M'));
      return $label . ' · ' . $time($b->booking_time);
  };
  $ini = fn($name) => mb_strtoupper(mb_substr(trim((string) $name), 0, 1)) ?: '?';

  $card = 'background:#fff;border:1px solid #F3D9E4;border-radius:20px;box-shadow:0 1px 2px rgba(120,30,70,.04),0 8px 24px rgba(120,30,70,.05);padding:22px';
  $badge = 'display:inline-flex;align-items:center;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:700;white-space:nowrap;';
  $statusUi = [
      'pending'    => ['Menunggu jawaban', 'background:#FFF1CC;color:#7A4E00'],
      'confirmed'  => ['Dikonfirmasi', 'background:#E4EFFC;color:#164E8A'],
      'checked_in' => ['Sedang dilayani', 'background:#D9ECFF;color:#0F4C8A'],
      'done'       => ['Selesai', 'background:#E3F5EC;color:#13684A'],
      'no_show'    => ['Tidak datang', 'background:#FDE7E5;color:#9E1F18'],
      'cancelled'  => ['Dibatalkan', 'background:#EFECEF;color:#4F4A54'],
  ];
  $ic = fn($bg, $fg) => "width:46px;height:46px;border-radius:14px;display:flex;align-items:center;justify-content:center;flex:none;background:$bg;color:$fg";
  $kpis = [
      ['Pasien hari ini', $stats['today'], 'M16 8a4 4 0 1 0-8 0 4 4 0 0 0 8 0zM4 21a8 8 0 0 1 16 0', $ic('#FCE7F0', '#B72B68')],
      ['Menunggu jawaban', $pending->count(), 'M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z', $ic('#FFF1CC', '#7A4E00')],
      ['Sedang dilayani', $todayStats['serving'], 'M4 12h4l2-6 4 12 2-6h4', $ic('#E4EFFC', '#164E8A')],
      ['Selesai hari ini', $todayStats['done'], 'M5 12.5l4.5 4.5L19 7.5', $ic('#E3F5EC', '#13684A')],
  ];
  $maxBar = max(1, collect($chart6)->max('value'));
  $totalBar = collect($chart6)->sum('value');
  $reasons = ['Jadwal penuh', 'Bidan berhalangan', 'Klinik tutup pada waktu itu', 'Layanan belum tersedia'];
  $pendingShown = $pending->take(5);
@endphp

<div style="display:flex;flex-direction:column;gap:24px">

  {{-- Judul --}}
  <header style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px">
    <div>
      <h1 style="margin:0;font-size:28px;line-height:1.2;font-weight:800;letter-spacing:-0.5px">Selamat {{ $sapa }}, {{ $me->name }}</h1>
      <div style="margin-top:4px;color:#6F5A64;font-size:15px">{{ $today->copy()->locale('id')->translatedFormat('l, j F Y') }}</div>
    </div>
    @if(Route::has('admin.walkin.create'))
    <a href="{{ route('admin.walkin.create') }}" style="display:inline-flex;align-items:center;gap:8px;height:48px;padding:0 22px;border-radius:14px;background:#B72B68;color:#fff;font-weight:700;font-size:15px;box-shadow:0 6px 16px rgba(183,43,104,.28)">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
      Daftarkan pasien langsung
    </a>
    @endif
  </header>

  {{-- Perlu tindakan --}}
  <section aria-labelledby="tindakan" style="{{ $card }};display:flex;flex-direction:column;gap:14px">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px">
      <div style="display:flex;align-items:center;gap:10px">
        <h2 id="tindakan" style="margin:0;font-size:18px;font-weight:800">Perlu tindakan Anda</h2>
        @if($pending->count())<span style="min-width:26px;height:26px;padding:0 8px;box-sizing:border-box;border-radius:999px;background:#F5B731;color:#3D2A00;font-size:13px;font-weight:800;display:inline-flex;align-items:center;justify-content:center">{{ $pending->count() }}</span>@endif
      </div>
      <a href="{{ route('admin.bookings') }}" style="color:#A3254F;font-weight:700;font-size:14px">Lihat semua booking →</a>
    </div>

    @if($pending->isEmpty())
      <div style="padding:18px;border-radius:16px;background:#EAF7F0;border:1px solid #BFE3D1;color:#163F2F;font-size:14.5px"><strong>Semua booking sudah dijawab.</strong> Tidak ada pasien yang sedang menunggu jawaban.</div>
    @else
      <div style="color:#6F5A64;font-size:14px">Pasien menunggu jawaban. Setujui jika jadwal bisa dilayani, atau tolak dengan alasan.</div>
      @foreach($pendingShown as $b)
      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px 18px;padding:16px;border:1px solid #F3D9E4;border-radius:16px;background:#FFFBFC">
        <div style="width:46px;height:46px;border-radius:50%;background:#FCE7F0;color:#B72B68;font-weight:800;font-size:18px;display:flex;align-items:center;justify-content:center">{{ $ini($b->user->name) }}</div>
        <div style="flex:1 1 200px;min-width:0">
          <div style="font-weight:700;font-size:16px">{{ $b->user->name }}</div>
          <div style="color:#6F5A64;font-size:14px">{{ $b->service->name }} · {{ $b->practitioner->full_name }}</div>
        </div>
        <div style="flex:0 1 170px">
          <div style="font-weight:700;font-size:15px">{{ $when($b) }}</div>
          <div style="color:#6F5A64;font-size:13px">Kode {{ $b->code }}</div>
        </div>
        <div style="display:flex;gap:10px">
          <form action="{{ route('admin.bookings.confirm', $b) }}" method="POST">@csrf
            <button type="submit" onclick="return confirm('Setujui booking ini? Pesan WhatsApp jadwal final akan dikirim otomatis ke pasien.')" style="height:44px;padding:0 22px;border:0;border-radius:12px;background:#B72B68;color:#fff;font-weight:700;font-size:14.5px;cursor:pointer">Setujui</button>
          </form>
          <button type="button" onclick="var p=document.getElementById('tolak-{{ $b->id }}');p.hidden=!p.hidden" aria-controls="tolak-{{ $b->id }}" style="height:44px;padding:0 20px;border:1.5px solid #E6B3C8;border-radius:12px;background:#fff;color:#A3254F;font-weight:700;font-size:14.5px;cursor:pointer">Tolak</button>
        </div>
        <div id="tolak-{{ $b->id }}" hidden style="width:100%">
          <form action="{{ route('admin.bookings.reject', $b) }}" method="POST" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding-top:4px">@csrf
            <span style="font-size:13.5px;font-weight:700;color:#4A3540">Pilih alasan (dikirim ke catatan booking):</span>
            @foreach($reasons as $r)
              <button type="submit" name="reason" value="{{ $r }}" onclick="return confirm('Tolak booking ini dengan alasan: {{ $r }}?')" style="height:40px;padding:0 16px;border:1.5px solid #E6CBD8;border-radius:999px;background:#fff;color:#4A3540;font-weight:700;font-size:14px;cursor:pointer">{{ $r }}</button>
            @endforeach
          </form>
        </div>
      </div>
      @endforeach
      @if($pending->count() > $pendingShown->count())
        <a href="{{ route('admin.bookings') }}" style="color:#A3254F;font-weight:700;font-size:14px">+ {{ $pending->count() - $pendingShown->count() }} booking lain menunggu jawaban →</a>
      @endif
    @endif
  </section>

  {{-- Ringkasan --}}
  <section aria-label="Ringkasan hari ini" style="display:flex;flex-wrap:wrap;gap:16px">
    @foreach($kpis as [$label, $value, $d, $iconStyle])
    <div style="flex:1 1 190px;background:#fff;border:1px solid #F3D9E4;border-radius:20px;padding:18px 20px;display:flex;align-items:center;gap:14px;box-shadow:0 1px 2px rgba(120,30,70,.04)">
      <div style="{{ $iconStyle }}"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $d }}"/></svg></div>
      <div>
        <div style="font-size:28px;font-weight:800;line-height:1.1">{{ $value }}</div>
        <div style="color:#6F5A64;font-size:13.5px;font-weight:600">{{ $label }}</div>
      </div>
    </div>
    @endforeach
  </section>

  <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">

    <div style="flex:3 1 420px;min-width:0;display:flex;flex-direction:column;gap:24px">

      {{-- Jadwal pasien hari ini --}}
      <section aria-labelledby="hariini" style="{{ $card }}">
        <div style="display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:6px">
          <h2 id="hariini" style="margin:0 0 4px;font-size:18px;font-weight:800">Jadwal pasien hari ini</h2>
          <a href="{{ route('admin.bookings', ['tab' => 'all', 'date' => $today->toDateString()]) }}" style="color:#A3254F;font-weight:700;font-size:13.5px">Kelola →</a>
        </div>
        <div style="color:#6F5A64;font-size:14px;margin-bottom:14px">Urut berdasarkan jam kunjungan</div>
        @forelse($todaySchedule as $b)
          @php [$sLabel, $sStyle] = $statusUi[$b->status] ?? [$b->status_label, 'background:#EFECEF;color:#4F4A54']; @endphp
          <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding:14px 0;border-top:1px solid #F6E4EC">
            <div style="width:64px;font-weight:800;font-size:17px;color:#B72B68">{{ $time($b->booking_time) }}</div>
            <div style="flex:1 1 180px;min-width:0">
              <div style="font-weight:700">{{ $b->user->name }}</div>
              <div style="color:#6F5A64;font-size:14px">{{ $b->service->name }} · {{ $b->practitioner->full_name }}</div>
            </div>
            <span style="{{ $badge }}{{ $sStyle }}">{{ $sLabel }}</span>
          </div>
        @empty
          <div style="padding:16px 0;border-top:1px solid #F6E4EC;color:#6F5A64;font-size:14.5px">Belum ada pasien terjadwal hari ini.</div>
        @endforelse
      </section>

      {{-- Grafik 6 bulan --}}
      <section aria-labelledby="grafik" style="{{ $card }}">
        <div style="display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:6px;margin-bottom:18px">
          <h2 id="grafik" style="margin:0;font-size:18px;font-weight:800">Booking 6 bulan terakhir</h2>
          <div style="color:#6F5A64;font-size:13.5px">Total {{ $totalBar }} booking · tanpa yang dibatalkan</div>
        </div>
        <div style="display:flex;align-items:flex-end;gap:14px;height:190px;border-bottom:1.5px solid #F0D3E0;padding:0 4px">
          @foreach($chart6 as $c)
          <div style="flex:1 1 0;min-width:0;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:6px">
            <div style="font-size:13px;font-weight:700;color:#4A3540">{{ $c['value'] }}</div>
            <div style="width:100%;max-width:56px;border-radius:10px 10px 4px 4px;height:{{ $c['value'] === 0 ? 3 : round($c['value'] / $maxBar * 140) }}px;background:{{ $c['current'] ? '#B72B68' : '#E9A9C3' }}"></div>
          </div>
          @endforeach
        </div>
        <div style="display:flex;gap:14px;padding:8px 4px 0">
          @foreach($chart6 as $c)
            <div style="flex:1 1 0;text-align:center;font-size:13px;color:#6F5A64;font-weight:600">{{ $c['label'] }}</div>
          @endforeach
        </div>
      </section>
    </div>

    <div style="flex:2 1 300px;min-width:0;display:flex;flex-direction:column;gap:24px">

      {{-- Pengingat WhatsApp --}}
      @if($waActive)
      <section aria-labelledby="wa" style="background:#EAF7F0;border:1px solid #BFE3D1;border-radius:20px;padding:22px;display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;align-items:center;gap:10px">
          <div style="width:40px;height:40px;border-radius:12px;background:#CFEBDD;color:#13684A;display:flex;align-items:center;justify-content:center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4"/></svg></div>
          <h2 id="wa" style="margin:0;font-size:17px;font-weight:800">Pengingat WhatsApp</h2>
        </div>
        <span style="align-self:flex-start;padding:4px 12px;border-radius:999px;background:#CFEBDD;color:#13684A;font-size:12.5px;font-weight:800">Aktif</span>
        <div style="font-size:14.5px;color:#163F2F">Konfirmasi dan pengingat H-1 terkirim otomatis ke pasien lewat WhatsApp.</div>
        <a href="{{ route('admin.reminders.index') }}" style="display:inline-flex;align-items:center;justify-content:center;height:44px;padding:0 18px;border-radius:12px;background:#fff;border:1.5px solid #9FD4BB;color:#13684A;font-weight:700;font-size:14.5px">Lihat riwayat pengiriman</a>
      </section>
      @else
      <section aria-labelledby="wa" style="background:#FFF8E6;border:1px solid #F3DDA0;border-radius:20px;padding:22px;display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;align-items:center;gap:10px">
          <div style="width:40px;height:40px;border-radius:12px;background:#FDE7A6;color:#7A4E00;display:flex;align-items:center;justify-content:center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4"/></svg></div>
          <h2 id="wa" style="margin:0;font-size:17px;font-weight:800">Pengingat WhatsApp</h2>
        </div>
        <span style="align-self:flex-start;padding:4px 12px;border-radius:999px;background:#FDE7A6;color:#6B4300;font-size:12.5px;font-weight:800">Belum aktif</span>
        <div style="font-size:14.5px;color:#4A3540">Pesan pengingat H-1 sudah siap, tetapi belum terkirim otomatis ke pasien. Hubungkan nomor WhatsApp klinik untuk mengaktifkannya.</div>
        <a href="{{ route('admin.reminders.index') }}" style="display:inline-flex;align-items:center;justify-content:center;height:44px;padding:0 18px;border-radius:12px;background:#fff;border:1.5px solid #E5C46A;color:#6B4300;font-weight:700;font-size:14.5px">Atur pengingat</a>
      </section>
      @endif

      {{-- Bidan yang praktik hari ini --}}
      <section aria-labelledby="bidan" style="{{ $card }}">
        <h2 id="bidan" style="margin:0 0 14px;font-size:17px;font-weight:800">Bidan yang praktik hari ini</h2>
        @forelse($schedules as $sch)
        <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;background:#EAF7F0;{{ ! $loop->first ? 'margin-top:10px' : '' }}">
          <div style="width:40px;height:40px;border-radius:50%;background:#2F7D5B;color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center">{{ $ini($sch->practitioner->name) }}</div>
          <div style="flex:1;min-width:0">
            <div style="font-weight:700">{{ $sch->practitioner->full_name }}</div>
            <div style="font-size:13.5px;color:#3E5E50">{{ $time($sch->start_time) }} – {{ $time($sch->end_time) }}</div>
          </div>
          <span style="padding:3px 10px;border-radius:999px;background:#CFEBDD;color:#13684A;font-size:12px;font-weight:800">Praktik</span>
        </div>
        @empty
          <div style="padding:12px 14px;border-radius:14px;background:#F8EEF2;color:#6F5A64;font-size:14.5px">Tidak ada bidan yang praktik hari ini.</div>
        @endforelse
        @foreach($otherPractice as $o)
          <div style="margin-top:{{ $loop->first ? 12 : 4 }}px;font-size:13.5px;color:#6F5A64">{{ $o['name'] }} praktik hari {{ $o['days'] }}.</div>
        @endforeach
      </section>
    </div>

  </div>
</div>
@endsection
