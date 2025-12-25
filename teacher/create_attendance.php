<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

/* === BUAT ABSENSI (GURU) === */
if ($is_teacher && isset($_POST['create_attendance'])) {

    $meeting_number  = (int)$_POST['meeting_number'];
    $attendance_date = $_POST['attendance_date'];
    $start_time      = $_POST['start_time'] ?? null;
    $end_time        = $_POST['end_time'] ?? null;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO attendances
            (course_id, meeting_number, attendance_date, start_time, end_time, is_open, created_by)
            VALUES (?, ?, ?, ?, ?, 1, ?)
        ");
        $stmt->execute([
            $course_id,
            $meeting_number,
            $attendance_date,
            $start_time,
            $end_time,
            $user_id
        ]);

        $_SESSION['success'] = "Absensi berhasil dibuat dengan batas waktu.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal membuat absensi.";
    }

    header("Location: course_detail.php?id=$course_id#attendance");
    exit();
}
