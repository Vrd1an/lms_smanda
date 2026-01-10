-- ========================================
-- REPORT CARDS SYSTEM - DATABASE SCHEMA
-- Sistem Raport Semester untuk SMA
-- ========================================

-- Table: report_cards
-- Menyimpan raport semester siswa
CREATE TABLE IF NOT EXISTS report_cards (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Ganjil', 'Genap') NOT NULL,
    class_name VARCHAR(50) NOT NULL,
    total_courses INT DEFAULT 0,
    average_score DECIMAL(5,2) DEFAULT 0.00,
    rank_in_class INT DEFAULT NULL,
    total_students_in_class INT DEFAULT NULL,
    status ENUM('Draft', 'Published', 'Finalized') DEFAULT 'Draft',
    notes TEXT DEFAULT NULL,
    homeroom_teacher_notes TEXT DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    UNIQUE KEY unique_student_semester (student_id, academic_year_id, semester),
    INDEX idx_student_id (student_id),
    INDEX idx_academic_year (academic_year_id),
    INDEX idx_semester (semester),
    INDEX idx_class (class_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: report_card_subjects
-- Menyimpan nilai per mata pelajaran dalam raport
CREATE TABLE IF NOT EXISTS report_card_subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_card_id INT NOT NULL,
    course_id INT NOT NULL,
    course_name VARCHAR(255) NOT NULL,
    teacher_name VARCHAR(255) NOT NULL,
    average_score DECIMAL(5,2) NOT NULL,
    grade_letter VARCHAR(2) DEFAULT NULL, -- A, A-, B+, B, B-, C+, C, C-, D, E
    total_assignments INT DEFAULT 0,
    completed_assignments INT DEFAULT 0,
    teacher_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_card_id) REFERENCES report_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_report_card (report_card_id),
    INDEX idx_course (course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: report_card_assignments
-- Detail tugas-tugas yang masuk ke dalam raport
CREATE TABLE IF NOT EXISTS report_card_assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_card_subject_id INT NOT NULL,
    assignment_id INT NOT NULL,
    assignment_title VARCHAR(255) NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    max_score INT NOT NULL,
    submitted_at TIMESTAMP NULL,
    FOREIGN KEY (report_card_subject_id) REFERENCES report_card_subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    INDEX idx_report_subject (report_card_subject_id),
    INDEX idx_assignment (assignment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Function untuk menghitung predikat nilai
-- A: 90-100, B: 80-89, C: 70-79, D: 60-69, E: <60
