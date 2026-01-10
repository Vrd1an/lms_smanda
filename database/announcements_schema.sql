-- ========================================
-- ANNOUNCEMENTS/BROADCAST SYSTEM
-- Sistem pengumuman untuk komunikasi
-- ========================================

-- Table: announcements
-- Menyimpan pengumuman dari admin/guru
CREATE TABLE IF NOT EXISTS announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('General', 'Course', 'Class', 'Event', 'Urgent') DEFAULT 'General',
    target_audience ENUM('All', 'Students', 'Teachers', 'Admins', 'Specific_Class', 'Specific_Course') DEFAULT 'All',
    target_class VARCHAR(50) DEFAULT NULL,
    target_course_id INT DEFAULT NULL,
    is_pinned TINYINT(1) DEFAULT 0,
    is_urgent TINYINT(1) DEFAULT 0,
    expires_at DATETIME DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (target_course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_created_at (created_at DESC),
    INDEX idx_type (type),
    INDEX idx_target (target_audience, target_class, target_course_id),
    INDEX idx_expires (expires_at),
    INDEX idx_pinned (is_pinned DESC, created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: announcement_reads
-- Tracking siapa yang sudah membaca pengumuman
CREATE TABLE IF NOT EXISTS announcement_reads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    announcement_id INT NOT NULL,
    user_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_read (announcement_id, user_id),
    INDEX idx_user (user_id),
    INDEX idx_read_at (read_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
