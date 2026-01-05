-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 04 Jan 2026 pada 10.55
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
-- Database: `lms_system`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `academic_years`
--

CREATE TABLE `academic_years` (
  `id` int(11) NOT NULL,
  `year` varchar(20) NOT NULL,
  `semester` enum('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `academic_years`
--

INSERT INTO `academic_years` (`id`, `year`, `semester`, `is_active`, `created_at`) VALUES
(1, '2024/2025', 'Ganjil', 1, '2026-01-02 14:41:38');

-- --------------------------------------------------------

--
-- Struktur dari tabel `achievements`
--

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `xp_reward` int(11) DEFAULT 0,
  `condition_type` varchar(50) DEFAULT NULL,
  `condition_value` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `rarity` varchar(50) DEFAULT 'common',
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `achievements`
--

INSERT INTO `achievements` (`id`, `name`, `display_name`, `description`, `icon`, `xp_reward`, `condition_type`, `condition_value`, `is_active`, `rarity`, `sort_order`, `created_at`) VALUES
(1, 'first_step', 'First Step', 'Kumpulkan tugas pertama kamu', 'fa-flag-checkered', 50, 'submission_count', 1, 1, 'common', 1, '2025-12-31 13:34:58'),
(2, 'dedicated_student', 'Dedicated Student', 'Kumpulkan 10 tugas', 'fa-book', 100, 'submission_count', 10, 1, 'common', 2, '2025-12-31 13:34:58'),
(3, 'assignment_master', 'Assignment Master', 'Kumpulkan 25 tugas', 'fa-graduation-cap', 200, 'submission_count', 25, 1, 'rare', 3, '2025-12-31 13:34:58'),
(4, 'homework_hero', 'Homework Hero', 'Kumpulkan 50 tugas', 'fa-trophy', 500, 'submission_count', 50, 1, 'epic', 4, '2025-12-31 13:34:58'),
(5, 'perfect_score', 'Perfect Score', 'Dapatkan nilai 100', 'fa-star', 150, 'perfect_score', 1, 1, 'rare', 5, '2025-12-31 13:34:58'),
(6, 'straight_a', 'Straight A Student', 'Dapatkan 5 nilai A berturut-turut', 'fa-medal', 300, 'consecutive_a', 5, 1, 'epic', 6, '2025-12-31 13:34:58'),
(7, 'honor_student', 'Honor Student', 'Dapatkan 10 nilai A', 'fa-crown', 500, 'grade_a_count', 10, 1, 'legendary', 7, '2025-12-31 13:34:58'),
(8, 'never_late', 'Never Late', 'Hadir 10 kali berturut-turut', 'fa-clock', 100, 'attendance_streak', 10, 1, 'common', 8, '2025-12-31 13:34:58'),
(9, 'perfect_attendance', 'Perfect Attendance', 'Hadir 30 kali berturut-turut', 'fa-calendar-check', 300, 'attendance_streak', 30, 1, 'epic', 9, '2025-12-31 13:34:58'),
(10, 'week_warrior', 'Week Warrior', 'Login 7 hari berturut-turut', 'fa-fire', 100, 'login_streak', 7, 1, 'common', 10, '2025-12-31 13:34:58'),
(11, 'month_master', 'Month Master', 'Login 30 hari berturut-turut', 'fa-calendar-alt', 500, 'login_streak', 30, 1, 'legendary', 11, '2025-12-31 13:34:58'),
(12, 'early_bird', 'Early Bird', 'Kumpulkan tugas 3 hari sebelum deadline', 'fa-dove', 75, 'early_submission', 3, 1, 'common', 12, '2025-12-31 13:34:58'),
(13, 'speed_demon', 'Speed Demon', 'Kumpulkan 5 tugas lebih dari 5 hari sebelum deadline', 'fa-bolt', 250, 'early_submission_count', 5, 1, 'rare', 13, '2025-12-31 13:34:58'),
(14, 'top_ten', 'Top 10', 'Masuk 10 besar leaderboard', 'fa-ranking-star', 200, 'leaderboard_rank', 10, 1, 'rare', 14, '2025-12-31 13:34:58'),
(15, 'top_three', 'Top 3', 'Masuk 3 besar leaderboard', 'fa-podium', 500, 'leaderboard_rank', 3, 1, 'epic', 15, '2025-12-31 13:34:58'),
(16, 'number_one', 'Number One', 'Peringkat 1 di leaderboard', 'fa-trophy', 1000, 'leaderboard_rank', 1, 1, 'legendary', 16, '2025-12-31 13:34:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `meeting_number` int(11) NOT NULL,
  `folder_name` varchar(255) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `due_date` datetime NOT NULL,
  `max_score` int(11) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `assignments`
--

INSERT INTO `assignments` (`id`, `course_id`, `meeting_number`, `folder_name`, `title`, `description`, `file_path`, `due_date`, `max_score`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(5, 2, 1, NULL, 'TUGAS', 'KERJAKAN', '../course_files/2/1/694cc4459f331.pdf', '2025-12-25 11:57:00', 100, 33, '2025-12-25 04:57:41', '2025-12-25 04:57:41'),
(6, 4, 1, NULL, '1', 'kerjakan', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_4/meeting_1/695532f0b7625.pdf', '2025-12-31 21:30:00', 100, 54, '2025-12-31 14:28:08', '2025-12-31 14:28:08');

-- --------------------------------------------------------

--
-- Struktur dari tabel `attendances`
--

CREATE TABLE `attendances` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `meeting_number` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `is_open` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `attendances`
--

INSERT INTO `attendances` (`id`, `course_id`, `meeting_number`, `attendance_date`, `is_open`, `created_by`, `created_at`, `start_time`, `end_time`) VALUES
(8, 3, 1, '2025-12-25', 1, 29, '2025-12-25 14:30:31', NULL, NULL),
(21, 2, 1, '2025-12-29', 0, 33, '2025-12-29 16:01:34', '23:02:00', '23:03:00'),
(22, 2, 2, '2025-12-29', 0, 33, '2025-12-29 16:02:33', '23:32:00', '23:33:00'),
(25, 2, 6, '2025-12-30', 0, 33, '2025-12-30 09:49:54', '16:53:00', '16:54:00'),
(27, 2, 5, '2025-12-30', 0, 33, '2025-12-30 10:16:42', '17:16:00', '17:18:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `attendance_records`
--

CREATE TABLE `attendance_records` (
  `id` int(11) NOT NULL,
  `attendance_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `status` enum('hadir','izin','sakit','alfa') DEFAULT 'hadir',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `borders`
--

CREATE TABLE `borders` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `xp_cost` int(11) NOT NULL DEFAULT 0,
  `rarity` varchar(50) DEFAULT 'common',
  `css_gradient` varchar(255) DEFAULT NULL,
  `unlock_level` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `borders`
--

INSERT INTO `borders` (`id`, `name`, `display_name`, `description`, `xp_cost`, `rarity`, `css_gradient`, `unlock_level`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 'bronze', 'Bronze Frame', 'Frame dasar untuk semua siswa', 0, 'common', 'linear-gradient(135deg, #cd7f32, #b87333)', 1, 1, 1, '2025-12-31 13:34:58'),
(2, 'silver', 'Silver Frame', 'Frame perak yang elegan', 500, 'common', 'linear-gradient(135deg, #c0c0c0, #a8a8a8)', 5, 1, 2, '2025-12-31 13:34:58'),
(3, 'gold', 'Gold Frame', 'Frame emas yang mewah', 1500, 'rare', 'linear-gradient(135deg, #ffd700, #ffed4e)', 10, 1, 3, '2025-12-31 13:34:58'),
(4, 'platinum', 'Platinum Frame', 'Frame platinum eksklusif', 3000, 'epic', 'linear-gradient(135deg, #e5e4e2, #d4d4d4)', 15, 1, 4, '2025-12-31 13:34:58'),
(5, 'diamond', 'Diamond Frame', 'Frame berlian yang berkilau', 5000, 'epic', 'linear-gradient(135deg, #b9f2ff, #00d4ff)', 20, 1, 5, '2025-12-31 13:34:58'),
(6, 'emerald', 'Emerald Frame', 'Frame zamrud yang langka', 7500, 'legendary', 'linear-gradient(135deg, #50c878, #3cb371)', 25, 1, 6, '2025-12-31 13:34:58'),
(7, 'ruby', 'Ruby Frame', 'Frame ruby yang memukau', 10000, 'legendary', 'linear-gradient(135deg, #e0115f, #c21e56)', 30, 1, 7, '2025-12-31 13:34:58'),
(8, 'rainbow', 'Rainbow Frame', 'Frame pelangi legendaris', 15000, 'legendary', 'linear-gradient(135deg, #ff0000, #ff7f00, #ffff00, #00ff00, #0000ff, #4b0082, #9400d3)', 40, 1, 8, '2025-12-31 13:34:58'),
(9, 'galaxy', 'Galaxy Frame', 'Frame galaksi ultimate', 25000, 'legendary', 'linear-gradient(135deg, #2c003e, #6a0572, #ab83a1)', 50, 1, 9, '2025-12-31 13:34:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `courses`
--

INSERT INTO `courses` (`id`, `course_name`, `description`, `teacher_id`, `created_at`) VALUES
(2, 'Matematika', 'Matematika', 33, '2025-04-09 04:35:38'),
(3, 'Bahasa Indonesia', 'Indonesia', 29, '2025-04-11 16:58:20'),
(4, 'Bahasa Indonesia', 'bhs indonesia', 54, '2025-12-31 05:40:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `course_meetings`
--

CREATE TABLE `course_meetings` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `meeting_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `course_meetings`
--

INSERT INTO `course_meetings` (`id`, `course_id`, `meeting_number`, `title`, `description`, `created_at`) VALUES
(6, 2, 1, 'MTK', '', '2025-12-21 17:42:48'),
(7, 2, 2, 'MTK2', '', '2025-12-21 17:45:38'),
(9, 2, 5, 'MTK5', '', '2025-12-22 14:40:30'),
(15, 3, 1, '1', '', '2025-12-25 14:29:52'),
(17, 2, 6, 'Aljabar', '', '2025-12-29 16:42:17'),
(19, 4, 1, 'tes', '', '2025-12-31 13:15:07');

-- --------------------------------------------------------

--
-- Struktur dari tabel `enrollments`
--

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `materials`
--

CREATE TABLE `materials` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `meeting_number` int(11) NOT NULL,
  `folder_name` varchar(255) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `content` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `materials`
--

INSERT INTO `materials` (`id`, `course_id`, `meeting_number`, `folder_name`, `title`, `description`, `file_path`, `uploaded_by`, `created_at`, `updated_at`, `content`) VALUES
(2, 2, 1, NULL, 'DW', '', '../course_files/2/1/694831afaf635.pdf', 33, '2025-12-21 17:43:11', '2025-12-22 13:46:55', NULL),
(3, 2, 2, NULL, '1', '', '../course_files/2/2/694ceb34666b3.pdf', 33, '2025-12-25 07:43:48', '2025-12-25 07:43:48', NULL),
(7, 4, 1, NULL, '1', '1', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_4/meeting_1/69552246619a8.pdf', 54, '2025-12-31 13:16:58', '2025-12-31 13:16:58', NULL);

-- --------------------------------------------------------


--
-- Dumping data untuk tabel `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`id`, `user_id`, `email`, `otp_code`, `expires_at`, `is_used`, `created_at`) VALUES
(23, 62, 'ferdian.akbar1609@gmail.com', '336287', '2026-01-03 07:25:23', 0, '2026-01-03 00:15:23'),
(24, 62, 'ferdian.akbar1609@gmail.com', '579495', '2026-01-03 07:33:57', 0, '2026-01-03 00:23:57');

-- --------------------------------------------------------

--
-- Struktur dari tabel `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nis` bigint(20) UNSIGNED NOT NULL,
  `class` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `students`
--

INSERT INTO `students` (`id`, `user_id`, `nis`, `class`) VALUES
(13, 62, 5520122053, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_achievements`
--

CREATE TABLE `student_achievements` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `unlocked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_borders`
--

CREATE TABLE `student_borders` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `border_id` int(11) NOT NULL,
  `unlocked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `student_borders`
--

INSERT INTO `student_borders` (`id`, `student_id`, `border_id`, `unlocked_at`) VALUES
(10, 62, 1, '2026-01-03 00:00:16');

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_enrollments`
--

CREATE TABLE `student_enrollments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `status` enum('Active','Promoted','Graduated','Dropped') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `student_enrollments`
--

INSERT INTO `student_enrollments` (`id`, `student_id`, `academic_year_id`, `class_name`, `status`, `created_at`) VALUES
(9, 13, 1, 'XI-L', 'Active', '2026-01-03 00:00:08');

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_progress`
--

CREATE TABLE `student_progress` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `total_xp` int(11) DEFAULT 0,
  `current_level` int(11) DEFAULT 1,
  `current_border_id` int(11) DEFAULT 1,
  `login_streak` int(11) DEFAULT 0,
  `last_login_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `student_progress`
--

INSERT INTO `student_progress` (`id`, `student_id`, `total_xp`, `current_level`, `current_border_id`, `login_streak`, `last_login_date`, `created_at`, `updated_at`) VALUES
(16, 62, 10, 1, 1, 2, '2026-01-04', '2026-01-03 00:00:16', '2026-01-04 03:40:02');

-- --------------------------------------------------------

--
-- Struktur dari tabel `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `subjects`
--

INSERT INTO `subjects` (`id`, `name`) VALUES
(2, 'Bahasa Indonesia'),
(3, 'Bahasa Inggris'),
(4, 'IPA'),
(5, 'IPS'),
(1, 'Matematika');

-- --------------------------------------------------------

--
-- Struktur dari tabel `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submission_text` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `score` int(11) DEFAULT NULL,
  `feedback` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nip` bigint(20) UNSIGNED DEFAULT NULL,
  `nuptk` bigint(20) UNSIGNED DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `teachers`
--

INSERT INTO `teachers` (`id`, `user_id`, `nip`, `nuptk`, `subject_id`) VALUES
(1, 29, NULL, 123456, 1),
(2, 33, NULL, 5520122053, 1),
(3, 45, NULL, 199712012000, 1),
(6, 54, 199712012006, NULL, 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','teacher','student') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `avatar_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `role`, `created_at`, `updated_at`, `status`, `avatar_url`) VALUES
(1, 'admin', '$2y$10$XTMwIKG7PJJR8iBbZXofVehtP0mc17IkR0uBjUU2bN8kn4EC8H0Ce', 'admin@lms.com', 'Administrator', 'admin', '2025-04-02 12:40:28', '2025-04-11 16:48:47', 'aktif', NULL),
(29, 'Melia', '$2y$10$p3194yCABY4mQUBtlWnkoe0Kg4TB08QT0Ft3dy2ezRUgyhbFwrTQW', 'teacher@guru.sd.belajar.id', 'Hj. Melia', 'teacher', '2025-04-06 22:43:52', '2025-12-02 10:36:17', 'aktif', NULL),
(33, 'Haha', '$2y$10$a7Ba65Et3uLv7812pit42OoNYhtT1Ze7tzbxnspmEJenf8JODTNrG', 'Haha@guru.sd.belajar.id', 'Hujatul', 'teacher', '2025-04-08 18:44:04', '2025-12-31 01:13:32', 'aktif', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/avatar_33_1767143605.png'),
(45, 'testing', '$2y$10$Riybif0TEEupYxmgwXIgF.Jip/.gT1ovkyLHST.qwu4oANj/Cbdau', 'testing@guru.sd.belajar.id', 'test', 'teacher', '2025-12-12 02:03:31', '2025-12-12 02:03:31', 'aktif', NULL),
(54, 'alakbar', '$2y$10$3VcGnytJ7Wo5Ip2pLGac1uIH1HVMFsxi0jlve/tWxwbHg3OZ8wsbO', 'alyanuralyana@gmail.com', 'Alya Akbar', 'teacher', '2025-12-31 05:24:51', '2025-12-31 05:39:07', 'aktif', NULL),
(62, 'fer', '$2y$10$DlOZXfNjAzKW8SFhbnQF9OiO34W.98glEH9x7srL.iq75sEYnjlNC', 'ferdian.akbar1609@gmail.com', 'Ferdian Akbar', 'student', '2026-01-03 00:00:08', '2026-01-04 07:03:06', 'aktif', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `xp_transactions`
--

CREATE TABLE `xp_transactions` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `xp_amount` int(11) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `xp_transactions`
--

INSERT INTO `xp_transactions` (`id`, `student_id`, `xp_amount`, `reason`, `reference_type`, `reference_id`, `created_at`) VALUES
(5, 62, 10, 'Login streak hari ke-2', 'streak', 2, '2026-01-04 03:40:02');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `academic_years`
--
ALTER TABLE `academic_years`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `fk_assignments_uploader` (`uploaded_by`);

--
-- Indeks untuk tabel `attendances`
--
ALTER TABLE `attendances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_id` (`course_id`,`meeting_number`),
  ADD KEY `created_by` (`created_by`);

--
-- Indeks untuk tabel `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `attendance_id` (`attendance_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indeks untuk tabel `borders`
--
ALTER TABLE `borders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indeks untuk tabel `course_meetings`
--
ALTER TABLE `course_meetings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indeks untuk tabel `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`student_id`,`course_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indeks untuk tabel `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `fk_materials_uploader` (`uploaded_by`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_otp` (`otp_code`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indeks untuk tabel `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `student_achievements`
--
ALTER TABLE `student_achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_achievement` (`student_id`,`achievement_id`),
  ADD KEY `achievement_id` (`achievement_id`),
  ADD KEY `idx_student_id` (`student_id`);

--
-- Indeks untuk tabel `student_borders`
--
ALTER TABLE `student_borders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_border` (`student_id`,`border_id`),
  ADD KEY `border_id` (`border_id`),
  ADD KEY `idx_student_id` (`student_id`);

--
-- Indeks untuk tabel `student_enrollments`
--
ALTER TABLE `student_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student_enrollments_student` (`student_id`),
  ADD KEY `idx_student_enrollments_year` (`academic_year_id`);

--
-- Indeks untuk tabel `student_progress`
--
ALTER TABLE `student_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_total_xp` (`total_xp`);

--
-- Indeks untuk tabel `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_submission` (`assignment_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indeks untuk tabel `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD UNIQUE KEY `nuptk` (`nuptk`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_teacher_subject` (`subject_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `xp_transactions`
--
ALTER TABLE `xp_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `academic_years`
--
ALTER TABLE `academic_years`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `attendances`
--
ALTER TABLE `attendances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `borders`
--
ALTER TABLE `borders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `course_meetings`
--
ALTER TABLE `course_meetings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT untuk tabel `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT untuk tabel `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT untuk tabel `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `student_achievements`
--
ALTER TABLE `student_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `student_borders`
--
ALTER TABLE `student_borders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `student_enrollments`
--
ALTER TABLE `student_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `student_progress`
--
ALTER TABLE `student_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT untuk tabel `xp_transactions`
--
ALTER TABLE `xp_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assignments_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `attendances`
--
ALTER TABLE `attendances`
  ADD CONSTRAINT `attendances_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendances_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD CONSTRAINT `attendance_records_ibfk_1` FOREIGN KEY (`attendance_id`) REFERENCES `attendances` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_records_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `course_meetings`
--
ALTER TABLE `course_meetings`
  ADD CONSTRAINT `course_meetings_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `materials`
--
ALTER TABLE `materials`
  ADD CONSTRAINT `fk_materials_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `materials_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `password_reset_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `student_achievements`
--
ALTER TABLE `student_achievements`
  ADD CONSTRAINT `student_achievements_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `student_borders`
--
ALTER TABLE `student_borders`
  ADD CONSTRAINT `student_borders_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_borders_ibfk_2` FOREIGN KEY (`border_id`) REFERENCES `borders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `student_enrollments`
--
ALTER TABLE `student_enrollments`
  ADD CONSTRAINT `fk_enrollments_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_enrollments_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `student_progress`
--
ALTER TABLE `student_progress`
  ADD CONSTRAINT `student_progress_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `teachers`
--
ALTER TABLE `teachers`
  ADD CONSTRAINT `fk_teacher_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `teachers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `xp_transactions`
--
ALTER TABLE `xp_transactions`
  ADD CONSTRAINT `xp_transactions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
