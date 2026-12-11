@extends('layouts.app')
@section('width', 'max-w-5xl')
@section('content')
@php $noun = $mode === 'users' ? 'petugas' : 'pasien'; @endphp

@php
    $headTitle = $mode === 'users' ? 'Petugas & Hak Akses' : 'Kelola pasien';
    $headSub = $mode === 'users'
        ? 'Owner, petugas, dan bidan klinik. Akun pasien ada di menu Pasien.'
        : $users->total() . ' ' . ($tab === 'trashed' ? 'akun dihapus' : ($tab === 'blacklist' ? 'pasien di-blacklist' : 'pasien aktif'));
@endphp
<x-page-head :title="$headTitle" :sub="$headSub">
    <a href="{{ route($base . '.create') }}" class="b-pri">+ Tambah {{ $mode === 'users' ? 'owner / petugas / bidan' : 'pasien' }}</a>
</x-page-head>

@if($errors->has('user') || $errors->has('role') || $errors->has('reason'))
<div class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">⚠️ {{ $errors->first('user') ?: ($errors->first('role') ?: $errors->first('reason')) }}</div>
@endif

<div class="flex flex-wrap gap-2">
    <a href="{{ route($base . '.index', ['tab' => 'active']) }}"
        class="chip {{ ! in_array($tab, ['trashed', 'blacklist']) ? 'chip-on' : '' }}">Aktif</a>
    @if($mode === 'patients')
    <a href="{{ route($base . '.index', ['tab' => 'blacklist']) }}"
        class="chip {{ $tab === 'blacklist' ? 'chip-on' : '' }}">⛔ Blacklist ({{ $blacklistCount }})</a>
    @endif
    <a href="{{ route($base . '.index', ['tab' => 'trashed']) }}"
        class="chip {{ $tab === 'trashed' ? 'chip-on' : '' }}">Dihapus ({{ $trashedCount }})</a>
    @if($mode === 'users')
    <a href="{{ route('admin.users.permissions') }}" class="chip ml-auto !border-leaf !text-leaf">🔐 Matriks hak akses</a>
    @endif
</div>

<form method="GET" class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label class="flex items-center gap-2 text-neutral-500">
        <select name="per_page" class="input !w-auto !py-1.5 !text-xs" onchange="this.form.submit()">
            @foreach([10, 25, 50, 100] as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach
        </select>
        entri per halaman
    </label>
    <div class="flex flex-wrap items-center gap-2">
        @if($mode === 'users')
        <select name="role" class="input !w-auto !py-1.5 !text-xs" onchange="this.form.submit()">
            <option value="">Semua peran</option>
            @foreach(\App\Models\User::STAFF_ROLES as $k)
            <option value="{{ $k }}" @selected(request('role')===$k)>{{ \App\Models\User::ROLE_LABELS[$k] }} ({{ $counts[$k] ?? 0 }})</option>
            @endforeach
        </select>
        @endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $mode === 'users' ? 'Cari nama / HP / email…' : 'Cari nama / HP / email / NIK…' }}" class="input !w-60 !py-1.5 !text-xs">
        <button class="rounded-lg bg-brand px-3 py-1.5 font-semibold text-white">Cari</button>
        @if(request('q') || request('role'))<a href="{{ route($base . '.index', ['tab' => $tab, 'per_page' => $perPage]) }}" class="px-1 py-1.5 text-neutral-500">Reset</a>@endif
    </div>
</form>

<div class="card mt-3 overflow-x-auto p-0">
    <table class="w-full min-w-[760px] text-sm">
        <thead>
            <tr class="border-b bg-neutral-50/60 text-left text-xs text-neutral-500">
                <th class="px-3 py-2.5 font-semibold">Nama</th>
                <th class="px-3 py-2.5 font-semibold">No HP</th>
                <th class="px-3 py-2.5 font-semibold">Email</th>
                @if($mode === 'users')
                <th class="px-3 py-2.5 font-semibold">Peran</th>
                <th class="px-3 py-2.5 font-semibold">Data bidan</th>
                @else
                <th class="px-3 py-2.5 font-semibold">NIK</th>
                <th class="px-3 py-2.5 font-semibold text-right">Booking</th>
                @endif
                <th class="px-3 py-2.5 font-semibold text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse($users as $u)
            <tr>
                <td class="px-3 py-2.5 font-medium">
                    {{ $u->name }}
                    @if($u->id === auth()->id()) <span class="text-xs font-normal text-neutral-400">(Anda)</span> @endif
                    @if($mode === 'patients' && $u->is_blacklisted)
                    <span class="badge badge-blacklist ml-1">⛔ Blacklist</span>
                    <span class="block text-[11px] font-normal text-neutral-500">
                        {{ $u->blacklist_reason }}
                        @if($u->blacklisted_at)· {{ $u->blacklisted_at->translatedFormat('j M Y') }}@endif
                        @if($u->blacklistedBy)· oleh {{ $u->blacklistedBy->name }}@endif
                    </span>
                    @endif
                </td>
                <td class="px-3 py-2.5">{{ $u->phone ?? '-' }}</td>
                <td class="px-3 py-2.5">{{ $u->email ?? '-' }}@if($mode === 'users')<div class="font-mono text-[10px] text-neutral-400">{{ $u->employee_id ?: 'NIK Karyawan belum diisi' }}</div>@endif</td>
                @if($mode === 'users')
                <td class="px-3 py-2.5"><span class="badge {{ $u->role === 'owner' ? '!bg-plum/10 !text-plum' : ($u->role === 'midwife' ? '!bg-leaf-soft !text-leaf' : '') }}">{{ $u->role_label }}</span></td>
                <td class="px-3 py-2.5 text-xs text-neutral-600">{{ $u->role === 'midwife' ? ($u->practitioner?->full_name ?? 'Belum terhubung') : '-' }}</td>
                @else
                <td class="px-3 py-2.5 font-mono text-xs">{{ $u->nik_masked }}@if($u->age !== null)<span class="block font-sans text-[11px] text-neutral-400">{{ $u->age }} th</span>@endif</td>
                <td class="px-3 py-2.5 text-right">{{ $u->bookings_count }}</td>
                @endif
                <td class="px-3 py-2.5">
                    <div class="flex justify-end gap-2">
                        @if($u->trashed())
                        <form method="POST" action="{{ route($base . '.restore', $u->id) }}">@csrf
                            <button class="rounded-md border px-2.5 py-1 text-xs">Pulihkan</button>
                        </form>
                        @else
                        @if($mode === 'patients')
                        @if($u->is_blacklisted)
                        <form method="POST" action="{{ route('admin.patients.unblacklist', $u) }}"
                            onsubmit="return confirm('Buka blacklist {{ addslashes($u->name) }}? Pasien bisa membuat booking lagi.')">@csrf
                            <button class="rounded-lg border border-emerald-300 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Buka blacklist</button>
                        </form>
                        @else
                        <details>
                            <summary class="cursor-pointer list-none rounded-lg border border-neutral-400 px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-100">Blacklist</summary>
                            <form method="POST" action="{{ route('admin.patients.blacklist', $u) }}"
                                class="mt-2 w-60 space-y-2 rounded-xl border bg-white p-3 text-left">@csrf
                                <label class="block text-[11px] font-semibold text-neutral-600" for="reason-{{ $u->id }}">Alasan blacklist</label>
                                <input id="reason-{{ $u->id }}" name="reason" required minlength="3" maxlength="150" placeholder="Mis. 3x tidak datang tanpa kabar" class="input !py-1.5 text-xs">
                                <button class="w-full rounded-lg bg-neutral-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-neutral-900"
                                    onclick="return confirm('Blacklist pasien ini? Pasien tidak bisa membuat booking baru.')">Blacklist pasien</button>
                            </form>
                        </details>
                        @endif
                        @endif
                        <a href="{{ route($base . '.edit', $u) }}" class="rounded-md border px-2.5 py-1 text-xs">Edit</a>
                        @if($u->id !== auth()->id())
                        <form method="POST" action="{{ route($base . '.destroy', $u) }}"
                            onsubmit="return confirm('Hapus akun ini? Akun bisa dipulihkan dari tab Dihapus.')">
                            @csrf @method('DELETE')
                            <button class="rounded-lg border border-red-300 px-3 py-1.5 text-xs text-red-600">Hapus</button>
                        </form>
                        @endif
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="p-4 text-neutral-500">Tidak ada data.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($users->hasPages())
<div class="mt-3 flex items-center justify-between text-xs">
    <span class="text-neutral-500">Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }}</span>
    <div class="flex gap-2">
        @if($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}" class="rounded-lg border bg-white px-3 py-1.5">‹ Sebelumnya</a>@endif
        @if($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}" class="rounded-lg border bg-white px-3 py-1.5">Berikutnya ›</a>@endif
    </div>
</div>
@endif
@endsection