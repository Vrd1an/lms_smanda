<?php
/**
 * Gamification Helper Class
 * Handles all gamification logic: XP, Levels, Achievements, Borders
 * 
 * @author Antigravity AI
 * @version 1.0
 */

class GamificationHelper
{
    private static $pdo;

    /**
     * Initialize with database connection
     */
    public static function init($pdo)
    {
        self::$pdo = $pdo;
    }

    /**
     * Calculate XP required to START a specific level
     * Level 1 starts at 0 XP
     * Level 2 starts at 100 XP
     * Level 3 starts at 200 XP
     * Formula: (level - 1) * 100
     */
    public static function getXPForLevel($level)
    {
        return ($level - 1) * 100;
    }

    /**
     * Calculate current level based on total XP
     * Formula: 100 XP per level
     * Level 1 = 0-99 XP, Level 2 = 100-199 XP, Level 3 = 200-299 XP, etc.
     */
    public static function calculateLevel($total_xp)
    {
        // Level 1 starts at 0 XP
        // Level 2 starts at 100 XP
        // Level 3 starts at 200 XP
        // Formula: Level = floor(total_xp / 100) + 1
        return floor($total_xp / 100) + 1;
    }

    /**
     * Get XP progress for current level (percentage)
     */
    public static function getLevelProgress($total_xp, $current_level)
    {
        $current_level_xp = self::getXPForLevel($current_level);
        $next_level_xp = self::getXPForLevel($current_level + 1);
        $xp_in_level = $total_xp - $current_level_xp;
        $xp_needed = $next_level_xp - $current_level_xp;

        return min(100, ($xp_in_level / $xp_needed) * 100);
    }

    /**
     * Award XP to a student
     * 
     * @param int $student_id Student user ID
     * @param int $xp_amount Amount of XP to award
     * @param string $reason Reason for XP award
     * @param string $reference_type Type of reference (submission, grade, etc)
     * @param int $reference_id ID of reference object
     * @return bool Success status
     */
    public static function awardXP($student_id, $xp_amount, $reason, $reference_type = null, $reference_id = null)
    {
        try {
            // Ensure student progress exists
            self::ensureStudentProgress($student_id);

            // Record XP transaction
            $stmt = self::$pdo->prepare("
                INSERT INTO xp_transactions 
                (student_id, xp_amount, reason, reference_type, reference_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$student_id, $xp_amount, $reason, $reference_type, $reference_id]);

            // Update total XP
            $stmt = self::$pdo->prepare("
                UPDATE student_progress 
                SET total_xp = total_xp + ?,
                    updated_at = NOW()
                WHERE student_id = ?
            ");
            $stmt->execute([$xp_amount, $student_id]);

            // Get new total XP
            $stmt = self::$pdo->prepare("SELECT total_xp FROM student_progress WHERE student_id = ?");
            $stmt->execute([$student_id]);
            $progress = $stmt->fetch();

            // Calculate new level
            $new_level = self::calculateLevel($progress['total_xp']);

            // Update level if changed
            $stmt = self::$pdo->prepare("
                UPDATE student_progress 
                SET current_level = ?
                WHERE student_id = ?
            ");
            $stmt->execute([$new_level, $student_id]);

            // Check for new achievements
            self::checkAchievements($student_id);

            return true;
        } catch (PDOException $e) {
            error_log("GamificationHelper::awardXP Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Ensure student has a progress record
     */
    private static function ensureStudentProgress($student_id)
    {
        $stmt = self::$pdo->prepare("SELECT id FROM student_progress WHERE student_id = ?");
        $stmt->execute([$student_id]);

        if (!$stmt->fetch()) {
            // Create new progress record with default bronze border
            $stmt = self::$pdo->prepare("
                INSERT INTO student_progress (student_id, total_xp, current_level, current_border_id)
                VALUES (?, 0, 1, 1)
            ");
            $stmt->execute([$student_id]);

            // Unlock bronze border by default
            $stmt = self::$pdo->prepare("
                INSERT IGNORE INTO student_borders (student_id, border_id)
                VALUES (?, 1)
            ");
            $stmt->execute([$student_id]);
        }
    }

    /**
     * Get student's current progress
     */
    public static function getStudentProgress($student_id)
    {
        $stmt = self::$pdo->prepare("
            SELECT sp.*, b.display_name as border_name, b.css_gradient
            FROM student_progress sp
            LEFT JOIN borders b ON b.id = sp.current_border_id
            WHERE sp.student_id = ?
        ");
        $stmt->execute([$student_id]);
        $progress = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$progress) {
            // Initialize if not exists
            self::ensureStudentProgress($student_id); // Use existing ensureStudentProgress
            return self::getStudentProgress($student_id);
        }

        // Calculate level from XP using the existing calculateLevel function
        $current_level = self::calculateLevel($progress['total_xp']);

        // Update level in DB if it has changed
        if ($current_level != $progress['current_level']) {
            $stmt = self::$pdo->prepare("UPDATE student_progress SET current_level = ? WHERE student_id = ?");
            $stmt->execute([$current_level, $student_id]);
            $progress['current_level'] = $current_level; // Update the fetched array
        }

        // Add calculated fields for UI
        $progress['xp_for_next_level'] = self::getXPForLevel($progress['current_level'] + 1);
        $progress['xp_for_current_level'] = self::getXPForLevel($progress['current_level']);
        $progress['level_progress'] = self::getLevelProgress($progress['total_xp'], $progress['current_level']);

        return $progress;
    }

    /**
     * Update login streak
     */
    public static function updateLoginStreak($student_id)
    {
        self::ensureStudentProgress($student_id);

        $stmt = self::$pdo->prepare("
            SELECT login_streak, last_login_date 
            FROM student_progress 
            WHERE student_id = ?
        ");
        $stmt->execute([$student_id]);
        $progress = $stmt->fetch();

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        if ($progress['last_login_date'] == $yesterday) {
            // Continue streak
            $new_streak = $progress['login_streak'] + 1;
            $xp_award = 10; // Base XP for daily login

            // Bonus XP for milestones
            if ($new_streak % 7 == 0)
                $xp_award += 50; // Weekly bonus
            if ($new_streak % 30 == 0)
                $xp_award += 200; // Monthly bonus

            self::awardXP($student_id, $xp_award, "Login streak hari ke-$new_streak", 'streak', $new_streak);

            $stmt = self::$pdo->prepare("
                UPDATE student_progress 
                SET login_streak = ?, last_login_date = ?
                WHERE student_id = ?
            ");
            $stmt->execute([$new_streak, $today, $student_id]);
        } elseif ($progress['last_login_date'] != $today) {
            // Reset streak
            $stmt = self::$pdo->prepare("
                UPDATE student_progress 
                SET login_streak = 1, last_login_date = ?
                WHERE student_id = ?
            ");
            $stmt->execute([$today, $student_id]);
        }
        // If last_login_date == today, do nothing (already logged in today)
    }

    /**
     * Award XP based on grade score (0-100)
     * 
     * @param int $student_id Student ID
     * @param int $score Numeric score (0-100)
     * @param string $assignment_title Assignment title for reason
     * @param int $submission_id Submission ID for reference
     * @return int XP awarded
     */
    public static function awardXPForGrade($student_id, $score, $assignment_title, $submission_id)
    {
        $xp = 0;
        $grade_label = '';

        // XP based on score ranges
        if ($score >= 90) {
            $xp = 100;
            $grade_label = 'A';
        } elseif ($score >= 80) {
            $xp = 75;
            $grade_label = 'B';
        } elseif ($score >= 70) {
            $xp = 50;
            $grade_label = 'C';
        } elseif ($score >= 60) {
            $xp = 25;
            $grade_label = 'D';
        }
        // Below 60 gets no XP

        if ($xp > 0) {
            $reason = "Mendapat nilai $score ($grade_label) untuk tugas '$assignment_title'";
            self::awardXP($student_id, $xp, $reason, 'grade', $submission_id);
        }

        return $xp;
    }

    /**
     * Check and unlock achievements for a student
     */
    public static function checkAchievements($student_id)
    {
        // Get all active achievements
        $stmt = self::$pdo->prepare("SELECT * FROM achievements WHERE is_active = 1");
        $stmt->execute();
        $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($achievements as $achievement) {
            // Check if already unlocked
            $stmt = self::$pdo->prepare("
                SELECT id FROM student_achievements 
                WHERE student_id = ? AND achievement_id = ?
            ");
            $stmt->execute([$student_id, $achievement['id']]);

            if ($stmt->fetch())
                continue; // Already unlocked

            // Check condition
            $unlocked = false;

            switch ($achievement['condition_type']) {
                case 'submission_count':
                    $stmt = self::$pdo->prepare("
                        SELECT COUNT(*) as count FROM submissions 
                        WHERE student_id = ? AND submitted_at IS NOT NULL
                    ");
                    $stmt->execute([$student_id]);
                    $count = $stmt->fetch()['count'];
                    $unlocked = ($count >= $achievement['condition_value']);
                    break;

                case 'perfect_score':
                    $stmt = self::$pdo->prepare("
                        SELECT COUNT(*) as count FROM submissions 
                        WHERE student_id = ? AND score = 100
                    ");
                    $stmt->execute([$student_id]);
                    $count = $stmt->fetch()['count'];
                    $unlocked = ($count >= $achievement['condition_value']);
                    break;

                case 'login_streak':
                    $stmt = self::$pdo->prepare("
                        SELECT login_streak FROM student_progress WHERE student_id = ?
                    ");
                    $stmt->execute([$student_id]);
                    $streak = $stmt->fetch()['login_streak'];
                    $unlocked = ($streak >= $achievement['condition_value']);
                    break;

                // Add more condition types as needed
            }

            if ($unlocked) {
                // Unlock achievement
                $stmt = self::$pdo->prepare("
                    INSERT INTO student_achievements (student_id, achievement_id)
                    VALUES (?, ?)
                ");
                $stmt->execute([$student_id, $achievement['id']]);

                // Award XP reward
                if ($achievement['xp_reward'] > 0) {
                    self::awardXP(
                        $student_id,
                        $achievement['xp_reward'],
                        "Achievement unlocked: {$achievement['display_name']}",
                        'achievement',
                        $achievement['id']
                    );
                }
            }
        }
    }

    /**
     * Unlock a border for a student
     */
    public static function unlockBorder($student_id, $border_id)
    {
        try {
            // Get border info
            $stmt = self::$pdo->prepare("SELECT * FROM borders WHERE id = ?");
            $stmt->execute([$border_id]);
            $border = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$border)
                return ['success' => false, 'message' => 'Border tidak ditemukan'];

            // Check if already unlocked
            $stmt = self::$pdo->prepare("
                SELECT id FROM student_borders 
                WHERE student_id = ? AND border_id = ?
            ");
            $stmt->execute([$student_id, $border_id]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Border sudah dimiliki'];
            }

            // Check XP requirement
            $progress = self::getStudentProgress($student_id);
            if ($progress['total_xp'] < $border['xp_cost']) {
                return ['success' => false, 'message' => 'XP tidak cukup'];
            }

            // Check level requirement
            if ($progress['current_level'] < $border['unlock_level']) {
                return ['success' => false, 'message' => 'Level belum mencukupi'];
            }

            // Deduct XP
            $stmt = self::$pdo->prepare("
                UPDATE student_progress 
                SET total_xp = total_xp - ?
                WHERE student_id = ?
            ");
            $stmt->execute([$border['xp_cost'], $student_id]);

            // Unlock border
            $stmt = self::$pdo->prepare("
                INSERT INTO student_borders (student_id, border_id)
                VALUES (?, ?)
            ");
            $stmt->execute([$student_id, $border_id]);

            // Record transaction
            $stmt = self::$pdo->prepare("
                INSERT INTO xp_transactions 
                (student_id, xp_amount, reason, reference_type, reference_id)
                VALUES (?, ?, ?, 'border_purchase', ?)
            ");
            $stmt->execute([$student_id, -$border['xp_cost'], "Membeli border: {$border['display_name']}", $border_id]);

            return ['success' => true, 'message' => 'Border berhasil dibeli!'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Terjadi kesalahan'];
        }
    }

    /**
     * Set active border for student
     */
    public static function setActiveBorder($student_id, $border_id)
    {
        // Check if student owns this border
        $stmt = self::$pdo->prepare("
            SELECT id FROM student_borders 
            WHERE student_id = ? AND border_id = ?
        ");
        $stmt->execute([$student_id, $border_id]);

        if (!$stmt->fetch()) {
            return false; // Student doesn't own this border
        }

        // Set as active
        $stmt = self::$pdo->prepare("
            UPDATE student_progress 
            SET current_border_id = ?
            WHERE student_id = ?
        ");
        $stmt->execute([$border_id, $student_id]);

        return true;
    }

    /**
     * Get leaderboard (top students by XP)
     */
    public static function getLeaderboard($limit = 50, $class = null)
    {
        $limit = (int) $limit; // Ensure integer

        if ($class) {
            $stmt = self::$pdo->prepare("
                SELECT 
                    sp.student_id,
                    sp.total_xp,
                    sp.current_level,
                    u.full_name,
                    s.class,
                    b.display_name as border_name,
                    b.css_gradient
                FROM student_progress sp
                JOIN users u ON u.id = sp.student_id
                JOIN students s ON s.user_id = sp.student_id
                LEFT JOIN borders b ON b.id = sp.current_border_id
                WHERE s.class = ?
                ORDER BY sp.total_xp DESC
                LIMIT $limit
            ");
            $stmt->execute([$class]);
        } else {
            $stmt = self::$pdo->prepare("
                SELECT 
                    sp.student_id,
                    sp.total_xp,
                    sp.current_level,
                    u.full_name,
                    s.class,
                    b.display_name as border_name,
                    b.css_gradient
                FROM student_progress sp
                JOIN users u ON u.id = sp.student_id
                JOIN students s ON s.user_id = sp.student_id
                LEFT JOIN borders b ON b.id = sp.current_border_id
                ORDER BY sp.total_xp DESC
                LIMIT $limit
            ");
            $stmt->execute();
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
