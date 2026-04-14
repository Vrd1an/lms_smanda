-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 18 Jan 2026 pada 00.16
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
-- Struktur dari tabel `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `type` enum('General','Course','Class','Event','Urgent') DEFAULT 'General',
  `target_audience` enum('All','Students','Teachers','Admins','Specific_Class','Specific_Course') DEFAULT 'All',
  `target_class` varchar(50) DEFAULT NULL,
  `target_course_id` int(11) DEFAULT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `is_urgent` tinyint(1) DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `announcement_reads`
--

CREATE TABLE `announcement_reads` (
  `id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(6, 4, 1, NULL, '1', 'kerjakan', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_4/meeting_1/695532f0b7625.pdf', '2025-12-31 21:30:00', 100, 54, '2025-12-31 14:28:08', '2025-12-31 14:28:08'),
(8, 2, 1, NULL, 'Tugas 1', '', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_2/meeting_1/696baa976377e.pptx', '2026-01-18 23:59:00', 100, 33, '2026-01-17 15:28:26', '2026-01-17 15:28:26'),
(9, 2, 1, NULL, 'Tugas 1', '', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_2/meeting_1/696baa9abe9d7.pptx', '2026-01-18 23:59:00', 100, 33, '2026-01-17 15:28:30', '2026-01-17 15:28:30'),
(10, 2, 2, NULL, 'Tugas 2', 'Buatkan Tugas Pengenalan Dasar Aljabar', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_2/meeting_2/696baee342b7b.pptx', '2026-01-17 22:50:00', 100, 33, '2026-01-17 15:46:50', '2026-01-17 15:46:50');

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
(25, 2, 1, '2026-01-17', 0, 33, '2025-12-30 09:49:54', '22:34:00', '22:35:00');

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

--
-- Dumping data untuk tabel `attendance_records`
--

INSERT INTO `attendance_records` (`id`, `attendance_id`, `student_id`, `status`, `submitted_at`) VALUES
(11, 25, 63, 'hadir', '2026-01-17 15:34:10');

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
(1, 'bronze', 'Bronze Frame', 'Frame dasar untuk semua siswa (Cost: 0 RPC)', 0, 'common', 'linear-gradient(135deg, #cd7f32, #b87333)', 1, 1, 1, '2025-12-31 13:34:58'),
(2, 'silver', 'Silver Frame', 'Frame perak yang elegan (Cost: 500 RPC)', 500, 'common', 'linear-gradient(135deg, #c0c0c0, #a8a8a8)', 5, 1, 2, '2025-12-31 13:34:58'),
(3, 'gold', 'Gold Frame', 'Frame emas yang mewah (Cost: 1500 RPC)', 1500, 'rare', 'linear-gradient(135deg, #ffd700, #ffed4e)', 10, 1, 3, '2025-12-31 13:34:58'),
(4, 'platinum', 'Platinum Frame', 'Frame platinum eksklusif (Cost: 3000 RPC)', 3000, 'epic', 'linear-gradient(135deg, #e5e4e2, #d4d4d4)', 15, 1, 4, '2025-12-31 13:34:58'),
(5, 'diamond', 'Diamond Frame', 'Frame berlian yang berkilau (Cost: 5000 RPC)', 5000, 'epic', 'linear-gradient(135deg, #b9f2ff, #00d4ff)', 20, 1, 5, '2025-12-31 13:34:58'),
(6, 'emerald', 'Emerald Frame', 'Frame zamrud yang langka (Cost: 7500 RPC)', 7500, 'legendary', 'linear-gradient(135deg, #50c878, #3cb371)', 25, 1, 6, '2025-12-31 13:34:58'),
(7, 'ruby', 'Ruby Frame', 'Frame ruby yang memukau (Cost: 10000 RPC)', 10000, 'legendary', 'linear-gradient(135deg, #e0115f, #c21e56)', 30, 1, 7, '2025-12-31 13:34:58'),
(8, 'rainbow', 'Rainbow Frame', 'Frame pelangi legendaris (Cost: 15000 RPC)', 15000, 'legendary', 'linear-gradient(135deg, #ff0000, #ff7f00, #ffff00, #00ff00, #0000ff, #4b0082, #9400d3)', 40, 1, 8, '2025-12-31 13:34:58'),
(9, 'galaxy', 'Galaxy Frame', 'Frame galaksi ultimate (Cost: 25000 RPC)', 25000, 'legendary', 'linear-gradient(135deg, #2c003e, #6a0572, #ab83a1)', 50, 1, 9, '2025-12-31 13:34:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `calendar_events`
--

CREATE TABLE `calendar_events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_type` enum('assignment','quiz','exam','meeting','holiday','other') NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL COMMENT 'e.g., assignments, quizzes',
  `reference_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `start_datetime` datetime NOT NULL,
  `end_datetime` datetime DEFAULT NULL,
  `all_day` tinyint(1) DEFAULT 0,
  `location` varchar(255) DEFAULT NULL,
  `color` varchar(20) DEFAULT '#4e73df',
  `is_recurring` tinyint(1) DEFAULT 0,
  `recurrence_pattern` varchar(100) DEFAULT NULL COMMENT 'e.g., weekly, monthly',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(15, 3, 1, '1', '', '2025-12-25 14:29:52'),
(17, 2, 1, 'Aljabar', '', '2025-12-29 16:42:17'),
(19, 4, 1, 'tes', '', '2025-12-31 13:15:07'),
(21, 2, 2, 'Pengenalan Dasar', '', '2026-01-17 15:45:24');

-- --------------------------------------------------------

--
-- Struktur dari tabel `email_notifications`
--

CREATE TABLE `email_notifications` (
  `id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `recipient_email` varchar(255) NOT NULL,
  `notification_type` enum('otp','new_material','new_assignment','submission','deadline_reminder','enrollment') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL COMMENT 'assignment, material, course, etc',
  `reference_id` int(11) DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

--
-- Dumping data untuk tabel `enrollments`
--

INSERT INTO `enrollments` (`id`, `student_id`, `course_id`, `enrolled_at`) VALUES
(23, 63, 2, '2026-01-13 03:43:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `event_participants`
--

CREATE TABLE `event_participants` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('invited','confirmed','declined','maybe') DEFAULT 'invited',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `event_reminders`
--

CREATE TABLE `event_reminders` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reminder_datetime` datetime NOT NULL,
  `is_sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `file_categories`
--

CREATE TABLE `file_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL COMMENT 'for nested categories',
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `file_categories`
--

INSERT INTO `file_categories` (`id`, `name`, `description`, `parent_id`, `sort_order`, `created_at`) VALUES
(1, 'Materi Pembelajaran', 'Materi pelajaran dari guru', NULL, 1, '2026-01-14 06:43:28'),
(2, 'Tugas & Soal', 'Soal latihan dan tugas', NULL, 2, '2026-01-14 06:43:28'),
(3, 'Referensi', 'Buku dan referensi tambahan', NULL, 3, '2026-01-14 06:43:28'),
(4, 'Multimedia', 'Video, audio, dan konten multimedia', NULL, 4, '2026-01-14 06:43:28'),
(5, 'Lainnya', 'File lainnya', NULL, 99, '2026-01-14 06:43:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `file_downloads_log`
--

CREATE TABLE `file_downloads_log` (
  `id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `downloaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `file_tags`
--

CREATE TABLE `file_tags` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `forum_likes`
--

CREATE TABLE `forum_likes` (
  `id` int(11) NOT NULL,
  `likeable_type` enum('thread','post') NOT NULL,
  `likeable_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `forum_posts`
--

CREATE TABLE `forum_posts` (
  `id` int(11) NOT NULL,
  `thread_id` int(11) NOT NULL,
  `parent_post_id` int(11) DEFAULT NULL COMMENT 'for nested replies',
  `created_by` int(11) NOT NULL,
  `content` text NOT NULL,
  `is_best_answer` tinyint(1) DEFAULT 0,
  `is_edited` tinyint(1) DEFAULT 0,
  `edited_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `forum_subscriptions`
--

CREATE TABLE `forum_subscriptions` (
  `id` int(11) NOT NULL,
  `thread_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `forum_threads`
--

CREATE TABLE `forum_threads` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `is_locked` tinyint(1) DEFAULT 0,
  `is_resolved` tinyint(1) DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_activity_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `friendships`
--

CREATE TABLE `friendships` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `friend_id` int(11) NOT NULL,
  `status` enum('pending','accepted','blocked') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `grades`
--

CREATE TABLE `grades` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `score` int(11) NOT NULL CHECK (`score` between 0 and 100),
  `graded_by` int(11) NOT NULL,
  `graded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `feedback` text DEFAULT NULL,
  `xp_awarded` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `grades`
--

INSERT INTO `grades` (`id`, `submission_id`, `score`, `graded_by`, `graded_at`, `feedback`, `xp_awarded`, `created_at`) VALUES
(1, 2, 100, 33, '2026-01-17 15:59:26', '', 100, '2026-01-17 15:59:25');

-- --------------------------------------------------------

--
-- Struktur dari tabel `materials`
--

CREATE TABLE `materials` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `meeting_number` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `folder_name` varchar(255) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL COMMENT 'in bytes',
  `file_type` varchar(50) DEFAULT NULL,
  `download_count` int(11) DEFAULT 0,
  `version` int(11) DEFAULT 1,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `content` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `materials`
--

INSERT INTO `materials` (`id`, `course_id`, `meeting_number`, `category_id`, `folder_name`, `title`, `description`, `file_path`, `file_size`, `file_type`, `download_count`, `version`, `uploaded_by`, `created_at`, `updated_at`, `content`) VALUES
(7, 4, 1, NULL, NULL, '1', '1', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_4/meeting_1/69552246619a8.pdf', NULL, NULL, 0, 1, 54, '2025-12-31 13:16:58', '2025-12-31 13:16:58', NULL),
(10, 2, 1, NULL, NULL, 'Materi 1', '', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/course_2/meeting_1/696baa554634a.pdf', NULL, NULL, 0, 1, 33, '2026-01-17 15:27:25', '2026-01-17 15:27:25', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `material_tags`
--

CREATE TABLE `material_tags` (
  `material_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `meeting_number` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `quiz_type` enum('quiz','exam','practice') DEFAULT 'quiz',
  `time_limit` int(11) DEFAULT NULL COMMENT 'in minutes',
  `attempts_allowed` int(11) DEFAULT 1,
  `passing_score` int(11) DEFAULT 60,
  `due_date` datetime NOT NULL,
  `is_published` tinyint(1) DEFAULT 0,
  `show_correct_answers` tinyint(1) DEFAULT 1,
  `randomize_questions` tinyint(1) DEFAULT 0,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `quiz_answers`
--

CREATE TABLE `quiz_answers` (
  `id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `selected_option_id` int(11) DEFAULT NULL,
  `text_answer` text DEFAULT NULL,
  `is_correct` tinyint(1) DEFAULT NULL,
  `points_earned` decimal(5,2) DEFAULT NULL,
  `teacher_feedback` text DEFAULT NULL,
  `answered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `quiz_attempts`
--

CREATE TABLE `quiz_attempts` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `attempt_number` int(11) DEFAULT 1,
  `score` decimal(5,2) DEFAULT NULL,
  `max_score` int(11) NOT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `is_passed` tinyint(1) DEFAULT 0,
  `status` enum('in_progress','submitted','graded') DEFAULT 'in_progress',
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `submitted_at` timestamp NULL DEFAULT NULL,
  `time_taken` int(11) DEFAULT NULL COMMENT 'in seconds'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_type` enum('multiple_choice','true_false','essay','short_answer') NOT NULL,
  `question_text` text NOT NULL,
  `question_image` varchar(255) DEFAULT NULL,
  `points` int(11) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `quiz_question_options`
--

CREATE TABLE `quiz_question_options` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `option_text` text NOT NULL,
  `option_image` varchar(255) DEFAULT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `ranks`
--

CREATE TABLE `ranks` (
  `id` int(11) NOT NULL,
  `rank_name` varchar(50) NOT NULL,
  `rank_display_name` varchar(50) NOT NULL,
  `rank_icon` varchar(100) DEFAULT NULL,
  `rank_emoji` varchar(10) DEFAULT NULL,
  `min_points` int(11) NOT NULL,
  `max_points` int(11) NOT NULL,
  `rank_order` int(11) NOT NULL,
  `rank_color` varchar(20) DEFAULT '#6c757d',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ranks`
--

INSERT INTO `ranks` (`id`, `rank_name`, `rank_display_name`, `rank_icon`, `rank_emoji`, `min_points`, `max_points`, `rank_order`, `rank_color`, `description`, `created_at`) VALUES
(1, 'scholar', 'Scholar', 'fa-book', '📚', 0, 999, 1, '#6c757d', 'Pelajar pemula yang baru memulai perjalanan akademik', '2026-01-14 13:15:35'),
(2, 'achiever', 'Achiever', 'fa-star', '⭐', 1000, 2999, 2, '#ffc107', 'Pelajar berprestasi yang menunjukkan dedikasi', '2026-01-14 13:15:35'),
(3, 'honors', 'Honors', 'fa-medal', '🏅', 3000, 5999, 3, '#17a2b8', 'Pelajar terhormat dengan pencapaian luar biasa', '2026-01-14 13:15:35'),
(4, 'distinction', 'Distinction', 'fa-graduation-cap', '🎓', 6000, 9999, 4, '#6f42c1', 'Pelajar terpilih dengan keunggulan akademik', '2026-01-14 13:15:35'),
(5, 'excellence', 'Excellence', 'fa-crown', '👑', 10000, 999999, 5, '#ffd700', 'Pelajar terbaik dengan prestasi gemilang', '2026-01-14 13:15:35');

-- --------------------------------------------------------

--
-- Struktur dari tabel `rank_achievements`
--

CREATE TABLE `rank_achievements` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `rank_id` int(11) NOT NULL,
  `achieved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `semester_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `report_cards`
--

CREATE TABLE `report_cards` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `semester` enum('Ganjil','Genap') NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `total_courses` int(11) DEFAULT 0,
  `average_score` decimal(5,2) DEFAULT 0.00,
  `rank_in_class` int(11) DEFAULT NULL,
  `total_students_in_class` int(11) DEFAULT NULL,
  `status` enum('Draft','Published','Finalized') DEFAULT 'Draft',
  `notes` text DEFAULT NULL,
  `homeroom_teacher_notes` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `report_card_assignments`
--

CREATE TABLE `report_card_assignments` (
  `id` int(11) NOT NULL,
  `report_card_subject_id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `assignment_title` varchar(255) NOT NULL,
  `score` decimal(5,2) NOT NULL,
  `max_score` int(11) NOT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `report_card_subjects`
--

CREATE TABLE `report_card_subjects` (
  `id` int(11) NOT NULL,
  `report_card_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `teacher_name` varchar(255) NOT NULL,
  `average_score` decimal(5,2) NOT NULL,
  `grade_letter` varchar(2) DEFAULT NULL,
  `total_assignments` int(11) DEFAULT 0,
  `completed_assignments` int(11) DEFAULT 0,
  `teacher_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `semester_leaderboards`
--

CREATE TABLE `semester_leaderboards` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `final_rank_points` int(11) NOT NULL,
  `final_rank` int(11) NOT NULL,
  `rank_in_semester` int(11) DEFAULT NULL,
  `total_students` int(11) DEFAULT NULL,
  `class_name` varchar(50) DEFAULT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(14, 63, 5520122053, 'XI-L');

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

--
-- Dumping data untuk tabel `student_achievements`
--

INSERT INTO `student_achievements` (`id`, `student_id`, `achievement_id`, `unlocked_at`) VALUES
(2, 63, 1, '2026-01-17 23:03:49'),
(3, 63, 5, '2026-01-17 23:03:49');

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
(11, 63, 1, '2026-01-13 03:42:20');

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

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_progress`
--

CREATE TABLE `student_progress` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `total_xp` int(11) DEFAULT 0,
  `rank_points` int(11) DEFAULT 0,
  `current_rank` int(11) DEFAULT 1,
  `rank_id` int(11) DEFAULT 1,
  `rank_point_collection` int(11) DEFAULT 0,
  `current_semester_id` int(11) DEFAULT NULL,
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

INSERT INTO `student_progress` (`id`, `student_id`, `total_xp`, `rank_points`, `current_rank`, `rank_id`, `rank_point_collection`, `current_semester_id`, `current_level`, `current_border_id`, `login_streak`, `last_login_date`, `created_at`, `updated_at`) VALUES
(17, 63, 310, 0, 1, 1, 0, 1, 4, 1, 4, '2026-01-18', '2026-01-13 03:42:20', '2026-01-17 23:03:49');

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_progress_backup_20260113`
--

CREATE TABLE `student_progress_backup_20260113` (
  `id` int(11) NOT NULL DEFAULT 0,
  `student_id` int(11) NOT NULL,
  `total_xp` int(11) DEFAULT 0,
  `current_level` int(11) DEFAULT 1,
  `current_border_id` int(11) DEFAULT 1,
  `login_streak` int(11) DEFAULT 0,
  `last_login_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `student_progress_backup_20260113`
--

INSERT INTO `student_progress_backup_20260113` (`id`, `student_id`, `total_xp`, `current_level`, `current_border_id`, `login_streak`, `last_login_date`, `created_at`, `updated_at`) VALUES
(17, 63, 0, 1, 1, 1, '2026-01-13', '2026-01-13 03:42:20', '2026-01-13 03:42:20');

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
  `feedback` text DEFAULT NULL,
  `graded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `submissions`
--

INSERT INTO `submissions` (`id`, `assignment_id`, `student_id`, `submission_text`, `file_path`, `submitted_at`, `score`, `feedback`, `graded_at`) VALUES
(2, 9, 63, NULL, 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/submissions/student_63/assignment_9/696bac3ba58be.pdf', '2026-01-17 15:35:29', 100, NULL, '2026-01-17 15:59:25');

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
(63, 'fer', '$2y$10$P9WqXKlAWMESj5.henx/pOSodmZm48CJDR59AjY/sMPil9Sx5f5cG', 'alyn99801@gmail.com', 'Ferdian Akbar', 'student', '2026-01-13 03:42:13', '2026-01-17 07:10:56', 'aktif', 'https://viqppkrujzgyaenrftvi.supabase.co/storage/v1/object/public/avatars/avatar_63_1768633849.JPG');

-- --------------------------------------------------------

--
-- Struktur dari tabel `xp_conversion_log_backup`
--

CREATE TABLE `xp_conversion_log_backup` (
  `id` int(11) NOT NULL DEFAULT 0,
  `student_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `rank_points_amount` int(11) NOT NULL,
  `points_earned` int(11) NOT NULL,
  `conversion_rate` decimal(5,2) DEFAULT 1.00,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `xp_conversion_log_backup_final`
--

CREATE TABLE `xp_conversion_log_backup_final` (
  `id` int(11) NOT NULL DEFAULT 0,
  `student_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `rank_points_amount` int(11) NOT NULL,
  `points_earned` int(11) NOT NULL,
  `conversion_rate` decimal(5,2) DEFAULT 1.00,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(1, 63, 10, 'Login streak hari ke-4', 'streak', 4, '2026-01-17 23:03:49'),
(2, 63, 50, 'Achievement unlocked: First Step', 'achievement', 1, '2026-01-17 23:03:49'),
(3, 63, 150, 'Achievement unlocked: Perfect Score', 'achievement', 5, '2026-01-17 23:03:49');

-- --------------------------------------------------------

--
-- Struktur dari tabel `xp_transactions_backup`
--

CREATE TABLE `xp_transactions_backup` (
  `id` int(11) NOT NULL DEFAULT 0,
  `student_id` int(11) NOT NULL,
  `rp_amount` int(11) NOT NULL COMMENT 'Rank Points amount',
  `rp_type` enum('seasonal','collection','both') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'both',
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `xp_transactions_backup_final`
--

CREATE TABLE `xp_transactions_backup_final` (
  `id` int(11) NOT NULL DEFAULT 0,
  `student_id` int(11) NOT NULL,
  `rp_amount` int(11) NOT NULL COMMENT 'Rank Points amount',
  `rp_type` enum('seasonal','collection','both') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'both',
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
-- Indeks untuk tabel `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `target_course_id` (`target_course_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_target` (`target_audience`,`target_class`,`target_course_id`),
  ADD KEY `idx_expires` (`expires_at`),
  ADD KEY `idx_pinned` (`is_pinned`,`created_at`);

--
-- Indeks untuk tabel `announcement_reads`
--
ALTER TABLE `announcement_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_read` (`announcement_id`,`user_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_read_at` (`read_at`);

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
-- Indeks untuk tabel `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_start_date` (`start_datetime`),
  ADD KEY `idx_event_type` (`event_type`),
  ADD KEY `idx_course` (`course_id`),
  ADD KEY `idx_reference` (`reference_type`,`reference_id`);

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
-- Indeks untuk tabel `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `recipient_id` (`recipient_id`);

--
-- Indeks untuk tabel `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`student_id`,`course_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indeks untuk tabel `event_participants`
--
ALTER TABLE `event_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_participant` (`event_id`,`user_id`),
  ADD KEY `idx_event` (`event_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indeks untuk tabel `event_reminders`
--
ALTER TABLE `event_reminders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_reminder` (`reminder_datetime`,`is_sent`);

--
-- Indeks untuk tabel `file_categories`
--
ALTER TABLE `file_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent` (`parent_id`);

--
-- Indeks untuk tabel `file_downloads_log`
--
ALTER TABLE `file_downloads_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_material` (`material_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`downloaded_at`);

--
-- Indeks untuk tabel `file_tags`
--
ALTER TABLE `file_tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_name` (`name`);

--
-- Indeks untuk tabel `forum_likes`
--
ALTER TABLE `forum_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`likeable_type`,`likeable_id`,`user_id`),
  ADD KEY `idx_likeable` (`likeable_type`,`likeable_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indeks untuk tabel `forum_posts`
--
ALTER TABLE `forum_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_thread` (`thread_id`),
  ADD KEY `idx_parent` (`parent_post_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indeks untuk tabel `forum_subscriptions`
--
ALTER TABLE `forum_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_subscription` (`thread_id`,`user_id`),
  ADD KEY `idx_thread` (`thread_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indeks untuk tabel `forum_threads`
--
ALTER TABLE `forum_threads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_course` (`course_id`),
  ADD KEY `idx_pinned` (`is_pinned`),
  ADD KEY `idx_last_activity` (`last_activity_at`);
ALTER TABLE `forum_threads` ADD FULLTEXT KEY `idx_search` (`title`,`content`);

--
-- Indeks untuk tabel `friendships`
--
ALTER TABLE `friendships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_friendship` (`user_id`,`friend_id`),
  ADD KEY `idx_user_status` (`user_id`,`status`),
  ADD KEY `idx_friend_status` (`friend_id`,`status`);

--
-- Indeks untuk tabel `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `submission_id` (`submission_id`),
  ADD KEY `idx_submission` (`submission_id`),
  ADD KEY `idx_graded_by` (`graded_by`);

--
-- Indeks untuk tabel `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `fk_materials_uploader` (`uploaded_by`),
  ADD KEY `idx_category` (`category_id`);
ALTER TABLE `materials` ADD FULLTEXT KEY `idx_search` (`title`,`description`);

--
-- Indeks untuk tabel `material_tags`
--
ALTER TABLE `material_tags`
  ADD PRIMARY KEY (`material_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

--
-- Indeks untuk tabel `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation` (`sender_id`,`receiver_id`,`created_at`),
  ADD KEY `idx_unread` (`receiver_id`,`is_read`,`created_at`);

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
-- Indeks untuk tabel `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_course` (`course_id`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `idx_published` (`is_published`);

--
-- Indeks untuk tabel `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `selected_option_id` (`selected_option_id`),
  ADD KEY `idx_attempt` (`attempt_id`),
  ADD KEY `idx_question` (`question_id`);

--
-- Indeks untuk tabel `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_quiz` (`quiz_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indeks untuk tabel `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_quiz` (`quiz_id`),
  ADD KEY `idx_type` (`question_type`);

--
-- Indeks untuk tabel `quiz_question_options`
--
ALTER TABLE `quiz_question_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_question` (`question_id`);

--
-- Indeks untuk tabel `ranks`
--
ALTER TABLE `ranks`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `rank_achievements`
--
ALTER TABLE `rank_achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_rank_semester` (`student_id`,`rank_id`,`semester_id`),
  ADD KEY `semester_id` (`semester_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_rank` (`rank_id`);

--
-- Indeks untuk tabel `report_cards`
--
ALTER TABLE `report_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_semester` (`student_id`,`academic_year_id`,`semester`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_academic_year` (`academic_year_id`),
  ADD KEY `idx_semester` (`semester`),
  ADD KEY `idx_class` (`class_name`);

--
-- Indeks untuk tabel `report_card_assignments`
--
ALTER TABLE `report_card_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_subject` (`report_card_subject_id`),
  ADD KEY `idx_assignment` (`assignment_id`);

--
-- Indeks untuk tabel `report_card_subjects`
--
ALTER TABLE `report_card_subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_card` (`report_card_id`),
  ADD KEY `idx_course` (`course_id`);

--
-- Indeks untuk tabel `semester_leaderboards`
--
ALTER TABLE `semester_leaderboards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_semester` (`semester_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_rank` (`rank_in_semester`);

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
  ADD KEY `idx_total_xp` (`total_xp`),
  ADD KEY `idx_seasonal_xp` (`rank_points`),
  ADD KEY `idx_lifetime_points` (`rank_point_collection`),
  ADD KEY `rank_id` (`rank_id`);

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
-- AUTO_INCREMENT untuk tabel `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `announcement_reads`
--
ALTER TABLE `announcement_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `attendances`
--
ALTER TABLE `attendances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `borders`
--
ALTER TABLE `borders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `calendar_events`
--
ALTER TABLE `calendar_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `course_meetings`
--
ALTER TABLE `course_meetings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT untuk tabel `email_notifications`
--
ALTER TABLE `email_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `event_participants`
--
ALTER TABLE `event_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `event_reminders`
--
ALTER TABLE `event_reminders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `file_categories`
--
ALTER TABLE `file_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `file_downloads_log`
--
ALTER TABLE `file_downloads_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `file_tags`
--
ALTER TABLE `file_tags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `forum_likes`
--
ALTER TABLE `forum_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `forum_posts`
--
ALTER TABLE `forum_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `forum_subscriptions`
--
ALTER TABLE `forum_subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `forum_threads`
--
ALTER TABLE `forum_threads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `friendships`
--
ALTER TABLE `friendships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `grades`
--
ALTER TABLE `grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT untuk tabel `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `quiz_answers`
--
ALTER TABLE `quiz_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `quiz_question_options`
--
ALTER TABLE `quiz_question_options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `ranks`
--
ALTER TABLE `ranks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `rank_achievements`
--
ALTER TABLE `rank_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `report_cards`
--
ALTER TABLE `report_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `report_card_assignments`
--
ALTER TABLE `report_card_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `report_card_subjects`
--
ALTER TABLE `report_card_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `semester_leaderboards`
--
ALTER TABLE `semester_leaderboards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `student_achievements`
--
ALTER TABLE `student_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `student_borders`
--
ALTER TABLE `student_borders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `student_enrollments`
--
ALTER TABLE `student_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `student_progress`
--
ALTER TABLE `student_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT untuk tabel `xp_transactions`
--
ALTER TABLE `xp_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `announcements_ibfk_2` FOREIGN KEY (`target_course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `announcement_reads`
--
ALTER TABLE `announcement_reads`
  ADD CONSTRAINT `announcement_reads_ibfk_1` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `announcement_reads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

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
-- Ketidakleluasaan untuk tabel `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `calendar_events_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `calendar_events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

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
-- Ketidakleluasaan untuk tabel `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD CONSTRAINT `email_notifications_ibfk_1` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `event_participants`
--
ALTER TABLE `event_participants`
  ADD CONSTRAINT `event_participants_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `event_reminders`
--
ALTER TABLE `event_reminders`
  ADD CONSTRAINT `event_reminders_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `calendar_events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_reminders_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `file_categories`
--
ALTER TABLE `file_categories`
  ADD CONSTRAINT `file_categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `file_downloads_log`
--
ALTER TABLE `file_downloads_log`
  ADD CONSTRAINT `file_downloads_log_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `file_downloads_log_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `forum_likes`
--
ALTER TABLE `forum_likes`
  ADD CONSTRAINT `forum_likes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `forum_posts`
--
ALTER TABLE `forum_posts`
  ADD CONSTRAINT `forum_posts_ibfk_1` FOREIGN KEY (`thread_id`) REFERENCES `forum_threads` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `forum_posts_ibfk_2` FOREIGN KEY (`parent_post_id`) REFERENCES `forum_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `forum_posts_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `forum_subscriptions`
--
ALTER TABLE `forum_subscriptions`
  ADD CONSTRAINT `forum_subscriptions_ibfk_1` FOREIGN KEY (`thread_id`) REFERENCES `forum_threads` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `forum_subscriptions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `forum_threads`
--
ALTER TABLE `forum_threads`
  ADD CONSTRAINT `forum_threads_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `forum_threads_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `friendships`
--
ALTER TABLE `friendships`
  ADD CONSTRAINT `friendships_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `friendships_ibfk_2` FOREIGN KEY (`friend_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `grades`
--
ALTER TABLE `grades`
  ADD CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `materials`
--
ALTER TABLE `materials`
  ADD CONSTRAINT `fk_materials_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `materials_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `material_tags`
--
ALTER TABLE `material_tags`
  ADD CONSTRAINT `material_tags_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `material_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `file_tags` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `password_reset_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quizzes_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD CONSTRAINT `quiz_answers_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_answers_ibfk_3` FOREIGN KEY (`selected_option_id`) REFERENCES `quiz_question_options` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD CONSTRAINT `quiz_attempts_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_attempts_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `quiz_questions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `quiz_question_options`
--
ALTER TABLE `quiz_question_options`
  ADD CONSTRAINT `quiz_question_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `rank_achievements`
--
ALTER TABLE `rank_achievements`
  ADD CONSTRAINT `rank_achievements_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rank_achievements_ibfk_2` FOREIGN KEY (`rank_id`) REFERENCES `ranks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rank_achievements_ibfk_3` FOREIGN KEY (`semester_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `report_cards`
--
ALTER TABLE `report_cards`
  ADD CONSTRAINT `report_cards_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_cards_ibfk_2` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_cards_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `report_card_assignments`
--
ALTER TABLE `report_card_assignments`
  ADD CONSTRAINT `report_card_assignments_ibfk_1` FOREIGN KEY (`report_card_subject_id`) REFERENCES `report_card_subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_card_assignments_ibfk_2` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `report_card_subjects`
--
ALTER TABLE `report_card_subjects`
  ADD CONSTRAINT `report_card_subjects_ibfk_1` FOREIGN KEY (`report_card_id`) REFERENCES `report_cards` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_card_subjects_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `semester_leaderboards`
--
ALTER TABLE `semester_leaderboards`
  ADD CONSTRAINT `semester_leaderboards_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `semester_leaderboards_ibfk_2` FOREIGN KEY (`semester_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE;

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
  ADD CONSTRAINT `student_progress_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_progress_ibfk_2` FOREIGN KEY (`rank_id`) REFERENCES `ranks` (`id`);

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
