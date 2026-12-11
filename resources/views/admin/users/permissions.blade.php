@extends('layouts.app')
@section('width', 'max-w-4xl')
@section('content')
@php
// ✔ = boleh, — = tidak. Aturan ini dijaga di routes/web.php (middleware role) dan dites otomatis.
$matrix = [
  'Booking' => [
    ['Ajukan booking & lihat jadwal sendiri', 1, 0, 0, 0],
    ['Lihat daftar booking', 0, 1, 1, 1, 'Bidan: hanya pasiennya sendiri'],
    ['Setujui / tolak booking', 0, 1, 1, 1, 'Bidan: hanya pasiennya sendiri'],
    ['Check-in & tandai selesai', 0, 1, 1, 1, 'Bidan: hanya pasiennya sendiri'],
    ['Edit / hapus booking, kirim WA manual', 0, 1, 1, 0],
  ],
  'Dashboard' => [
    ['Dashboard Bidan', 0, 0, 0, 1],
    ['Dashboard klinik (statistik semua bidan)', 0, 1, 1, 0],
    ['Lihat jadwal bidan harian', 1, 1, 1, 1, 'Pasien: tanpa data pasien lain'],
  ],
  'Data klinik' => [
    ['Data Layanan & harga', 0, 1, 1, 0],
    ['Jadwal Pelayanan (jam praktik, libur, pengumuman)', 0, 1, 1, 0],
    ['Pengingat WhatsApp', 0, 1, 1, 0],
    ['Kelola data pasien', 0, 1, 1, 0],
  ],
  'Laporan' => [
    ['Laporan & Rekap Pelayanan (termasuk pendapatan)', 0, 1, 1, 0],
  ],
  'Pengguna' => [
    ['Menu Petugas: tambah owner, petugas, bidan', 0, 0, 1, 0],
    ['Matriks hak akses ini', 0, 0, 1, 0],
  ],
];
$cols = ['Pasien', 'Petugas', 'Owner', 'Bidan'];
@endphp

<x-page-head title="Matriks hak akses" sub="Hak akses ditentukan oleh peran akun. Ubah peran lewat menu Petugas." :back="route('admin.users.index')" back-label="Petugas & Hak Akses" />

<div class="card mt-4 overflow-x-auto p-0">
  <table class="w-full min-w-[640px] text-sm">
    <thead>
      <tr class="border-b bg-neutral-50 text-left text-xs text-neutral-500">
        <th class="p-3">Fitur</th>
        @foreach($cols as $c)<th class="w-20 p-3 text-center">{{ $c }}</th>@endforeach
      </tr>
    </thead>
    @foreach($matrix as $group => $rows)
    <tbody class="divide-y">
      <tr><td colspan="5" class="bg-soft/60 px-3 py-1.5 text-xs font-bold text-brand">{{ $group }}</td></tr>
      @foreach($rows as $row)
      <tr>
        <td class="p-3">{{ $row[0] }}@if(isset($row[5]))<span class="block text-[11px] text-neutral-400">{{ $row[5] }}</span>@endif</td>
        @foreach([1, 2, 3, 4] as $i)
        <td class="p-3 text-center">{!! $row[$i] ? '<span class="font-bold text-leaf" title="Boleh">✔</span>' : '<span class="text-neutral-300" title="Tidak">—</span>' !!}</td>
        @endforeach
      </tr>
      @endforeach
    </tbody>
    @endforeach
  </table>
</div>

<div class="mt-4 rounded-xl border border-neutral-200 bg-white p-4 text-xs text-neutral-600">
  <p class="font-semibold text-neutral-800">Aturan keamanan</p>
  <ul class="mt-1 list-disc space-y-1 pl-4">
    <li>Minimal harus ada satu Owner aktif; Owner terakhir tidak bisa dihapus atau diturunkan perannya.</li>
    <li>Bidan yang masih punya booking aktif ke depan tidak bisa dihapus atau diganti perannya.</li>
    <li>Akun yang dihapus bisa dipulihkan dari tab Dihapus; riwayat booking dan laporan tidak ikut hilang.</li>
  </ul>
</div>
@endsection
