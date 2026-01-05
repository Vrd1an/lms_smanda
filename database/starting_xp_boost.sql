-- ========================================
-- STARTING XP BOOST FOR EXISTING STUDENTS
-- ========================================
-- Run this ONCE after gamification_schema.sql and gamification_seeds.sql
-- This gives fair starting XP to Kelas 11 & 12
-- ========================================

-- Step 1: Ensure all students have progress records
INSERT INTO student_progress (student_id, total_xp, current_level, current_border_id)
SELECT 
    u.id,
    0,
    1,
    1
FROM users u
WHERE u.role = 'student'
AND NOT EXISTS (
    SELECT 1 FROM student_progress sp WHERE sp.student_id = u.id
);

-- Step 2: Give starting XP boost based on class
UPDATE student_progress sp
JOIN students s ON s.user_id = sp.student_id
SET 
    sp.total_xp = CASE 
        -- Kelas 10: Start from 0 (default)
        WHEN s.class LIKE '%10%' OR s.class LIKE 'X%' THEN 0
        
        -- Kelas 11: Start with 2000 XP (approximately Level 11)
        WHEN s.class LIKE '%11%' OR s.class LIKE 'XI%' THEN 2000
        
        -- Kelas 12: Start with 5000 XP (approximately Level 19)
        WHEN s.class LIKE '%12%' OR s.class LIKE 'XII%' THEN 5000
        
        -- Default: 0 XP
        ELSE 0
    END,
    sp.current_level = CASE 
        WHEN s.class LIKE '%10%' OR s.class LIKE 'X%' THEN 1
        WHEN s.class LIKE '%11%' OR s.class LIKE 'XI%' THEN 11
        WHEN s.class LIKE '%12%' OR s.class LIKE 'XII%' THEN 19
        ELSE 1
    END,
    sp.updated_at = NOW()
WHERE sp.total_xp = 0; -- Only update students who haven't earned XP yet

-- Step 3: Ensure all students have bronze border unlocked
INSERT IGNORE INTO student_borders (student_id, border_id)
SELECT u.id, 1
FROM users u
WHERE u.role = 'student';

-- Step 4: Record the XP boost in transactions for transparency
INSERT INTO xp_transactions (student_id, xp_amount, reason, reference_type)
SELECT 
    sp.student_id,
    sp.total_xp,
    CONCAT('Starting XP Boost untuk Kelas ', s.class),
    'initial_boost'
FROM student_progress sp
JOIN students s ON s.user_id = sp.student_id
WHERE sp.total_xp > 0
AND NOT EXISTS (
    SELECT 1 FROM xp_transactions xt 
    WHERE xt.student_id = sp.student_id 
    AND xt.reference_type = 'initial_boost'
);

-- ========================================
-- VERIFICATION QUERIES
-- ========================================

-- Check XP distribution by class
SELECT 
    s.class,
    COUNT(*) as total_students,
    AVG(sp.total_xp) as avg_xp,
    AVG(sp.current_level) as avg_level,
    MIN(sp.total_xp) as min_xp,
    MAX(sp.total_xp) as max_xp
FROM student_progress sp
JOIN students s ON s.user_id = sp.student_id
GROUP BY s.class
ORDER BY s.class;

-- Show sample students with their XP
SELECT 
    u.full_name,
    s.class,
    sp.total_xp,
    sp.current_level,
    b.display_name as current_border
FROM student_progress sp
JOIN users u ON u.id = sp.student_id
JOIN students s ON s.user_id = sp.student_id
LEFT JOIN borders b ON b.id = sp.current_border_id
ORDER BY s.class, sp.total_xp DESC
LIMIT 20;

SELECT 'Starting XP Boost applied successfully!' AS status;
