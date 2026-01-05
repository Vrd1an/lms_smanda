<?php
require_once __DIR__ . '/includes/EmailHelper.php';
require_once __DIR__ . '/config/database.php';

echo "[Deadline Checker] Started at " . date('Y-m-d H:i:s') . "\n";

try {
    // 1. Ambil tugas yang deadline-nya antara sekarang dan 2 hari ke depan
    // Dan status masih 'open' (bukan deadline lewat)
    $query = "
        SELECT a.id, a.course_id, a.title, a.due_date, c.course_name 
        FROM assignments a
        JOIN courses c ON c.id = a.course_id
        WHERE a.due_date > NOW() 
        AND a.due_date <= DATE_ADD(NOW(), INTERVAL 2 DAY)
    ";

    $stmt = $pdo->query($query);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "[Deadline Checker] Found " . count($assignments) . " assignments nearing deadline.\n";

    foreach ($assignments as $assignment) {
        $assignmentId = $assignment['id'];
        $courseId = $assignment['course_id'];

        // 2. Ambil siswa yang course ini TAPI belum submit
        $studentQuery = "
            SELECT u.id, u.full_name, u.email 
            FROM enrollments e
            JOIN users u ON u.id = e.student_id
            WHERE e.course_id = ?
            AND u.id NOT IN (
                SELECT sub.student_id 
                FROM submissions sub 
                WHERE sub.assignment_id = ?
            )
        ";

        $stmtStudents = $pdo->prepare($studentQuery);
        $stmtStudents->execute([$courseId, $assignmentId]);
        $students = $stmtStudents->fetchAll(PDO::FETCH_ASSOC);

        echo "  - Assignment #$assignmentId: " . count($students) . " pending students.\n";

        foreach ($students as $student) {
            // 3. Cek apakah sudah pernah dikirim reminder untuk tugas ini
            $checkLog = $pdo->prepare("
                SELECT id FROM email_notifications 
                WHERE recipient_id = ? 
                AND notification_type = 'deadline_reminder' 
                AND reference_id = ? 
                AND reference_type = 'assignment'
            ");
            $checkLog->execute([$student['id'], $assignmentId]);

            if ($checkLog->rowCount() == 0) {
                // Kirim Email
                $loginLink = 'http://localhost/lms/login.php';

                $sent = EmailHelper::sendDeadlineReminderNotification(
                    $student['email'],
                    $student['full_name'],
                    $assignment['course_name'],
                    $assignment['title'],
                    $assignment['due_date'],
                    $loginLink,
                    $student['id'],
                    $assignmentId
                );

                if ($sent) {
                    echo "    -> Reminder sent to {$student['email']}\n";
                } else {
                    echo "    -> Failed to send to {$student['email']}\n";
                }
            } else {
                echo "    -> Reminder already sent to {$student['email']}\n";
            }
        }
    }

} catch (PDOException $e) {
    echo "[Error] Database error: " . $e->getMessage() . "\n";
}

echo "[Deadline Checker] Finished at " . date('Y-m-d H:i:s') . "\n";
