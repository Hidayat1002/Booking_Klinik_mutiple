<?php

return [
    // Merek aplikasi (muncul di logo, WhatsApp, email)
    'brand'   => env('BRAND_NAME', 'TemuBunda'),
    'tagline' => 'Jadwal Teratur, Klinik Lebih Ringan.',

    // Data klinik untuk kop Rekap Pelayanan (isi di .env)
    'name'    => env('CLINIC_NAME', 'Klinik Bidan XXXX'),
    'address' => env('CLINIC_ADDRESS', ''),
    // Cadangan saja: nama pemilik/pimpinan di cetakan laporan diambil dari akun Owner.
    // Nilai ini hanya dipakai kalau belum ada akun Owner aktif.
    'leader'  => env('CLINIC_LEADER', ''),

    // Jam kerja klinik (WIB). Jam praktik bidan & slot booking tidak boleh keluar dari rentang ini.
    'open'    => env('CLINIC_OPEN', '08:00'),
    'close'   => env('CLINIC_CLOSE', '21:00'),
];
