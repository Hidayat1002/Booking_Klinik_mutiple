@extends('platform.layout')
@section('title', 'Akun ' . $clinic->name)
@section('heading', 'Akun ' . $clinic->name)
@section('subheading', 'Kelola admin, petugas, bidan, dan pasien klinik ini.')
@section('content')
@php $p = fn($extra = []) => ['kid' => $clinic->id, 'kelompok' => $group] + $extra; @endphp
<div class="tools">
  <a class="btn ghost sm" href="{{ route('platform.clinics.open', $clinic->id) }}">← Pilih peran</a>
  @foreach($groups as $key => $g)
    <a class="btn sm {{ $key === $group ? 'dark' : 'ghost' }}" href="{{ route('platform.users.index', ['kid' => $clinic->id, 'kelompok' => $key]) }}">{{ $g['label'] }} ({{ $counts[$key] }})</a>
  @endforeach
</div>
@if($errors->any())<div class="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form method="GET" class="tools">
  <input type="hidden" name="kelompok" value="{{ $group }}">
  <input name="q" value="{{ $q }}" placeholder="Cari nama / email / HP" aria-label="Cari akun" style="max-width:280px">
  <button class="btn ghost">Cari</button>
  <a class="btn ghost" href="{{ route('platform.users.index', $p($trashed ? [] : ['tab' => 'trashed'])) }}">{{ $trashed ? 'Lihat yang aktif' : 'Lihat yang dihapus' }}</a>
  <a class="btn" style="margin-left:auto" href="{{ route('platform.users.create', $p()) }}">+ Tambah {{ $groups[$group]['noun'] }}</a>
</form>
<div class="card" style="padding:0"><div class="tw"><table>
  <tr><th>Nama</th><th>Kontak</th><th>Peran</th><th class="right">Aksi</th></tr>
  @forelse($users as $u)
    <tr>
      <td><b>{{ $u->name }}</b>@if($u->is_blacklisted)<small style="color:var(--red)">Blacklist: {{ $u->blacklist_reason }}</small>@endif</td>
      <td>{{ $u->email ?: '—' }}<small>{{ $u->phone }}</small></td>
      <td>{{ $u->role_label }}</td>
      <td class="right"><div class="tools" style="justify-content:flex-end">
        @if($trashed)
          <form method="POST" action="{{ route('platform.users.restore', ['kid' => $clinic->id, 'uid' => $u->id, 'kelompok' => $group]) }}">@csrf<button class="btn sm">Pulihkan</button></form>
        @else
          <a class="btn ghost sm" href="{{ route('platform.users.edit', $p(['user' => $u->id])) }}">Edit</a>
          @if($group === 'pasien' && $u->is_blacklisted)
            <form method="POST" action="{{ route('platform.users.unblacklist', $p(['user' => $u->id])) }}">@csrf<button class="btn ghost sm">Buka blacklist</button></form>
          @elseif($group === 'pasien')
            <form method="POST" action="{{ route('platform.users.blacklist', $p(['user' => $u->id])) }}" onsubmit="var a=prompt('Alasan blacklist:');if(!a)return false;this.reason.value=a">@csrf<input type="hidden" name="reason"><button class="btn ghost sm">Blacklist</button></form>
          @endif
          <form method="POST" action="{{ route('platform.users.destroy', $p(['user' => $u->id])) }}" onsubmit="return confirm(@js('Hapus akun ' . $u->name . '? Booking aktif pasien akan dibatalkan.'))">@csrf @method('DELETE')<button class="btn sm danger">Hapus</button></form>
        @endif
      </div></td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted">{{ $trashed ? 'Tidak ada akun yang dihapus.' : 'Belum ada akun di kelompok ini.' }}</td></tr>
  @endforelse
</table></div></div>
@if($users->hasPages())
<div class="tools">
  @if($users->previousPageUrl())<a class="btn ghost sm" href="{{ $users->previousPageUrl() }}">Sebelumnya</a>@endif
  <span class="muted">Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }}</span>
  @if($users->nextPageUrl())<a class="btn ghost sm" href="{{ $users->nextPageUrl() }}">Berikutnya</a>@endif
</div>
@endif
@endsection
