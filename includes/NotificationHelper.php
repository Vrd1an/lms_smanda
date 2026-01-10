<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * NotificationHelper - Centralized Email Notification Management
 * Handles all email notifications for the LMS
 */

class NotificationHelper
{
    private static $pdo;

    /**
     * Initialize the notification system
     */
    public static function init($pdo)
    {
        self::$pdo = $pdo;
    }

    /**
     * Check if user wants this notification type
     */
    private static function checkPreferences($userId, $type)
    {
        $stmt = self::$pdo->prepare("
            SELECT $type FROM notification_preferences WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $pref = $stmt->fetch();

        // If no preferences set, create default (all enabled)
        if (!$pref) {
            $stmt = self::$pdo->prepare("INSERT INTO notification_preferences (user_id) VALUES (?)");
            $stmt->execute([$userId]);
            return true;
        }

        return (bool) $pref[$type];
    }

    /**
     * Log notification to database
     */
    private static function logNotification($userId, $type, $subject, $message, $relatedId = null, $relatedType = null)
    {
        $stmt = self::$pdo->prepare("
            INSERT INTO notifications_log 
            (user_id, notification_type, subject, message, related_id, related_type, is_sent, sent_at)
            VALUES (?, ?, ?, ?, ?, ?, TRUE, NOW())
        ");
        $stmt->execute([$userId, $type, $subject, $message, $relatedId, $relatedType]);
    }

    /**
     * Send email notification using PHPMailer
     */
    private static function sendEmail($userId, $subject, $htmlBody)
    {
        // Get user email
        $stmt = self::$pdo->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || empty($user['email'])) {
            return false;
        }

        try {
            $mail = new PHPMailer(true);

            // SMTP Configuration
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'elmsmanda121@gmail.com';
            $mail->Password = 'zdvcvzjszecpudyt';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->Timeout = 15;

            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            // Email settings
            $mail->setFrom('elmsmanda121@gmail.com', 'LMS SMAN 2 Cianjur');
            $mail->addAddress($user['email'], $user['full_name']);
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;

            return $mail->send();
        } catch (\Exception $e) {
            error_log("Email send failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get email template
     */
    private static function getTemplate($title, $content, $actionUrl = null, $actionText = null)
    {
        $actionButton = '';
        if ($actionUrl && $actionText) {
            $actionButton = "
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$actionUrl' style='background: #4e73df; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: 600;'>
                        $actionText
                    </a>
                </div>
            ";
        }

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background: #f4f4f4;'>
            <div style='max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <!-- Header -->
                <div style='background: linear-gradient(135deg, #667eea, #764ba2); padding: 30px; text-align: center;'>
                    <h1 style='color: white; margin: 0; font-size: 24px;'>📚 Learning Management System</h1>
                </div>
                
                <!-- Content -->
                <div style='padding: 30px;'>
                    <h2 style='color: #2d3748; margin-top: 0;'>$title</h2>
                    <div style='color: #4a5568; font-size: 15px;'>
                        $content
                    </div>
                    $actionButton
                </div>
                
                <!-- Footer -->
                <div style='background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e3e6f0;'>
                    <p style='margin: 0; color: #6c757d; font-size: 13px;'>
                        Ini adalah email otomatis dari LMS. Jangan balas email ini.
                    </p>
                    <p style='margin: 10px 0 0 0; color: #6c757d; font-size: 13px;'>
                        © 2026 Learning Management System
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    // ==================== STUDENT NOTIFICATIONS ====================

    /**
     * Notify students when new material is uploaded
     */
    public static function notifyNewMaterial($courseId, $materialTitle)
    {
        // Get course info
        $stmt = self::$pdo->prepare("
            SELECT c.course_name as name, u.full_name as teacher_name 
            FROM courses c 
            JOIN users u ON u.id = c.teacher_id 
            WHERE c.id = ?
        ");
        $stmt->execute([$courseId]);
        $course = $stmt->fetch();

        // Get enrolled students
        $stmt = self::$pdo->prepare("
            SELECT u.id, u.email, u.full_name 
            FROM enrollments e
            JOIN users u ON u.id = e.student_id
            WHERE e.course_id = ?
        ");
        $stmt->execute([$courseId]);
        $students = $stmt->fetchAll();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';

        foreach ($students as $student) {
            if (!self::checkPreferences($student['id'], 'new_material'))
                continue;

            $subject = "📚 Materi Baru: {$course['name']}";
            $content = "
                <p>Halo <strong>{$student['full_name']}</strong>,</p>
                <p><strong>{$course['teacher_name']}</strong> telah mengupload materi baru:</p>
                <div style='background: #f8f9fc; padding: 15px; border-radius: 8px; margin: 15px 0;'>
                    <strong style='color: #4e73df;'>📄 {$materialTitle}</strong><br>
                    <span style='color: #6c757d; font-size: 14px;'>Mata Pelajaran: {$course['name']}</span>
                </div>
                <p>Silakan akses materi tersebut melalui halaman course Anda.</p>
            ";

            $html = self::getTemplate(
                "Materi Baru Tersedia",
                $content,
                "$baseUrl/student/course_detail.php?id=$courseId",
                "Lihat Materi"
            );

            self::sendEmail($student['id'], $subject, $html);
            self::logNotification($student['id'], 'new_material', $subject, strip_tags($content), $courseId, 'course');
        }
    }

    /**
     * Notify students when new assignment is posted
     */
    public static function notifyNewAssignment($courseId, $assignmentId, $title, $deadline)
    {
        $stmt = self::$pdo->prepare("
            SELECT c.course_name as name, u.full_name as teacher_name 
            FROM courses c 
            JOIN users u ON u.id = c.teacher_id 
            WHERE c.id = ?
        ");
        $stmt->execute([$courseId]);
        $course = $stmt->fetch();

        $stmt = self::$pdo->prepare("
            SELECT u.id, u.email, u.full_name 
            FROM enrollments e
            JOIN users u ON u.id = e.student_id
            WHERE e.course_id = ?
        ");
        $stmt->execute([$courseId]);
        $students = $stmt->fetchAll();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $deadlineFormatted = date('d F Y, H:i', strtotime($deadline));

        foreach ($students as $student) {
            if (!self::checkPreferences($student['id'], 'new_assignment'))
                continue;

            $subject = "📝 Tugas Baru: $title";
            $content = "
                <p>Halo <strong>{$student['full_name']}</strong>,</p>
                <p><strong>{$course['teacher_name']}</strong> telah memberikan tugas baru:</p>
                <div style='background: #f8f9fc; padding: 15px; border-radius: 8px; margin: 15px 0;'>
                    <strong style='color: #4e73df; font-size: 16px;'>📝 $title</strong><br>
                    <span style='color: #6c757d; font-size: 14px;'>Mata Pelajaran: {$course['name']}</span><br>
                    <span style='color: #e74a3b; font-size: 14px; font-weight: 600;'>⏰ Deadline: $deadlineFormatted</span>
                </div>
                <p>Jangan lupa untuk mengerjakan dan submit tugas sebelum deadline!</p>
            ";

            $html = self::getTemplate(
                "Tugas Baru Tersedia",
                $content,
                "$baseUrl/student/assignment_detail.php?id=$assignmentId",
                "Lihat Tugas"
            );

            self::sendEmail($student['id'], $subject, $html);
            self::logNotification($student['id'], 'new_assignment', $subject, strip_tags($content), $assignmentId, 'assignment');
        }
    }

    /**
     * Notify student when assignment is graded
     */
    public static function notifyAssignmentGraded($submissionId)
    {
        $stmt = self::$pdo->prepare("
            SELECT s.student_id, s.score, s.feedback, a.title, a.max_score, c.course_name, u.full_name as student_name
            FROM submissions s
            JOIN assignments a ON a.id = s.assignment_id
            JOIN courses c ON c.id = a.course_id
            JOIN users u ON u.id = s.student_id
            WHERE s.id = ?
        ");
        $stmt->execute([$submissionId]);
        $submission = $stmt->fetch();

        if (!$submission || !self::checkPreferences($submission['student_id'], 'assignment_graded')) {
            return;
        }

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $percentage = round(($submission['score'] / $submission['max_score']) * 100);
        $scoreColor = $percentage >= 70 ? '#1cc88a' : '#e74a3b';

        $subject = "✅ Tugas Dinilai: {$submission['title']}";
        $content = "
            <p>Halo <strong>{$submission['student_name']}</strong>,</p>
            <p>Tugas Anda telah dinilai oleh guru:</p>
            <div style='background: #f8f9fc; padding: 20px; border-radius: 8px; margin: 15px 0;'>
                <strong style='color: #4e73df; font-size: 16px;'>📝 {$submission['title']}</strong><br>
                <span style='color: #6c757d; font-size: 14px;'>Mata Pelajaran: {$submission['course_name']}</span><br><br>
                <div style='font-size: 24px; font-weight: 800; color: $scoreColor;'>
                    {$submission['score']} / {$submission['max_score']} ($percentage%)
                </div>
        ";

        if (!empty($submission['feedback'])) {
            $content .= "
                <div style='margin-top: 15px; padding: 10px; background: white; border-left: 3px solid #4e73df;'>
                    <strong>Feedback:</strong><br>
                    <span style='color: #4a5568;'>{$submission['feedback']}</span>
                </div>
            ";
        }

        $content .= "</div>";

        $html = self::getTemplate(
            "Tugas Anda Sudah Dinilai",
            $content,
            "$baseUrl/student/view_submission.php?id=$submissionId",
            "Lihat Detail"
        );

        self::sendEmail($submission['student_id'], $subject, $html);
        self::logNotification($submission['student_id'], 'assignment_graded', $subject, strip_tags($content), $submissionId, 'submission');
    }

    /**
     * Notify students when attendance is created/uploaded by teacher
     */
    public static function notifyAttendanceCreated($attendanceId)
    {
        $stmt = self::$pdo->prepare("
            SELECT a.course_id, a.attendance_date, a.start_time, a.end_time, c.course_name
            FROM attendances a
            JOIN courses c ON c.id = a.course_id
            WHERE a.id = ?
        ");
        $stmt->execute([$attendanceId]);
        $attendance = $stmt->fetch();

        $stmt = self::$pdo->prepare("
            SELECT u.id, u.email, u.full_name 
            FROM enrollments e
            JOIN users u ON u.id = e.student_id
            WHERE e.course_id = ?
        ");
        $stmt->execute([$attendance['course_id']]);
        $students = $stmt->fetchAll();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $date = date('d F Y', strtotime($attendance['attendance_date']));
        $startTime = date('H:i', strtotime($attendance['start_time']));
        $endTime = date('H:i', strtotime($attendance['end_time']));

        foreach ($students as $student) {
            if (!self::checkPreferences($student['id'], 'attendance_opened'))
                continue;

            $subject = "📅 Jadwal Absensi Baru: {$attendance['course_name']}";
            $content = "
                <p>Halo <strong>{$student['full_name']}</strong>,</p>
                <p>Guru telah mengupload jadwal absensi baru untuk mata pelajaran <strong>{$attendance['course_name']}</strong>.</p>
                <div style='background: #f8f9fc; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #4e73df;'>
                    <strong>📅 Tanggal: $date</strong><br>
                    <strong>⏰ Waktu: $startTime - $endTime</strong>
                </div>
                <p>Mohon sedia untuk mengisi absensi pada waktu yang ditentukan.</p>
            ";

            $html = self::getTemplate(
                "Jadwal Absensi Baru",
                $content,
                "$baseUrl/student/course_detail.php?id={$attendance['course_id']}",
                "Lihat Course"
            );

            self::sendEmail($student['id'], $subject, $html);
            self::logNotification($student['id'], 'attendance_opened', $subject, strip_tags($content), $attendanceId, 'attendance');
        }
    }

    /**
     * Notify students when attendance is opened
     */
    public static function notifyAttendanceOpened($attendanceId)
    {
        $stmt = self::$pdo->prepare("
            SELECT a.course_id, a.end_time, c.course_name
            FROM attendances a
            JOIN courses c ON c.id = a.course_id
            WHERE a.id = ?
        ");
        $stmt->execute([$attendanceId]);
        $attendance = $stmt->fetch();

        $stmt = self::$pdo->prepare("
            SELECT u.id, u.email, u.full_name 
            FROM enrollments e
            JOIN users u ON u.id = e.student_id
            WHERE e.course_id = ?
        ");
        $stmt->execute([$attendance['course_id']]);
        $students = $stmt->fetchAll();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $endTime = date('H:i', strtotime($attendance['end_time']));

        foreach ($students as $student) {
            if (!self::checkPreferences($student['id'], 'attendance_opened'))
                continue;

            // Check if student already filled attendance
            $checkStmt = self::$pdo->prepare("SELECT id FROM attendance_records WHERE attendance_id = ? AND student_id = ?");
            $checkStmt->execute([$attendanceId, $student['id']]);
            if ($checkStmt->fetch())
                continue;

            $subject = "📋 Absensi DIBUKA: {$attendance['course_name']}";
            $content = "
                <p>Halo <strong>{$student['full_name']}</strong>,</p>
                <p>Absensi untuk mata pelajaran <strong>{$attendance['course_name']}</strong> sudah dibuka!</p>
                <div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #1cc88a;'>
                    <strong style='color: #155724;'>⏰ Segera isi sebelum jam $endTime</strong>
                </div>
                <p>Klik tombol di bawah untuk langsung mengisi kehadiran Anda.</p>
            ";

            $html = self::getTemplate(
                "Absensi Telah Dibuka",
                $content,
                "$baseUrl/student/fill_attendance.php?id=$attendanceId",
                "Isi Absensi Sekarang"
            );

            self::sendEmail($student['id'], $subject, $html);
            self::logNotification($student['id'], 'attendance_opened', $subject, strip_tags($content), $attendanceId, 'attendance');
        }
    }

    /**
     * Notify students when attendance is ending soon
     */
    public static function notifyAttendanceClosingSoon($attendanceId, $minutesLeft)
    {
        $stmt = self::$pdo->prepare("
            SELECT a.course_id, a.end_time, c.course_name
            FROM attendances a
            JOIN courses c ON c.id = a.course_id
            WHERE a.id = ?
        ");
        $stmt->execute([$attendanceId]);
        $attendance = $stmt->fetch();

        $stmt = self::$pdo->prepare("
            SELECT u.id, u.email, u.full_name 
            FROM enrollments e
            JOIN users u ON u.id = e.student_id
            WHERE e.course_id = ?
        ");
        $stmt->execute([$attendance['course_id']]);
        $students = $stmt->fetchAll();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $endTime = date('H:i', strtotime($attendance['end_time']));

        foreach ($students as $student) {
            if (!self::checkPreferences($student['id'], 'attendance_closing'))
                continue;

            // Check if student already filled attendance
            $checkStmt = self::$pdo->prepare("SELECT id FROM attendance_records WHERE attendance_id = ? AND student_id = ?");
            $checkStmt->execute([$attendanceId, $student['id']]);
            if ($checkStmt->fetch())
                continue;

            $subject = "⚠️ PERINGATAN: Absensi {$attendance['course_name']} segera ditutup!";
            $content = "
                <p>Halo <strong>{$student['full_name']}</strong>,</p>
                <p>Absensi <strong>{$attendance['course_name']}</strong> akan ditutup dalam <strong>$minutesLeft menit</strong>!</p>
                <div style='background: #fee2e2; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #ef4444;'>
                    <strong style='color: #991b1b;'>⏰ Batas waktu: Jam $endTime</strong>
                </div>
                <p>Segera isi kehadiran Anda sebelum terlambat.</p>
            ";

            $html = self::getTemplate(
                "Absensi Segera Berakhir",
                $content,
                "$baseUrl/student/fill_attendance.php?id=$attendanceId",
                "Isi Absensi Sekarang"
            );

            self::sendEmail($student['id'], $subject, $html);
            self::logNotification($student['id'], 'attendance_closing', $subject, strip_tags($content), $attendanceId, 'attendance');
        }
    }

    /**
     * Notify teacher when attendance ends
     */
    public static function notifyAttendanceEnded($attendanceId)
    {
        $stmt = self::$pdo->prepare("
            SELECT a.course_id, a.meeting_number, c.course_name, c.teacher_id, u.full_name as teacher_name,
                   (SELECT COUNT(*) FROM attendance_records WHERE attendance_id = a.id) as present_count,
                   (SELECT COUNT(*) FROM enrollments WHERE course_id = a.course_id) as total_students
            FROM attendances a
            JOIN courses c ON c.id = a.course_id
            JOIN users u ON u.id = c.teacher_id
            WHERE a.id = ?
        ");
        $stmt->execute([$attendanceId]);
        $data = $stmt->fetch();

        if (!$data || !self::checkPreferences($data['teacher_id'], 'student_attended'))
            return;

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';

        $subject = "📊 Absensi Selesai: {$data['course_name']}";
        $content = "
            <p>Halo <strong>{$data['teacher_name']}</strong>,</p>
            <p>Sesi absensi untuk <strong>{$data['course_name']}</strong> (Pertemuan {$data['meeting_number']}) telah berakhir.</p>
            <div style='background: #f8f9fc; padding: 20px; border-radius: 8px; margin: 15px 0;'>
                <strong style='color: #4e73df; font-size: 18px;'>Rekap Kehadiran:</strong><br>
                <div style='font-size: 24px; font-weight: 800; margin-top: 10px;'>
                    {$data['present_count']} / {$data['total_students']} Siswa Hadir
                </div>
            </div>
            <p>Silakan klik tombol di bawah untuk melihat detail kehadiran siswa.</p>
        ";

        $html = self::getTemplate(
            "Rekap Absensi",
            $content,
            "$baseUrl/teacher/attendance_detail.php?id=$attendanceId",
            "Lihat Detail"
        );

        self::sendEmail($data['teacher_id'], $subject, $html);
        self::logNotification($data['teacher_id'], 'student_attended', $subject, strip_tags($content), $attendanceId, 'attendance');
    }

    /**
     * Notify student about friend request
     */
    public static function notifyFriendRequest($friendId, $senderId)
    {
        if (!self::checkPreferences($friendId, 'friend_request'))
            return;

        $stmt = self::$pdo->prepare("SELECT full_name, avatar_url FROM users WHERE id = ?");
        $stmt->execute([$senderId]);
        $sender = $stmt->fetch();

        $stmt = self::$pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$friendId]);
        $friend = $stmt->fetch();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';

        $subject = "👋 {$sender['full_name']} mengirim friend request";
        $content = "
            <p>Halo <strong>{$friend['full_name']}</strong>,</p>
            <p><strong>{$sender['full_name']}</strong> ingin berteman dengan Anda!</p>
            <div style='text-align: center; margin: 20px 0;'>
                <img src='{$sender['avatar_url']}' style='width: 80px; height: 80px; border-radius: 50%; border: 3px solid #4e73df;' onerror=\"this.src='https://ui-avatars.com/api/?name=" . urlencode($sender['full_name']) . "&background=random&color=fff'\">
                <div style='margin-top: 10px; font-size: 18px; font-weight: 600; color: #2d3748;'>
                    {$sender['full_name']}
                </div>
            </div>
            <p>Klik tombol di bawah untuk melihat profil dan menerima permintaan pertemanan.</p>
        ";

        $html = self::getTemplate(
            "Friend Request Baru",
            $content,
            "$baseUrl/student/friends.php",
            "Lihat Friend Request"
        );

        self::sendEmail($friendId, $subject, $html);
        self::logNotification($friendId, 'friend_request', $subject, strip_tags($content), $senderId, 'user');
    }

    /**
     * Notify user when friend request is accepted
     */
    public static function notifyFriendAccepted($userId, $friendId)
    {
        if (!self::checkPreferences($userId, 'friend_accepted'))
            return;

        $stmt = self::$pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$friendId]);
        $friend = $stmt->fetch();

        $stmt = self::$pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';

        $subject = "✨ {$friend['full_name']} menerima friend request Anda";
        $content = "
            <p>Halo <strong>{$user['full_name']}</strong>,</p>
            <p>Kabar baik! <strong>{$friend['full_name']}</strong> telah menerima permintaan pertemanan Anda.</p>
            <div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #1cc88a;'>
                <strong style='color: #155724;'>🎉 Sekarang kalian sudah berteman!</strong>
            </div>
            <p>Anda bisa mulai chat dan berkolaborasi bersama.</p>
        ";

        $html = self::getTemplate(
            "Friend Request Diterima",
            $content,
            "$baseUrl/student/chat_window.php?friend_id=$friendId",
            "Mulai Chat"
        );

        self::sendEmail($userId, $subject, $html);
        self::logNotification($userId, 'friend_accepted', $subject, strip_tags($content), $friendId, 'user');
    }

    /**
     * Notify user about new chat message
     */
    public static function notifyNewMessage($receiverId, $senderId, $messagePreview)
    {
        if (!self::checkPreferences($receiverId, 'new_message'))
            return;

        $stmt = self::$pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$senderId]);
        $sender = $stmt->fetch();

        $stmt = self::$pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$receiverId]);
        $receiver = $stmt->fetch();

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $preview = mb_substr($messagePreview, 0, 100) . (mb_strlen($messagePreview) > 100 ? '...' : '');

        $subject = "💬 Pesan baru dari {$sender['full_name']}";
        $content = "
            <p>Halo <strong>{$receiver['full_name']}</strong>,</p>
            <p>Anda menerima pesan baru dari <strong>{$sender['full_name']}</strong>:</p>
            <div style='background: #f8f9fc; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 3px solid #4e73df;'>
                <em style='color: #4a5568;'>\"$preview\"</em>
            </div>
            <p>Klik tombol di bawah untuk membaca dan membalas pesan.</p>
        ";

        $html = self::getTemplate(
            "Pesan Baru",
            $content,
            "$baseUrl/student/chat_window.php?friend_id=$senderId",
            "Buka Chat"
        );

        self::sendEmail($receiverId, $subject, $html);
        self::logNotification($receiverId, 'new_message', $subject, strip_tags($content), $senderId, 'user');
    }

    // ==================== TEACHER NOTIFICATIONS ====================

    /**
     * Notify teacher when student submits assignment
     */
    public static function notifyTeacherSubmission($submissionId)
    {
        $stmt = self::$pdo->prepare("
            SELECT s.assignment_id, a.title, a.course_id, c.teacher_id, u.full_name as student_name, t.full_name as teacher_name
            FROM submissions s
            JOIN assignments a ON a.id = s.assignment_id
            JOIN courses c ON c.id = a.course_id
            JOIN users u ON u.id = s.student_id
            JOIN users t ON t.id = c.teacher_id
            WHERE s.id = ?
        ");
        $stmt->execute([$submissionId]);
        $submission = $stmt->fetch();

        if (!$submission || !self::checkPreferences($submission['teacher_id'], 'student_submitted')) {
            return;
        }

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $submittedAt = date('d F Y, H:i');

        $subject = "📥 {$submission['student_name']} submit tugas: {$submission['title']}";
        $content = "
            <p>Halo <strong>{$submission['teacher_name']}</strong>,</p>
            <p><strong>{$submission['student_name']}</strong> telah mengumpulkan tugas:</p>
            <div style='background: #f8f9fc; padding: 15px; border-radius: 8px; margin: 15px 0;'>
                <strong style='color: #4e73df;'>📝 {$submission['title']}</strong><br>
                <span style='color: #6c757d; font-size: 14px;'>Waktu submit: $submittedAt</span>
            </div>
            <p>Silakan periksa dan berikan nilai untuk tugas tersebut.</p>
        ";

        $html = self::getTemplate(
            "Tugas Baru Masuk",
            $content,
            "$baseUrl/teacher/grade_assignment.php?id={$submission['assignment_id']}",
            "Beri Nilai"
        );

        self::sendEmail($submission['teacher_id'], $subject, $html);
        self::logNotification($submission['teacher_id'], 'student_submitted', $subject, strip_tags($content), $submissionId, 'submission');
    }

    /**
     * Notify teacher when student fills attendance
     */
    public static function notifyTeacherAttendance($attendanceRecordId)
    {
        $stmt = self::$pdo->prepare("
            SELECT ar.attendance_id, a.course_id, c.teacher_id, u.full_name as student_name, t.full_name as teacher_name, c.course_name
            FROM attendance_records ar
            JOIN attendances a ON a.id = ar.attendance_id
            JOIN courses c ON c.id = a.course_id
            JOIN users u ON u.id = ar.student_id
            JOIN users t ON t.id = c.teacher_id
            WHERE ar.id = ?
        ");
        $stmt->execute([$attendanceRecordId]);
        $record = $stmt->fetch();

        if (!$record || !self::checkPreferences($record['teacher_id'], 'student_attended')) {
            return;
        }

        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/lms';
        $filledAt = date('H:i');

        $subject = "✓ {$record['student_name']} mengisi absensi";
        $content = "
            <p>Halo <strong>{$record['teacher_name']}</strong>,</p>
            <p><strong>{$record['student_name']}</strong> telah mengisi absensi untuk:</p>
            <div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #1cc88a;'>
                <strong style='color: #155724;'>📋 {$record['course_name']}</strong><br>
                <span style='color: #155724; font-size: 14px;'>Waktu: $filledAt</span>
            </div>
        ";

        $html = self::getTemplate(
            "Absensi Terisi",
            $content,
            "$baseUrl/teacher/attendance_detail.php?id={$record['attendance_id']}",
            "Lihat Detail"
        );

        self::sendEmail($record['teacher_id'], $subject, $html);
        self::logNotification($record['teacher_id'], 'student_attended', $subject, strip_tags($content), $attendanceRecordId, 'attendance_record');
    }
}
