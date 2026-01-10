-- Email Notification System Database Schema

-- Notifications log table
CREATE TABLE IF NOT EXISTS notifications_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    notification_type VARCHAR(50) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    related_id INT,
    related_type VARCHAR(50),
    is_sent BOOLEAN DEFAULT FALSE,
    sent_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_type (user_id, notification_type),
    INDEX idx_sent (is_sent, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notification preferences table
CREATE TABLE IF NOT EXISTS notification_preferences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    new_material BOOLEAN DEFAULT TRUE,
    new_assignment BOOLEAN DEFAULT TRUE,
    assignment_deadline BOOLEAN DEFAULT TRUE,
    assignment_graded BOOLEAN DEFAULT TRUE,
    attendance_opened BOOLEAN DEFAULT TRUE,
    attendance_closing BOOLEAN DEFAULT TRUE,
    friend_request BOOLEAN DEFAULT TRUE,
    friend_accepted BOOLEAN DEFAULT TRUE,
    new_message BOOLEAN DEFAULT TRUE,
    student_submitted BOOLEAN DEFAULT TRUE,
    student_attended BOOLEAN DEFAULT TRUE,
    weekly_report BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create default preferences for existing users
INSERT INTO notification_preferences (user_id)
SELECT id FROM users
WHERE id NOT IN (SELECT user_id FROM notification_preferences);
