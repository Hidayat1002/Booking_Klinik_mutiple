# Panduan Update Fitur — TemuBunda (Laravel)

Hasil uji: **77 tes lulus** (57 lama + 20 baru di `tests/Feature/ClinicUpdateTest.php`).

## Cara pasang
1. Ekstrak `klinik-update-fitur.zip` ke folder project (pilih *Replace*).
2. Jalankan:
   ```
   php artisan migrate
   php artisan config:clear
   php artisan view:clear
   ```
   (`public/build` sudah berisi CSS terbaru. Kalau pakai `npm run dev`, tidak perlu build ulang.)
3. Opsional di `.env`: `CLINIC_OPEN=08:00` dan `CLINIC_CLOSE=21:00` (bawaan sudah 08:00–21:00).
   `CLINIC_LEADER` tidak lagi dipakai kecuali belum ada akun Owner.

## Yang berubah (sesuai update_fitur.txt)
| # | Permintaan | Hasil |
|---|---|---|
| 1 | Jam kerja 08.00–21.00 WIB | Jam praktik bidan wajib di dalam rentang ini (tambah & edit), slot booking di luar jam kerja tidak muncul, jam kerja tampil di beranda/landing & dashboard pasien, grafik harian mengikuti jam kerja. |
| 2 | Layanan di dashboard pasien | Bagian **Layanan klinik** (nama, deskripsi, durasi, harga); klik layanan langsung ke pilih jadwal. |
| 3 | Blacklist / unblacklist | Menu Pasien (Owner & Petugas): tombol **Blacklist** (alasan wajib) / **Buka blacklist**, tab ⛔ Blacklist, badge di daftar booking. Pasien blacklist tidak bisa booking baru (tetap bisa login & lihat riwayat). Booking aktif yang sudah ada TIDAK dibatalkan otomatis; petugas diberi peringatan. |
| 4 | Status pengingat & notifikasi gagal | Tabel baru `notification_logs` mencatat tiap kirim WA. Di daftar booking: ✅ terkirim / ⏳ belum dikirim / ❌ gagal. Banner merah di semua halaman Owner & Petugas + daftar **Notifikasi gagal terkirim** di menu Pengingat dengan tombol **Kirim ulang**. Hilang otomatis setelah berhasil terkirim. |
| 5 | Pelayanan hari ini | Dashboard: hitungan Menunggu / Sedang dilayani / Selesai / Tidak datang + daftar semua pasien yang booking hari ini. Status baru **Tidak datang** (tombol di baris booking, bisa dibatalkan kalau salah tandai). Status "Check-in" kini berlabel **Sedang dilayani**. |
| 6 | Laporan | Kartu **Dilayani (Selesai)** & **Tidak datang** di Laporan; baris yang sama di Rekap Pelayanan. Yang tidak datang tidak masuk pendapatan. |
| 7 | Cetak laporan | Laporan & Rekap otomatis memuat **Pemilik / Bidan** (akun Owner; pakai gelar+nama bidan bila akun terhubung ke data bidan) dan **Dicetak oleh** (nama + peran + waktu). |

## Catatan
- Pengingat yang dikirim sebelum update ikut dibawa ke `notification_logs` oleh migration.
- `phpunit.xml` kini mengunci `CLINIC_NAME` dan mematikan Fonnte saat tes (sebelumnya 1 tes gagal karena membaca `.env` lokal).
- Peringatan notifikasi gagal hanya menghitung booking aktif (menunggu/dikonfirmasi) yang belum lewat.
