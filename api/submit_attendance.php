<?php
/**
 * Submit Attendance API
 * 
 * Melakukan absensi via AJAX
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if (!isStudent()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$attendance_id = (int) ($input['attendance_id'] ?? 0);
$student_id = $_SESSION['user_id'];

if (!$attendance_id) {
    echo json_encode(['success' => false, 'error' => 'Missing attendance_id']);
    exit;
}

try {
    // Cek apakah absensi masih aktif
    $stmt = $pdo->prepare("SELECT * FROM attendances WHERE id = ?");
    $stmt->execute([$attendance_id]);
    $attendance = $stmt->fetch();

    if (!$attendance) {
        echo json_encode(['success' => false, 'error' => 'Jadwal absensi tidak ditemukan']);
        exit;
    }

    if ($attendance['is_open'] == 0) {
        echo json_encode(['success' => false, 'error' => 'Absensi sudah ditutup oleh guru']);
        exit;
    }

    date_default_timezone_set('Asia/Jakarta');
    $now = new DateTime();
    $start = new DateTime($attendance['attendance_date'] . ' ' . $attendance['start_time']);
    $end = new DateTime($attendance['attendance_date'] . ' ' . $attendance['end_time']);

    if ($now < $start) {
        echo json_encode(['success' => false, 'error' => 'Absensi belum dimulai']);
        exit;
    }

    if ($now > $end) {
        echo json_encode(['success' => false, 'error' => 'Absensi sudah berakhir (melebihi batas waktu)']);
        exit;
    }

    // Cek duplikasi
    $stmt = $pdo->prepare("SELECT 1 FROM attendance_records WHERE attendance_id = ? AND student_id = ?");
    $stmt->execute([$attendance_id, $student_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Anda sudah melakukan absensi']);
        exit;
    }

    // Simpan absensi
    $stmt = $pdo->prepare("INSERT INTO attendance_records (attendance_id, student_id, status) VALUES (?, ?, 'hadir')");
    $stmt->execute([$attendance_id, $student_id]);

    echo json_encode(['success' => true, 'message' => 'Absensi berhasil direkam']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
