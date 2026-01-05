<?php
/**
 * Check Attendance Status API
 * 
 * API endpoint untuk mengecek status absensi secara realtime
 * Digunakan oleh JavaScript polling di halaman siswa
 * 
 * Method: GET
 * Parameters: course_id
 * Response: JSON
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auto_attendance_checker.php';

// Set timezone
date_default_timezone_set('Asia/Jakarta');

$student_id = $_SESSION['user_id'] ?? 0;

// Validasi parameter
if (!isset($_GET['course_id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Missing course_id parameter'
    ]);
    exit;
}

$course_id = (int) $_GET['course_id'];

try {
    // Ambil semua absensi untuk course ini
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.meeting_number,
            a.attendance_date,
            a.start_time,
            a.end_time,
            a.is_open,
            cm.title as meeting_title
        FROM attendances a
        LEFT JOIN course_meetings cm ON cm.course_id = a.course_id AND cm.meeting_number = a.meeting_number
        WHERE a.course_id = ?
        ORDER BY a.meeting_number ASC
    ");
    $stmt->execute([$course_id]);
    $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $now = new DateTime();
    $result = [];

    foreach ($attendances as $attendance) {
        $start = new DateTime($attendance['attendance_date'] . ' ' . $attendance['start_time']);
        $end = new DateTime($attendance['attendance_date'] . ' ' . $attendance['end_time']);

        $is_within_time = ($now >= $start && $now <= $end);
        $is_open = (int) $attendance['is_open'];

        // Tentukan status
        $status = 'none';
        $time_remaining = 0;

        if ($is_open == 1 && $is_within_time) {
            $status = 'active';
            // Hitung sisa waktu dalam detik
            $time_remaining = $end->getTimestamp() - $now->getTimestamp();
        } elseif ($is_open == 0 && $is_within_time) {
            $status = 'active'; // Force active if within time for auto-attendance
        } elseif ($now < $start) {
            $status = 'upcoming'; // Belum waktunya
        } elseif ($now > $end) {
            $status = 'expired'; // Waktu habis
        }

        // Cek apakah siswa sudah absen
        $stmt_check = $pdo->prepare("SELECT 1 FROM attendance_records WHERE attendance_id = ? AND student_id = ?");
        $stmt_check->execute([$attendance['id'], $student_id]);
        $has_attended = $stmt_check->fetch() !== false;

        $result[] = [
            'id' => (int) $attendance['id'],
            'meeting_number' => (int) $attendance['meeting_number'],
            'meeting_title' => $attendance['meeting_title'],
            'attendance_date' => $attendance['attendance_date'],
            'start_time' => $attendance['start_time'],
            'end_time' => $attendance['end_time'],
            'is_open' => $is_open,
            'status' => $status,
            'has_attended' => $has_attended,
            'time_remaining' => max(0, $time_remaining),
            'formatted_time' => [
                'date' => date('d M Y', strtotime($attendance['attendance_date'])),
                'start' => date('H:i', strtotime($attendance['start_time'])),
                'end' => date('H:i', strtotime($attendance['end_time']))
            ]
        ];
    }

    echo json_encode([
        'success' => true,
        'timestamp' => $now->format('Y-m-d H:i:s'),
        'attendances' => $result
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
