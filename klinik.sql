-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 04 Nov 2026 pada 07.24
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `klinik`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `announcements`
--

CREATE TABLE `announcements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `body`, `published_at`, `user_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Perubahan jadwal USG', 'Selama bulan ini layanan USG dibuka pukul 13.00-16.00.', '2026-09-30 13:16:12', NULL, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `bookings`
--

CREATE TABLE `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `service_id` bigint(20) UNSIGNED NOT NULL,
  `practitioner_id` bigint(20) UNSIGNED NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `price` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `cancel_reason` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `previous_schedule` varchar(255) DEFAULT NULL,
  `reminder_sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `bookings`
--

INSERT INTO `bookings` (`id`, `code`, `user_id`, `service_id`, `practitioner_id`, `booking_date`, `booking_time`, `price`, `status`, `cancel_reason`, `note`, `previous_schedule`, `reminder_sent_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'BK-NG4PEQ', 1, 1, 1, '2026-10-03', '09:00:00', 75000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-01 02:08:48', '2026-10-01 09:17:36', '2026-10-01 09:17:36'),
(2, 'BK-QEFC77', 1, 2, 1, '2026-10-02', '00:15:00', 200000, 'confirmed', NULL, 'jadwal penuh', NULL, NULL, '2026-10-01 03:07:18', '2026-10-01 09:17:43', '2026-10-01 09:17:43'),
(6, 'BK-FNL2VW', 7, 1, 1, '2026-10-03', '09:00:00', 75000, 'confirmed', NULL, 'jadwal penuh', 'Jumat, 2 Oktober 2026 · 09:00 WIB · Bd. Sari', NULL, '2026-10-01 09:19:34', '2026-10-01 09:20:43', NULL),
(7, 'BK-D2W39I', 7, 2, 1, '2026-10-03', '08:00:00', 200000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-02 10:35:36', '2026-10-02 10:36:15', NULL),
(8, 'BK-A7ROWN', 8, 1, 1, '2026-10-06', '12:00:00', 75000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-06 03:42:06', '2026-10-06 03:42:45', NULL),
(9, 'BK-TAK1GM', 9, 1, 1, '2026-10-08', '09:00:00', 75000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-07 13:00:30', '2026-10-08 04:20:53', NULL),
(10, 'BK-T4SLS2', 10, 1, 1, '2026-10-08', '10:00:00', 75000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-08 02:02:52', '2026-10-08 02:03:34', NULL),
(11, 'BK-NKA3BJ', 10, 3, 1, '2026-10-08', '11:00:00', 50000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-08 02:13:29', '2026-10-08 02:13:48', NULL),
(12, 'BK-HVFX5W', 1, 3, 1, '2026-10-09', '09:00:00', 50000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-08 03:56:52', '2026-10-08 04:22:38', NULL),
(13, 'BK-BELGOK', 1, 3, 1, '2026-10-09', '11:00:00', 50000, 'cancelled', 'Lainnya — jadwal penuh', NULL, NULL, NULL, '2026-10-08 03:58:58', '2026-10-08 03:59:17', NULL),
(14, 'BK-5ZX2W9', 10, 2, 1, '2026-10-08', '14:00:00', 200000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-08 04:34:53', '2026-10-08 04:38:40', NULL),
(15, 'BK-4QZJYQ', 10, 2, 1, '2026-10-09', '10:00:00', 200000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-08 04:59:50', '2026-10-14 08:52:25', NULL),
(16, 'BK-AQE2II', 1, 1, 1, '2026-10-21', '15:00:00', 75000, 'cancelled', 'Ditolak klinik: Slot penuh', NULL, NULL, NULL, '2026-10-21 06:36:19', '2026-10-27 12:22:39', NULL),
(17, 'BK-PFM1UT', 11, 1, 1, '2026-10-28', '09:00:00', 75000, 'no_show', NULL, NULL, NULL, NULL, '2026-10-27 12:16:39', '2026-10-28 14:15:32', NULL),
(18, 'BK-CB1KQU', 1, 3, 1, '2026-10-30', '10:00:00', 50000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-27 12:31:56', '2026-10-27 12:36:06', NULL),
(19, 'BK-USFWEG', 7, 3, 1, '2026-10-30', '11:00:00', 50000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-29 03:48:35', '2026-10-29 03:55:24', NULL),
(20, 'BK-LEORNR', 1, 2, 1, '2026-11-02', '10:00:00', 200000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-29 03:49:19', '2026-10-29 03:56:03', NULL),
(21, 'BK-ZQPFTT', 1, 1, 1, '2026-10-30', '15:00:00', 75000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-29 03:52:40', '2026-10-29 03:55:58', NULL),
(22, 'BK-HCNITQ', 1, 1, 1, '2026-10-29', '12:00:00', 75000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-29 03:56:48', '2026-10-29 03:57:56', NULL),
(23, 'BK-V2F4YR', 7, 3, 1, '2026-10-29', '13:00:00', 50000, 'confirmed', NULL, NULL, NULL, NULL, '2026-10-29 03:57:10', '2026-10-29 03:58:01', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `clinic_closures`
--

CREATE TABLE `clinic_closures` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_10_01_000000_create_clinic_tables', 1),
(5, '2026_10_02_000000_google_login_columns', 1),
(6, '2026_10_01_093726_add_reminder_and_softdeletes_to_bookings_table', 2),
(7, '2026_10_03_000000_add_previous_schedule_to_bookings', 3),
(8, '2026_10_05_000000_add_soft_deletes_and_creator_to_clinic_tables', 4),
(9, '2026_10_08_000000_add_identity_columns_to_users', 5),
(10, '2026_10_08_000001_create_reminder_tables', 5),
(11, '2026_10_09_000000_add_owner_midwife_roles_and_booking_price', 6),
(12, '2026_10_28_000000_add_blacklist_to_users', 7),
(13, '2026_10_28_000001_create_notification_logs_table', 7);

-- --------------------------------------------------------

--
-- Struktur dari tabel `notification_logs`
--

CREATE TABLE `notification_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `kind` varchar(20) NOT NULL,
  `status` varchar(10) NOT NULL,
  `error` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `notification_logs`
--

INSERT INTO `notification_logs` (`id`, `booking_id`, `kind`, `status`, `error`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 19, 'created', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 7, '2026-10-29 03:48:36', '2026-10-29 03:48:36'),
(2, 20, 'created', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 1, '2026-10-29 03:49:20', '2026-10-29 03:49:20'),
(3, 21, 'created', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 1, '2026-10-29 03:52:40', '2026-10-29 03:52:40'),
(4, 19, 'confirmed', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 2, '2026-10-29 03:55:24', '2026-10-29 03:55:24'),
(5, 21, 'confirmed', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 2, '2026-10-29 03:55:59', '2026-10-29 03:55:59'),
(6, 20, 'confirmed', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 2, '2026-10-29 03:56:04', '2026-10-29 03:56:04'),
(7, 22, 'created', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 1, '2026-10-29 03:56:49', '2026-10-29 03:56:49'),
(8, 23, 'created', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 7, '2026-10-29 03:57:11', '2026-10-29 03:57:11'),
(9, 22, 'confirmed', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 2, '2026-10-29 03:57:57', '2026-10-29 03:57:57'),
(10, 23, 'confirmed', 'failed', 'Ditolak Fonnte: request invalid on disconnected device.', 2, '2026-10-29 03:58:01', '2026-10-29 03:58:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `practitioners`
--

CREATE TABLE `practitioners` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `practitioners`
--

INSERT INTO `practitioners` (`id`, `name`, `title`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Sari', 'Bd.', 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL),
(2, 'Ani', 'Bd.', 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `reminder_logs`
--

CREATE TABLE `reminder_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `reminder_rule_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(10) NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `reminder_rules`
--

CREATE TABLE `reminder_rules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `days_before` tinyint(3) UNSIGNED NOT NULL,
  `send_time` time NOT NULL,
  `message` text NOT NULL,
  `service_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `reminder_rules`
--

INSERT INTO `reminder_rules` (`id`, `name`, `days_before`, `send_time`, `message`, `service_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Pengingat H-3', 3, '09:00:00', 'Halo {nama} 👋\n\nPengingat jadwal kunjungan Bunda di {klinik} {hari}:\n\n📅 Tanggal   : {tanggal}\n🕘 Jam       : {jam} WIB\n👩‍⚕️ Bidan     : {bidan}\n🩺 Konsultasi: {layanan}\n🔖 Kode      : {kode}\n\nMohon hadir 10 menit lebih awal. Jika berhalangan, ubah/batalkan jadwal lewat aplikasi.', NULL, 1, '2026-10-08 01:47:12', '2026-10-08 01:47:12'),
(2, 'Pengingat H-1', 1, '09:00:00', 'Halo {nama} 👋\n\nPengingat jadwal kunjungan Bunda di {klinik} {hari}:\n\n📅 Tanggal   : {tanggal}\n🕘 Jam       : {jam} WIB\n👩‍⚕️ Bidan     : {bidan}\n🩺 Konsultasi: {layanan}\n🔖 Kode      : {kode}\n\nMohon hadir 10 menit lebih awal. Jika berhalangan, ubah/batalkan jadwal lewat aplikasi.', NULL, 1, '2026-10-08 01:47:12', '2026-10-08 01:47:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `schedules`
--

CREATE TABLE `schedules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `practitioner_id` bigint(20) UNSIGNED NOT NULL,
  `day_of_week` tinyint(3) UNSIGNED NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `slot_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 60,
  `quota_per_slot` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `schedules`
--

INSERT INTO `schedules` (`id`, `practitioner_id`, `day_of_week`, `start_time`, `end_time`, `slot_minutes`, `quota_per_slot`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, '08:00:00', '16:00:00', 60, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL),
(2, 1, 2, '08:00:00', '16:00:00', 60, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL),
(3, 1, 3, '08:00:00', '16:00:00', 60, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL),
(4, 1, 4, '08:00:00', '16:00:00', 60, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL),
(5, 1, 5, '08:00:00', '16:00:00', 60, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL),
(6, 1, 6, '08:00:00', '12:00:00', 60, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `services`
--

CREATE TABLE `services` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` int(10) UNSIGNED NOT NULL,
  `duration_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 15,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `price`, `duration_minutes`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Pemeriksaan kehamilan', 'Cek rutin kehamilan bersama bidan', 75000, 20, 1, '2026-09-30 13:16:12', '2026-10-08 02:02:00', NULL),
(2, 'USG kehamilan', 'Pemeriksaan USG bersama dokter rekan', 200000, 30, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL),
(3, 'Layanan KB', 'Konsultasi dan layanan kontrasepsi', 50000, 15, 1, '2026-09-30 13:16:12', '2026-09-30 13:16:12', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('gsL2YnJNysVMWvrn0nOSkj3dqeeLO1V2EMpTv3Oo', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZkRKdXJGWEhsQUJFbk5wOTRXemJrVzBMbkNYNkhQZ2g5NmtaUDlXMCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9tYXN1ayI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fX0=', 1793246653),
('TX2bWfDoEnRB7pd4n1VshT1evUierjIKZfbc6BKb', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiNHROVk9JSmJ5Q1N0TE5Vc25NTG52WVhwQkR6N3lnN1JYcVhZRU45dyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9tYXN1ayI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1793263279),
('yHQuItFci7dqFOhaQbrKDjvbVSeeHvi5gUxCXfpb', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiNXdCMUozeVZ4ZkduOXFQUmZ1UW80emdPQlJuRkhKRjdlaUxETHMwViI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FkbWluL2Jvb2tpbmc/dGFiPWFsbCI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjI3OiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvbWFzdWsiO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1793248984);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `nik` text DEFAULT NULL,
  `nik_hash` varchar(64) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'patient',
  `practitioner_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_blacklisted` tinyint(1) NOT NULL DEFAULT 0,
  `blacklisted_at` timestamp NULL DEFAULT NULL,
  `blacklist_reason` varchar(150) DEFAULT NULL,
  `blacklisted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `phone`, `nik`, `nik_hash`, `birth_date`, `address`, `email`, `google_id`, `email_verified_at`, `password`, `role`, `practitioner_id`, `is_blacklisted`, `blacklisted_at`, `blacklist_reason`, `blacklisted_by`, `remember_token`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'EL', '082213140460', 'eyJpdiI6Ikgzb0ljaDJrWmQrRlc5NkZtNXAxd2c9PSIsInZhbHVlIjoibXVlTHRhMEpKRmVwMXhjMFRwNWw4Z2p6eHZyQk5KYnZWREtyTUgyRmRjaz0iLCJtYWMiOiIwZThjMTI3ZDNkYjZmZWEwZWVjYzY5MTNlZmI5OTg2M2FkNTRlODM0MzdhZjc0MjAxOGI3ZTQwMjdjYjdhN2MxIiwidGFnIjoiIn0=', '7097c50909e8d918742f4fe3a71347d4c699f314d20a111f4104e356e1111158', '1996-01-01', 'jakarta barat', 'pasien@klinik.test', NULL, NULL, '$2y$12$MowGU.xXJ871ZaJueDSC2.kZcpqD3qTBQs669vMckysDl7ooi6b3e', 'patient', NULL, 0, NULL, NULL, NULL, 'hS1tUnJ2Hxv6tBZ6YQlJbf3dJc8uc4XUR1z9sPvBltZ2NlIMgwzCJOc8P9x2', '2026-09-30 13:16:11', '2026-10-08 03:55:59', NULL),
(2, 'Petugas Klinik', '081222222222', NULL, NULL, NULL, NULL, 'petugas@klinik.test', NULL, NULL, '$2y$12$R5BhoIIh5ywC9tKLRno5BOK.krPToeGPkvXQjpY.x2W37C9UQwSQe', 'staff', NULL, 0, NULL, NULL, NULL, 'TfJ1HH0b6pf0x4r4LbcX539bMp4GeUlqKVUCqRhznWTt3Sk8fPR538XrI1pl', '2026-09-30 13:16:11', '2026-10-01 01:46:44', NULL),
(3, 'Bidan Kepala', '081200000000', NULL, NULL, NULL, NULL, 'admin@klinik.test', NULL, NULL, '$2y$12$AS3VIzF2VS3itP0Ft6pdM.VbH1xEgvRt1lCySUkHaRVC3s36C.QKC', 'owner', NULL, 0, NULL, NULL, NULL, 'oNRS17xEmlChHW8TBvUmmkNoGuhxSIjCy0t77UzI1RMicAMqh8MG2peAmJei', '2026-09-30 13:16:12', '2026-10-01 01:46:44', NULL),
(7, 'tes aja', '081254679876', 'eyJpdiI6ImFkSks2dmF2V3d1eHJIMlFiZmF4RXc9PSIsInZhbHVlIjoiNUZhNnBtYzh4bysvRWZramgvdlFnSTFiQVZKVVFMeVhPOWpZL2FQblhYTT0iLCJtYWMiOiIyMDg1MTI0YTUxZDc5NDNhMmZjYzc1MDQ3OGNlZTUxMDExMWM3YzBkNDdhZTllZjVmMGE3YjRmMTQzMTQ2ZjhmIiwidGFnIjoiIn0=', '8b223a073881442696a776026867a150d71458a6df7372efe0abe0833a3e7ef8', '1998-01-04', 'Jl. Jatinegara Kaum Raya No.06, RT.6/RW.3, 13250, Jakarta, Indonesia 06', 'tes@gmail.com', NULL, NULL, '$2y$12$8Spl1Dc5st.J0VY8djhKQOck1PKA0BruRai/O2cYJx/NRQ5/6ap8a', 'patient', NULL, 0, NULL, NULL, NULL, '4quKgbax2D0h2Xju6UXjnekWFgJtWUPXaQZtMvwQhabolxu76weDRygKS4pC', '2026-10-01 09:19:05', '2026-10-08 01:50:55', NULL),
(8, 'ani', '0812546798', NULL, NULL, NULL, NULL, 'ani@gmail.com', NULL, NULL, '$2y$12$Grye6zsGSLtMQ7w/6Hzmre8T86L6yKU7MdikiU1CZW2I5D6HrJ.i2', 'patient', NULL, 0, NULL, NULL, NULL, NULL, '2026-10-06 03:41:24', '2026-10-06 03:41:24', NULL),
(9, 'akun baru', '081256893344', NULL, NULL, NULL, NULL, 'akunbaru@gmail.com', NULL, NULL, '$2y$12$8bfyhVhk/OItdZ4kCnVGp.bHFDAFWlf8TDpZWX/VYY37Y7vpl.RRa', 'patient', NULL, 1, '2026-10-29 04:01:37', 'ribut', 2, NULL, '2026-10-07 12:56:44', '2026-10-29 04:01:37', NULL),
(10, 'pasien 1', '089679509034', 'eyJpdiI6Im4xSTd2ZEI1REpCTU1RTzg1VW1zSHc9PSIsInZhbHVlIjoiaEMwT0tLQ0p4MFJ1UTBOSnJxMzhaZkFjMjIweGtxc1VHaE5vV1lZeUw3ND0iLCJtYWMiOiIyMjI2ODYwNDYyZjZkNTE1M2IyMzU4Y2JhNDNjYjMwZmI3YzEzMWJlYjY5MjRlYmIzMmQ2ZGQwYTFlMGY2MjQ5IiwidGFnIjoiIn0=', '4efb64ee3ef3c526560eefa33d14021187d4a621ef7170f1c21afe035b60e98d', '1997-12-29', 'Jl bitung no . 1 tanjung priok', 'hth121002@gmail.com', NULL, NULL, '$2y$12$z8ZTu2ZMHhszcnKGuZZ6Ne3x9If9jT.2MrSlY.uAaAlDMgE0txkiK', 'patient', NULL, 0, NULL, NULL, NULL, '5Nzu9CUDkkKQHYW76Yo5zXfk8p98xAq4H4pnqogtPAWWMfcXsotF0jGpf1Nf', '2026-10-08 02:01:26', '2026-10-08 02:01:26', NULL),
(11, 'siti', '082117496452', 'eyJpdiI6InkwVUVxRjNZdHdDa1o4TjRScm1oOVE9PSIsInZhbHVlIjoiYWQ5R1N4REgyWlZMR1UycjdsOEFjNnJIQ1RRSnJxcVNiRlEwMWM0SWFnZz0iLCJtYWMiOiJmMzNhMDRjZmU2NmIxODU0NzVmYjllNDFhMGNiYTk2M2I1ZmUzZDM2YTE4ZmMxZTRjYTI3NzAxMzA0NzAxNDY3IiwidGFnIjoiIn0=', '12693a26f120bc1cfe054bbacdb8213c07856e2f349f7c46f51c9046a8d60ecd', '2001-01-01', 'jakarta selatan', 'cek@gamil.com', NULL, NULL, '$2y$12$MaZ.KlbE8BMnGmd0tU9YGuYmVt0NyI6lZ8775WeY8uJCnEE8/82ky', 'patient', NULL, 0, NULL, NULL, NULL, 'tLoyGJCDqwZdDuUzXUtbvqvgTo9ecLaR7IIt0YwQJaSozPI98pVt6wAY1FTZ', '2026-10-27 12:11:32', '2026-10-27 12:11:32', NULL);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `announcements_user_id_foreign` (`user_id`);

--
-- Indeks untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bookings_code_unique` (`code`),
  ADD KEY `bookings_user_id_foreign` (`user_id`),
  ADD KEY `bookings_service_id_foreign` (`service_id`),
  ADD KEY `bookings_practitioner_id_foreign` (`practitioner_id`),
  ADD KEY `bookings_booking_date_booking_time_index` (`booking_date`,`booking_time`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `clinic_closures`
--
ALTER TABLE `clinic_closures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `clinic_closures_user_id_foreign` (`user_id`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notification_logs_user_id_foreign` (`user_id`),
  ADD KEY `notification_logs_booking_id_kind_index` (`booking_id`,`kind`),
  ADD KEY `notification_logs_status_index` (`status`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `practitioners`
--
ALTER TABLE `practitioners`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `reminder_logs`
--
ALTER TABLE `reminder_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reminder_logs_booking_id_reminder_rule_id_unique` (`booking_id`,`reminder_rule_id`),
  ADD KEY `reminder_logs_reminder_rule_id_foreign` (`reminder_rule_id`);

--
-- Indeks untuk tabel `reminder_rules`
--
ALTER TABLE `reminder_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reminder_rules_service_id_foreign` (`service_id`);

--
-- Indeks untuk tabel `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `schedules_practitioner_id_foreign` (`practitioner_id`);

--
-- Indeks untuk tabel `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_phone_unique` (`phone`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_google_id_unique` (`google_id`),
  ADD UNIQUE KEY `users_nik_hash_unique` (`nik_hash`),
  ADD KEY `users_practitioner_id_foreign` (`practitioner_id`),
  ADD KEY `users_blacklisted_by_foreign` (`blacklisted_by`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `clinic_closures`
--
ALTER TABLE `clinic_closures`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `practitioners`
--
ALTER TABLE `practitioners`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `reminder_logs`
--
ALTER TABLE `reminder_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `reminder_rules`
--
ALTER TABLE `reminder_rules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `services`
--
ALTER TABLE `services`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_practitioner_id_foreign` FOREIGN KEY (`practitioner_id`) REFERENCES `practitioners` (`id`),
  ADD CONSTRAINT `bookings_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `clinic_closures`
--
ALTER TABLE `clinic_closures`
  ADD CONSTRAINT `clinic_closures_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD CONSTRAINT `notification_logs_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `reminder_logs`
--
ALTER TABLE `reminder_logs`
  ADD CONSTRAINT `reminder_logs_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reminder_logs_reminder_rule_id_foreign` FOREIGN KEY (`reminder_rule_id`) REFERENCES `reminder_rules` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `reminder_rules`
--
ALTER TABLE `reminder_rules`
  ADD CONSTRAINT `reminder_rules_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_practitioner_id_foreign` FOREIGN KEY (`practitioner_id`) REFERENCES `practitioners` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_blacklisted_by_foreign` FOREIGN KEY (`blacklisted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_practitioner_id_foreign` FOREIGN KEY (`practitioner_id`) REFERENCES `practitioners` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
