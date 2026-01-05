-- ========================================
-- GAMIFICATION SYSTEM - SEED DATA
-- ========================================
-- Default Borders and Achievements
-- Run this AFTER gamification_schema.sql
-- ========================================

-- ========================================
-- SEED: Default Borders
-- ========================================

INSERT INTO borders (name, display_name, description, xp_cost, rarity, css_gradient, unlock_level, sort_order) VALUES
('bronze', 'Bronze Frame', 'Frame dasar untuk semua siswa', 0, 'common', 'linear-gradient(135deg, #cd7f32, #b87333)', 1, 1),
('silver', 'Silver Frame', 'Frame perak yang elegan', 500, 'common', 'linear-gradient(135deg, #c0c0c0, #a8a8a8)', 5, 2),
('gold', 'Gold Frame', 'Frame emas yang mewah', 1500, 'rare', 'linear-gradient(135deg, #ffd700, #ffed4e)', 10, 3),
('platinum', 'Platinum Frame', 'Frame platinum eksklusif', 3000, 'epic', 'linear-gradient(135deg, #e5e4e2, #d4d4d4)', 15, 4),
('diamond', 'Diamond Frame', 'Frame berlian yang berkilau', 5000, 'epic', 'linear-gradient(135deg, #b9f2ff, #00d4ff)', 20, 5),
('emerald', 'Emerald Frame', 'Frame zamrud yang langka', 7500, 'legendary', 'linear-gradient(135deg, #50c878, #3cb371)', 25, 6),
('ruby', 'Ruby Frame', 'Frame ruby yang memukau', 10000, 'legendary', 'linear-gradient(135deg, #e0115f, #c21e56)', 30, 7),
('rainbow', 'Rainbow Frame', 'Frame pelangi legendaris', 15000, 'legendary', 'linear-gradient(135deg, #ff0000, #ff7f00, #ffff00, #00ff00, #0000ff, #4b0082, #9400d3)', 40, 8),
('galaxy', 'Galaxy Frame', 'Frame galaksi ultimate', 25000, 'legendary', 'linear-gradient(135deg, #2c003e, #6a0572, #ab83a1)', 50, 9);

-- ========================================
-- SEED: Default Achievements
-- ========================================

INSERT INTO achievements (name, display_name, description, icon, xp_reward, condition_type, condition_value, rarity, sort_order) VALUES
-- Submission Achievements
('first_step', 'First Step', 'Kumpulkan tugas pertama kamu', 'fa-flag-checkered', 50, 'submission_count', 1, 'common', 1),
('dedicated_student', 'Dedicated Student', 'Kumpulkan 10 tugas', 'fa-book', 100, 'submission_count', 10, 'common', 2),
('assignment_master', 'Assignment Master', 'Kumpulkan 25 tugas', 'fa-graduation-cap', 200, 'submission_count', 25, 'rare', 3),
('homework_hero', 'Homework Hero', 'Kumpulkan 50 tugas', 'fa-trophy', 500, 'submission_count', 50, 'epic', 4),

-- Grade Achievements
('perfect_score', 'Perfect Score', 'Dapatkan nilai 100', 'fa-star', 150, 'perfect_score', 1, 'rare', 5),
('straight_a', 'Straight A Student', 'Dapatkan 5 nilai A berturut-turut', 'fa-medal', 300, 'consecutive_a', 5, 'epic', 6),
('honor_student', 'Honor Student', 'Dapatkan 10 nilai A', 'fa-crown', 500, 'grade_a_count', 10, 'legendary', 7),

-- Attendance Achievements
('never_late', 'Never Late', 'Hadir 10 kali berturut-turut', 'fa-clock', 100, 'attendance_streak', 10, 'common', 8),
('perfect_attendance', 'Perfect Attendance', 'Hadir 30 kali berturut-turut', 'fa-calendar-check', 300, 'attendance_streak', 30, 'epic', 9),

-- Streak Achievements
('week_warrior', 'Week Warrior', 'Login 7 hari berturut-turut', 'fa-fire', 100, 'login_streak', 7, 'common', 10),
('month_master', 'Month Master', 'Login 30 hari berturut-turut', 'fa-calendar-alt', 500, 'login_streak', 30, 'legendary', 11),

-- Speed Achievements
('early_bird', 'Early Bird', 'Kumpulkan tugas 3 hari sebelum deadline', 'fa-dove', 75, 'early_submission', 3, 'common', 12),
('speed_demon', 'Speed Demon', 'Kumpulkan 5 tugas lebih dari 5 hari sebelum deadline', 'fa-bolt', 250, 'early_submission_count', 5, 'rare', 13),

-- Leaderboard Achievements
('top_ten', 'Top 10', 'Masuk 10 besar leaderboard', 'fa-ranking-star', 200, 'leaderboard_rank', 10, 'rare', 14),
('top_three', 'Top 3', 'Masuk 3 besar leaderboard', 'fa-podium', 500, 'leaderboard_rank', 3, 'epic', 15),
('number_one', 'Number One', 'Peringkat 1 di leaderboard', 'fa-trophy', 1000, 'leaderboard_rank', 1, 'legendary', 16);

-- ========================================
-- SUCCESS MESSAGE
-- ========================================
SELECT 'Borders and Achievements seeded successfully!' AS status;
SELECT COUNT(*) AS total_borders FROM borders;
SELECT COUNT(*) AS total_achievements FROM achievements;
