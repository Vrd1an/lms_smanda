<?php
/**
 * Auto Attendance Checker
 * 
 * Script untuk mengecek dan mengupdate status absensi secara otomatis
 * berdasarkan waktu start_time dan end_time yang telah ditentukan.
 * 
 * Dipanggil oleh:
 * - Halaman student/course_detail.php saat dimuat
 * - API check_attendance_status.php untuk realtime updates
 */

require_once __DIR__ . '/../config/database.php';

// Set timezone ke Indonesia
date_default_timezone_set('Asia/Jakarta');

try {
    $now = new DateTime();
    $today = $now->format('Y-m-d');

    // Ambil semua absensi yang relevan (hari ini ± 1 hari)
    $stmt = $pdo->prepare("
        SELECT id, attendance_date, start_time, end_time, is_open
        FROM attendances
        WHERE attendance_date BETWEEN DATE_SUB(?, INTERVAL 1 DAY) AND DATE_ADD(?, INTERVAL 1 DAY)
    ");
    $stmt->execute([$today, $today]);
    $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($attendances as $attendance) {
        $attendance_id = $attendance['id'];
        $current_status = (int) $attendance['is_open'];

        // Buat DateTime object untuk start dan end time
        $start_datetime = new DateTime($attendance['attendance_date'] . ' ' . $attendance['start_time']);
        $end_datetime = new DateTime($attendance['attendance_date'] . ' ' . $attendance['end_time']);

        $should_be_open = false;

        // Cek apakah sekarang berada dalam rentang waktu absensi
        if ($now >= $start_datetime && $now <= $end_datetime) {
            $should_be_open = true;
        }

        // Update jika status berbeda dengan yang seharusnya
        if ($should_be_open && $current_status == 0) {
            // Auto OPEN - waktu sudah tiba
            $update = $pdo->prepare("UPDATE attendances SET is_open = 1 WHERE id = ?");
            $update->execute([$attendance_id]);

            // Log untuk debugging (optional)
            error_log("Auto-opened attendance ID: $attendance_id at " . $now->format('Y-m-d H:i:s'));

        } elseif (!$should_be_open && $current_status == 1 && $now > $end_datetime) {
            // Auto CLOSE - waktu sudah lewat
            $update = $pdo->prepare("UPDATE attendances SET is_open = 0 WHERE id = ?");
            $update->execute([$attendance_id]);

            // Log untuk debugging (optional)
            error_log("Auto-closed attendance ID: $attendance_id at " . $now->format('Y-m-d H:i:s'));
        }
    }

} catch (PDOException $e) {
    // Log error tapi jangan stop execution
    error_log("Auto attendance checker error: " . $e->getMessage());
}
