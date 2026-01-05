-- ========================================
-- GAMIFICATION SYSTEM - DATABASE SCHEMA
-- ========================================
-- Run this script to add gamification features to your LMS
-- Author: Antigravity AI
-- Date: 2025-12-31
-- ========================================

-- Table: student_progress
-- Tracks each student's XP, level, and current border
CREATE TABLE IF NOT EXISTS student_progress (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL UNIQUE,
    total_xp INT DEFAULT 0,
    current_level INT DEFAULT 1,
    current_border_id INT DEFAULT 1,
    login_streak INT DEFAULT 0,
    last_login_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_total_xp (total_xp DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: xp_transactions
-- Logs every XP gain/loss for transparency and analytics
CREATE TABLE IF NOT EXISTS xp_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    xp_amount INT NOT NULL,
    reason VARCHAR(255),
    reference_type VARCHAR(50), -- 'submission', 'attendance', 'grade', 'streak', 'achievement'
    reference_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_created_at (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: borders
-- Available profile borders that students can unlock
CREATE TABLE IF NOT EXISTS borders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    description TEXT,
    xp_cost INT NOT NULL DEFAULT 0,
    rarity VARCHAR(50) DEFAULT 'common', -- 'common', 'rare', 'epic', 'legendary'
    css_gradient VARCHAR(255), -- CSS gradient for border styling
    unlock_level INT DEFAULT 1,
    is_active BOOLEAN DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: student_borders
-- Tracks which borders each student has unlocked
CREATE TABLE IF NOT EXISTS student_borders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    border_id INT NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (border_id) REFERENCES borders(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_border (student_id, border_id),
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: achievements
-- Defines available achievements students can earn
CREATE TABLE IF NOT EXISTS achievements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(100), -- Font Awesome icon class
    xp_reward INT DEFAULT 0,
    condition_type VARCHAR(50), -- 'submission_count', 'perfect_score', 'streak', 'attendance_count', etc.
    condition_value INT,
    is_active BOOLEAN DEFAULT 1,
    rarity VARCHAR(50) DEFAULT 'common',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: student_achievements
-- Tracks which achievements each student has unlocked
CREATE TABLE IF NOT EXISTS student_achievements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    achievement_id INT NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_achievement (student_id, achievement_id),
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- SUCCESS MESSAGE
-- ========================================
SELECT 'Gamification tables created successfully!' AS status;
