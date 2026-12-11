# Alur Baru: Super Admin -> Klinik -> Peran

1. `/` -> otomatis ke `/platform/masuk` (atau dashboard bila Super Admin sudah masuk). Daftar klinik tidak lagi tampil ke publik.
2. Super Admin login -> **Dashboard "Klinik pelanggan"** (daftar semua klinik, ringkasan, tindak lanjut).
3. Klik **Buka klinik →** pada klinik pilihan -> **Portal klinik** `/{slug}/portal`.
4. Di portal pilih pintu masuk: **Admin klinik**, **Petugas atau bidan**, atau **Pasien** -> `/{slug}/masuk?sebagai=...`.
   Akun dicocokkan dengan pintu yang dipilih (mis. akun pasien tidak bisa masuk lewat pintu Admin).
5. Setelah login, tiap peran masuk ke beranda masing-masing dengan menu sidebar.

Catatan:
- Login klinik menggantikan sesi Super Admin di browser yang sama. Untuk kembali ke platform: keluar, lalu `/platform/masuk`. Tombol "Kembali ke Admin Platform" di portal hanya berfungsi bila sesi Super Admin masih ada (belum login sebagai peran klinik).
- Pasien tetap bisa membuka langsung `/{slug}` (beranda klinik) atau `/{slug}/portal`.
- Klinik berstatus Ditangguhkan/Menunggu bayar tetap ditolak (halaman "tidak aktif"), termasuk saat dibuka dari platform.
- Setelah menimpa file: hapus file CSS lama di `public/build/assets` (app-1Bh9XCaL.css, app-BBPKZNBM.css, app-CMmvlKBM.css). Yang dipakai sekarang `app-BASTAf0U.css` (lihat manifest.json).
- Jalankan `php artisan view:clear` dan `php artisan test` setelah memasang.

## Dashboard Petugas (desain "Main")
- `resources/views/admin/dashboard.blade.php` ditulis ulang: Perlu tindakan Anda (Setujui / Tolak dengan alasan), ringkasan hari ini,
  Jadwal pasien hari ini, Booking 6 bulan terakhir, Pengingat WhatsApp, Bidan yang praktik hari ini.
- Perubahan perilaku: booking menunggu kini bisa disetujui atau ditolak langsung dari dashboard (sebelumnya hanya di menu Booking).
- Tombol "Daftarkan pasien langsung" muncul otomatis begitu route `admin.walkin.create` dibuat (fiturnya belum ada di kode).
- Grafik dan filter harian/mingguan/bulanan lama tidak lagi di dashboard; datanya tetap ada di menu Laporan.
