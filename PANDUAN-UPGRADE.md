# TemuBunda Multi-Klinik — Panduan Upgrade

Satu aplikasi, satu database, banyak klinik. Alamat: `temubunda.id/{slug-klinik}`.
Super Admin (kita, pemilik platform) ada di `temubunda.id/platform`.

## 1. Pasang file
Salin isi zip ini ke root project Laravel (timpa file yang sama). Hanya file yang berubah/baru yang ada di sini.

## 2. BACKUP dulu (wajib)
    mysqldump -u root -p klinik > backup_klinik_sebelum_multiklinik.sql

## 3. Atur slug klinik pilot SEBELUM migrate (.env)
    CLINIC_NAME="Klinik Bunda Sehat"
    CLINIC_SLUG=klinik-bunda-sehat
Kalau tidak diisi, slug otomatis dari CLINIC_NAME. Bisa diubah nanti lewat dashboard platform, tapi link lama jadi putus.

## 4. Migrasi
    php artisan migrate
Yang terjadi: tabel `plans`, `clinics`, `subscriptions` dibuat; semua tabel data ditambah kolom `clinic_id`;
data lama otomatis jadi milik klinik #1 (paket Professional, tanpa batas waktu); unique email/HP/NIK jadi per klinik.
Nama database TIDAK perlu diganti (DB_DATABASE=klinik tetap jalan; rename hanya kosmetik).

## 5. Buat akun Super Admin
    php artisan platform:create-admin email-kamu@domain.com
Login di `/platform/masuk`.
(Opsional, untuk demo/pitch: `php artisan db:seed --class=PlatformDemoSeeder` mengisi 4 klinik contoh + riwayat pembayaran. JANGAN dijalankan di database produksi.)

## 6. Cek
- `/{slug}` → aplikasi klinik seperti biasa (login lama tetap bisa)
- `/platform` → dashboard

## Menambah klinik baru
Dashboard → Manajemen Klinik → Tambah Klinik (isi data, pilih paket, buat akun Owner). Selesai — tanpa coding & tanpa database baru.
Pembayaran: Tagihan & Pembayaran → Catat lunas → masa aktif otomatis bertambah. Lewat masa aktif / ditangguhkan = halaman klinik tertutup.

## Catatan penting
- Google Login: callback tetap SATU alamat (`/auth/google/callback`); klinik asal disimpan di sesi. Tidak perlu mendaftarkan URI baru per klinik.
- Token Fonnte (WhatsApp) di `.env` masih SATU untuk semua klinik (nomor pengirim sama). Per-klinik = pengembangan berikutnya.
- Paket (Basic/Pro/Enterprise) memengaruhi: batas jumlah bidan & pengingat WhatsApp. Harga di migrasi hanya contoh — ubah di menu Paket.
- Halaman `/` menampilkan daftar klinik aktif. Kalau tidak mau publik, hapus blok `@if($clinics->isNotEmpty())` di `resources/views/platform/landing.blade.php`.
- Jangan unggah `.env` (berisi token Fonnte, dll) ke chat/repo publik.
- Jalankan tes: `php artisan test` (94 tes, termasuk isolasi data antar klinik).

## Log & cara melacak bug
- Semua error tercatat di `storage/logs/errors-YYYY-MM-DD.log` (hanya level error, 30 hari). Log lengkap: `laravel-YYYY-MM-DD.log`.
- Tiap baris memuat: `clinic`, `user_id`, `role`, `method`, `url`, `ip`. Jadi langsung tahu bug terjadi di klinik mana, oleh siapa, di URL apa.
- Super Admin bisa membacanya di menu **Log Sistem** (`/platform/log`), lengkap dengan stack trace.
- Pantau live dari terminal: `php artisan pail` (Laravel 12) atau `Get-Content storage\logs\errors-*.log -Wait -Tail 30` (PowerShell).
- Kalau `.env` Mas punya `LOG_STACK=single`, ganti jadi `LOG_STACK=daily,errors`.
- Tes memakai slug `klinik-demo` (dipatok di phpunit.xml), jadi tidak terpengaruh `CLINIC_SLUG` di `.env`.

## Menambah klinik baru (contoh: klinik ke-2, buka 08.00-20.00, libur Minggu)
1. `php artisan migrate` (ada migrasi baru: kolom hari libur mingguan).
2. Login `/platform/masuk` -> Manajemen Klinik -> **+ Tambah Klinik**.
3. Isi nama, slug (mis. `klinik-anak-sehat`), paket, status, jam buka 08:00 / tutup 20:00, centang **Minggu** di "Hari libur mingguan", lalu data akun Owner.
4. Owner login di `/{slug}/masuk`, lalu mengisi sendiri: Layanan, Petugas/Bidan, Jadwal Pelayanan (klinik baru masih kosong).
Klinik pertama: buka 08:00-21:00 tiap hari = pengaturan bawaan (tidak ada hari libur dicentang).

## NIK untuk semua akun
- **Pasien:** NIK 16 digit (sesuai KK/KTP) + tanggal lahir + alamat. Disimpan terenkripsi.
- **Owner / Petugas / Bidan:** **NIK Karyawan** (nomor induk pegawai, 3-30 karakter, huruf/angka/titik/strip/garis miring, mis. `KLN-001`). Otomatis huruf besar, unik per klinik.
- Akun petugas lama yang belum punya NIK Karyawan akan diarahkan ke halaman "Lengkapi data diri" saat login berikutnya (sekali saja).
- Form Tambah Klinik di platform kini meminta NIK Karyawan Owner.
- Super Admin platform dikecualikan.
- Jalankan `php artisan migrate` (2 migrasi baru: hari libur mingguan & NIK Karyawan).

## Tambah klinik CEPAT (versi terbaru)
Platform -> Manajemen Klinik -> + Tambah Klinik. **Cukup isi nama klinik.** Otomatis:
slug dari nama (bentrok -> -2, -3), paket termurah, status Uji coba 14 hari, jam 08:00-21:00, tanpa hari libur, aturan pengingat bawaan.
Klinik langsung tampil di halaman depan (`/`). Pengaturan lain ada di "Pengaturan lanjutan" atau Edit.
Akun Owner opsional: isi email + nama, sandi dibuatkan dan ditampilkan sekali; HP & NIK Karyawan dilengkapi owner saat login pertama.
