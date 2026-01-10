<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// Jalankan auto checker untuk update status absensi
require_once '../includes/auto_attendance_checker.php';

if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$student_id = $_SESSION['user_id'];

$course_id = (int) ($_GET['id'] ?? 0);

/* ================= VALIDASI KURSUS ================= */
$stmt = $pdo->prepare("
    SELECT c.*, u.full_name AS teacher_name
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    WHERE c.id = ?
");
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

/* ================= CEK SISWA TERDAFTAR ================= */
$stmt = $pdo->prepare("
    SELECT 1 FROM enrollments 
    WHERE course_id = ? AND student_id = ?
");
$stmt->execute([$course_id, $student_id]);

if (!$stmt->fetch()) {
    $_SESSION['error'] = "Anda tidak terdaftar pada mata pelajaran ini.";
    header("Location: courses.php");
    exit();
}

/* ================= HANDLE ABSEN ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance_id'])) {

    $attendance_id = (int) $_POST['attendance_id'];

    $stmt = $pdo->prepare("
        SELECT id FROM attendance_records
        WHERE attendance_id = ? AND student_id = ?
    ");
    $stmt->execute([$attendance_id, $student_id]);

    if ($stmt->fetch()) {
        $_SESSION['error'] = "Kamu sudah melakukan absensi.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO attendance_records(attendance_id, student_id, status)
            VALUES (?, ?, 'hadir')
        ");
        $stmt->execute([$attendance_id, $student_id]);

        $record_id = $pdo->lastInsertId();
        require_once '../includes/NotificationHelper.php';
        NotificationHelper::init($pdo);
        NotificationHelper::notifyTeacherAttendance($record_id);

        $_SESSION['success'] = "Absensi berhasil direkam.";
    }

    header("Location: course_detail_student.php?id=$course_id");
    exit();
}

/* ================= AMBIL PERTEMUAN ================= */
$stmt = $pdo->prepare("
    SELECT * FROM course_meetings
    WHERE course_id = ?
    ORDER BY meeting_number ASC
");
$stmt->execute([$course_id]);
$meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= JOIN DATA PER PERTEMUAN ================= */
foreach ($meetings as &$m) {
    // Ambil data absensi TERBARU
    $stmt = $pdo->prepare("
        SELECT * FROM attendances
        WHERE course_id = ? AND meeting_number = ?
        ORDER BY attendance_date DESC, start_time DESC
        LIMIT 1
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $attendance = $stmt->fetch(PDO::FETCH_ASSOC);

    // Simpan data absensi ke array $m
    $m['attendance_data'] = $attendance;

    // Reset semua status
    $m['attendance_active'] = false;
    $m['attendance_waiting'] = false;
    $m['attendance_upcoming'] = false;
    $m['attendance_closed'] = false;
    $m['has_attended'] = false;
    $m['attendance_status'] = 'none';

    if ($attendance) {

        // pastikan waktu sama dengan Indonesia
        date_default_timezone_set('Asia/Jakarta');

        $now = new DateTime();
        $start = new DateTime($attendance['attendance_date'] . ' ' . $attendance['start_time']);
        $end = new DateTime($attendance['attendance_date'] . ' ' . $attendance['end_time']);

        $is_within_time = ($now >= $start && $now <= $end);
        $is_open_by_teacher = ($attendance['is_open'] == 1);
        $m['time_remaining'] = $is_within_time ? $end->getTimestamp() - $now->getTimestamp() : 0;


        $is_within_time = ($now >= $start && $now <= $end);
        $is_open_by_teacher = ($attendance['is_open'] == 1);

        // Cek apakah siswa sudah absen untuk pertemuan ini
        $stmt = $pdo->prepare("SELECT 1 FROM attendance_records WHERE attendance_id = ? AND student_id = ?");
        $stmt->execute([$attendance['id'], $student_id]);
        $has_attended = $stmt->fetch() !== false;
        $m['has_attended'] = $has_attended;

        // **DEBUG INFO**
        $debug_info = "DEBUG: Meeting {$m['meeting_number']} - ";
        $debug_info .= "is_open: {$attendance['is_open']}, ";
        $debug_info .= "start: " . $start->format('Y-m-d H:i:s') . ", ";
        $debug_info .= "end: " . $end->format('Y-m-d H:i:s') . ", ";
        $debug_info .= "now: " . $now->format('Y-m-d H:i:s') . ", ";
        $debug_info .= "within_time: " . ($is_within_time ? 'true' : 'false') . ", ";
        $debug_info .= "has_attended: " . ($has_attended ? 'true' : 'false');

        // **LOGIKA KONSISTEN DENGAN GURU:**
        // PRIORITAS BARU:
// 1. jika guru BUKA → ACTIVE
// 2. jika guru TUTUP → CLOSED (atau belum dibuat)

        if ($is_within_time) {
            $m['attendance_status'] = 'active';
        } elseif ($now < $start) {
            $m['attendance_status'] = 'upcoming';
        } elseif ($now > $end) {
            $m['attendance_status'] = 'expired';
        } else {
            $m['attendance_status'] = 'none';
        }

        // Simpan debug info
        $m['debug_info'] = "<!-- $debug_info -->";
    } else {
        $m['debug_info'] = "<!-- DEBUG: Meeting {$m['meeting_number']} - Tidak ada jadwal absensi -->";
    }

    // AMBIL DATA MATERI untuk pertemuan ini
    $stmt = $pdo->prepare("
        SELECT m.*, u.full_name AS uploader_name
        FROM materials m
        JOIN users u ON u.id = m.uploaded_by
        WHERE m.course_id = ? AND m.meeting_number = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['materials'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // AMBIL DATA TUGAS untuk pertemuan ini
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name AS uploader_name,
        (SELECT COUNT(*) FROM submissions WHERE assignment_id = a.id AND student_id = ?) AS has_submitted
        FROM assignments a
        JOIN users u ON u.id = a.uploaded_by
        WHERE a.course_id = ? AND a.meeting_number = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$student_id, $course_id, $m['meeting_number']]);
    $m['assignments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($m);

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($course['course_name']) ?> - Detail Kursus</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        :root {
            --primary-blue: #4e73df;
            --success-green: #1cc88a;
            --warning-yellow: #f6c23e;
            --danger-red: #e74a3b;
            --info-blue: #36b9cc;
            --secondary-gray: #858796;
            --light-bg: #f8f9fc;
            --border-color: #e3e6f0;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
            padding-bottom: 40px;
        }

        .container {
            max-width: 1200px;
        }

        /* ===== HEADER COURSE ===== */
        .course-header {
            background: linear-gradient(135deg, #4e73df, #1e3cba);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        .course-header h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .course-header small {
            font-size: 16px;
            opacity: 0.9;
        }

        /* ===== MEETING CARD ===== */
        .meeting-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            border: 2px solid var(--border-color);
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .meeting-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.18);
            border-color: var(--primary-blue);
        }

        .meeting-header {
            padding: 20px 25px;
            background: linear-gradient(135deg, #f8f9fc 0%, #e9ecef 100%);
            border-bottom: 2px solid var(--border-color);
        }

        .meeting-header h5 {
            font-size: 20px;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }

        .meeting-header i {
            font-size: 24px;
        }

        /* ===== ABSENSI INFO BOX ===== */
        .absensi-info {
            padding: 20px;
            border-radius: 15px;
            margin: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .absensi-info.alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-color: #28a745;
            animation: glow-success 2s ease-in-out infinite;
        }

        @keyframes glow-success {

            0%,
            100% {
                box-shadow: 0 0 10px rgba(40, 167, 69, 0.3);
            }

            50% {
                box-shadow: 0 0 20px rgba(40, 167, 69, 0.6);
            }
        }

        .absensi-info.alert-warning {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-color: #ffc107;
        }

        .absensi-info.alert-info {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            border-color: #17a2b8;
        }

        .absensi-info.alert-secondary {
            background: linear-gradient(135deg, #e2e3e5 0%, #d6d8db 100%);
            border-color: #6c757d;
        }

        .absensi-info.alert-light {
            background: linear-gradient(135deg, #fefefe 0%, #f8f9fa 100%);
            border-color: #dee2e6;
        }

        .absensi-info strong {
            font-size: 18px;
            display: block;
            margin-bottom: 8px;
        }

        .absensi-info small {
            font-size: 14px;
            opacity: 0.85;
        }

        /* ===== TOMBOL ABSENSI ===== */
        .btn-absen {
            padding: 12px 30px;
            font-weight: 600;
            font-size: 16px;
            border-radius: 12px;
            transition: all 0.3s ease;
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
        }

        .btn-absen::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-absen:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-absen-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-absen-success:hover {
            background: linear-gradient(135deg, #218838 0%, #1e9e8a 100%);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.5);
        }

        .btn-absen-success:active {
            transform: translateY(-1px);
        }

        .btn-absen-disabled {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
            opacity: 0.8;
            cursor: not-allowed;
        }

        .btn-absen-disabled:hover {
            transform: none;
            box-shadow: none;
        }

        .btn-absen-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4);
        }

        /* ===== BADGE ABSEN ===== */
        .badge-absen {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ===== COUNTDOWN TIMER ===== */
        .countdown-timer {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            font-size: 18px;
            background: rgba(0, 0, 0, 0.15);
            padding: 8px 16px;
            border-radius: 8px;
            display: inline-block;
            min-width: 100px;
            text-align: center;
            animation: pulse-timer 1s ease-in-out infinite;
        }

        @keyframes pulse-timer {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        /* ===== FILE ITEMS ===== */
        .file-item {
            padding: 18px 25px;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .file-item:hover {
            background: #f8f9fc;
            padding-left: 30px;
        }

        .file-item:last-child {
            border-bottom: none;
        }

        .badge-materi {
            background: linear-gradient(135deg, #36b9cc 0%, #2596a8 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
        }

        .badge-assignment {
            background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);
            color: #2d3748;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
        }

        /* ===== BUTTONS ===== */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .btn-light {
            background: white;
            border: 2px solid white;
        }

        .btn-light:hover {
            background: rgba(255, 255, 255, 0.9);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue) 0%, #3a56d0 100%);
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.4);
        }

        .btn-outline-primary {
            border: 2px solid var(--primary-blue);
            color: var(--primary-blue);
        }

        .btn-outline-primary:hover {
            background: var(--primary-blue);
            color: white;
            transform: translateY(-2px);
        }

        /* ===== ALERTS ===== */
        .alert {
            border-radius: 12px;
            border: none;
            padding: 15px 20px;
            font-weight: 500;
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 991px) {
            .course-header {
                padding: 1.5rem 1rem;
                text-align: center;
                border-radius: 12px;
            }

            .course-header h3 {
                font-size: 1.5rem;
                word-wrap: break-word;
            }

            .course-header .d-flex {
                flex-direction: column;
                gap: 15px;
            }

            .course-header .btn {
                width: 100%;
                border-radius: 10px;
            }

            .absensi-info {
                flex-direction: column;
                align-items: flex-start;
                padding: 1.25rem;
                gap: 15px;
            }

            .absensi-info div {
                width: 100%;
            }

            .btn-absen {
                width: 100%;
                padding: 12px;
                border-radius: 12px;
                margin-top: 5px;
            }

            .meeting-header {
                padding: 15px;
            }

            .meeting-header h5 {
                font-size: 16px;
                line-height: 1.4;
            }

            .file-item {
                padding: 15px;
            }

            .file-item b {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>

    <div class="container py-4">

        <!-- HEADER -->
        <div class="course-header shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-1"><?= htmlspecialchars($course['course_name']) ?></h3>
                    <p class="mb-0 opacity-75">
                        <i class="fas fa-chalkboard-teacher me-1"></i>
                        Guru: <?= htmlspecialchars($course['teacher_name']) ?>
                    </p>
                </div>
                <a href="courses.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Kursus
                </a>
            </div>
        </div>

        <!-- FLASH MESSAGES REMOVED (Handled by footer overlays) -->

        <!-- MEETING LIST -->
        <?php if (count($meetings) > 0): ?>
            <?php foreach ($meetings as $m): ?>

                <!-- INI ADALAH KARTU PERTEMUAN -->
                <div class="meeting-card" data-meeting-number="<?= $m['meeting_number'] ?>">
                    <!-- Hidden data untuk JavaScript -->
                    <span data-has-attended="<?= $m['has_attended'] ? 'true' : 'false' ?>" style="display:none;"></span>

                    <div class="meeting-header">
                        <h5 class="mb-0">
                            <i class="fas fa-folder-open text-warning me-2"></i>
                            Pertemuan <?= $m['meeting_number'] ?> :
                            <?= htmlspecialchars($m['title']) ?>
                        </h5>
                    </div>

                    <div class="p-3">

                        <p class="text-muted"><?= nl2br(htmlspecialchars($m['description'] ?? '')) ?></p>

                        <!-- ABSENSI BARU - DI DALAM MEETING CARD -->
                        <div class="absensi-info alert 
                            <?= $m['attendance_status'] == 'active' ? 'alert-success' :
                                ($m['attendance_status'] == 'expired' ? 'alert-secondary' :
                                    ($m['attendance_status'] == 'upcoming' ? 'alert-info' : 'alert-light')) ?>">

                            <!-- DEBUG INFO -->
                            <?= $m['debug_info'] ?? '' ?>

                            <div>
                                <strong>
                                    <i
                                        class="fas 
                                        <?= $m['attendance_status'] == 'active' ? 'fa-calendar-check text-success' :
                                            ($m['attendance_status'] == 'waiting' ? 'fa-clock text-warning' :
                                                ($m['attendance_status'] == 'upcoming' ? 'fa-calendar-alt text-info' :
                                                    ($m['attendance_status'] == 'expired' ? 'fa-hourglass-end text-secondary' : 'fa-info-circle text-muted'))) ?> me-2">
                                    </i>

                                    <?php if ($m['attendance_status'] == 'active'): ?>
                                        ABSENSI SEDANG AKTIF!
                                        <?php if (!$m['has_attended']): ?>
                                            <br>
                                            <span class="badge bg-warning text-dark mt-2">
                                                <i class="fas fa-clock me-1"></i> Sisa waktu: <span class="countdown-timer"
                                                    data-remaining="<?= $m['time_remaining'] ?>">
                                                    --:--:--
                                                </span>
                                            </span>
                                        <?php endif; ?>
                                    <?php elseif ($m['attendance_status'] == 'upcoming'): ?>
                                        ABSENSI AKAN DATANG
                                    <?php elseif ($m['attendance_status'] == 'expired'): ?>
                                        Waktu habis
                                    <?php else: ?>
                                        BELUM ADA JADWAL ABSENSI
                                    <?php endif; ?>
                                </strong>

                                <?php if (!empty($m['attendance_data'])): ?>
                                    <br>
                                    <small>
                                        <i class="far fa-calendar me-1"></i>
                                        <?= date('d M Y', strtotime($m['attendance_data']['attendance_date'])) ?>
                                        |
                                        <i class="far fa-clock me-1"></i>
                                        <?= date('H:i', strtotime($m['attendance_data']['start_time'])) ?> -
                                        <?= date('H:i', strtotime($m['attendance_data']['end_time'])) ?>
                                        |
                                        <i
                                            class="fas <?= $m['attendance_data']['is_open'] == 1 ? 'fa-unlock text-success' : 'fa-lock text-warning' ?> me-1"></i>
                                        <?= $m['attendance_data']['is_open'] == 1 ? 'DIBUKA' : 'SUDAH DITUTUP' ?>
                                    </small>
                                <?php endif; ?>

                                <?php if ($m['attendance_status'] == 'expired'): ?>
                                    <br>
                                    <span class="badge-absen mt-2 <?= $m['has_attended'] ? 'bg-success' : 'bg-danger' ?>">
                                        <i class="fas <?= $m['has_attended'] ? 'fa-check-circle' : 'fa-times-circle' ?> me-1"></i>
                                        <?= $m['has_attended'] ? 'KAMU SUDAH ABSEN' : 'KAMU TIDAK ABSEN' ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="text-end">

                                <?php if ($m['attendance_status'] == 'active'): ?>

                                    <?php if ($m['has_attended']): ?>

                                        <!-- SUDAH ABSEN -->
                                        <button class="btn btn-absen btn-absen-disabled" disabled>
                                            <i class="fas fa-check-circle me-2"></i> SUDAH ABSEN
                                        </button>

                                    <?php else: ?>

                                        <!-- TOMBOL ABSEN SEKARANG -->
                                        <button type="button" class="btn btn-absen btn-absen-success"
                                            onclick="submitAttendance(<?= $m['attendance_data']['id'] ?>)">
                                            <i class="fas fa-fingerprint me-2"></i>
                                            ABSEN SEKARANG
                                        </button>

                                    <?php endif; ?>


                                <?php elseif ($m['attendance_status'] == 'upcoming'): ?>

                                    <button class="btn btn-absen btn-absen-disabled" disabled>
                                        <i class="far fa-calendar me-2"></i> AKAN DATANG
                                    </button>


                                <?php elseif ($m['attendance_status'] == 'expired'): ?>

                                    <button
                                        class="btn btn-absen <?= $m['has_attended'] ? 'btn-absen-success' : 'btn-absen-danger' ?>"
                                        disabled>
                                        <i class="fas <?= $m['has_attended'] ? 'fa-check' : 'fa-times' ?> me-2"></i>
                                        <?= $m['has_attended'] ? 'SUDAH ABSEN' : 'TIDAK ABSEN' ?>
                                    </button>


                                <?php else: ?>

                                    <button class="btn btn-absen btn-absen-disabled" disabled>
                                        <i class="fas fa-ban me-2"></i> BELUM ADA
                                    </button>
                                    <br>
                                    <small class="text-muted mt-1">
                                        Guru belum membuat jadwal absensi
                                    </small>

                                <?php endif; ?>

                            </div>

                        </div>

                        <!-- MATERI -->
                        <h6 class="mt-2">
                            <span class="badge badge-materi">Materi</span>
                        </h6>

                        <?php if (isset($m['materials']) && count($m['materials']) > 0): ?>
                            <?php foreach ($m['materials'] as $mat): ?>
                                <div class="file-item">
                                    <b><?= htmlspecialchars($mat['title']) ?></b><br>
                                    <small class="text-muted">
                                        Diupload oleh <?= htmlspecialchars($mat['uploader_name']) ?> •
                                        <?= date('d M Y H:i', strtotime($mat['created_at'])) ?>
                                    </small><br>

                                    <?php if (!empty($mat['description'])): ?>
                                        <p class="text-muted small mb-1"><?= nl2br(htmlspecialchars($mat['description'])) ?></p>
                                    <?php endif; ?>

                                    <a class="btn btn-outline-primary btn-sm mt-1"
                                        href="../download.php?file=<?= urlencode($mat['file_path']) ?>">
                                        <i class="fa fa-download me-1"></i> Unduh / Lihat
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted ms-2">Tidak ada materi.</p>
                        <?php endif; ?>

                        <!-- TUGAS -->
                        <h6 class="mt-3">
                            <span class="badge badge-assignment">Tugas</span>
                        </h6>

                        <?php if (isset($m['assignments']) && count($m['assignments']) > 0): ?>
                            <?php foreach ($m['assignments'] as $asg): ?>
                                <div class="file-item">
                                    <b><?= htmlspecialchars($asg['title']) ?></b><br>
                                    <small class="text-muted">
                                        Diupload oleh <?= htmlspecialchars($asg['uploader_name']) ?> •
                                        <?= date('d M Y H:i', strtotime($asg['created_at'])) ?>
                                        <?php if ($asg['due_date']): ?>
                                            • <span class="text-danger">Batas: <?= date('d M Y H:i', strtotime($asg['due_date'])) ?></span>
                                        <?php endif; ?>
                                    </small>

                                    <?php if (!empty($asg['description'])): ?>
                                        <p class="text-muted small mb-1"><?= nl2br(htmlspecialchars($asg['description'])) ?></p>
                                    <?php endif; ?>

                                    <div class="mt-2">
                                        <?php if ($asg['has_submitted'] > 0): ?>
                                            <span class="badge bg-success me-2">
                                                <i class="fas fa-check-circle me-1"></i> Sudah Dikumpulkan
                                            </span>
                                        <?php endif; ?>

                                        <a href="assignment_detail.php?id=<?= $asg['id'] ?>" class="btn btn-primary btn-sm">
                                            <?= $asg['has_submitted'] > 0 ? 'Lihat Tugas' : 'Kerjakan Tugas' ?>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted ms-2">Tidak ada tugas.</p>
                        <?php endif; ?>
                    </div>

                </div>

            <?php endforeach; ?>
        <?php else: ?>

            <div class="alert alert-info">
                Belum ada pertemuan dibuat guru.
            </div>

        <?php endif; ?>

        <script>
            const courseId = <?= $course_id ?>;
            const studentId = <?= $student_id ?>;
            let lastUpdateTimestamp = null;

            // Fungsi untuk format waktu countdown
            function formatTime(seconds) {
                if (seconds <= 0) return "00:00:00";
                const hours = Math.floor(seconds / 3600);
                const minutes = Math.floor((seconds % 3600) / 60);
                const secs = seconds % 60;
                return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
            }

            // Fungsi untuk update UI berdasarkan data dari API
            function updateAttendanceUI(attendances) {
                attendances.forEach(att => {
                    const meetingCard = document.querySelector(`[data-meeting-number="${att.meeting_number}"]`);
                    if (!meetingCard) return;

                    const absensiInfo = meetingCard.querySelector('.absensi-info');
                    const statusText = absensiInfo.querySelector('strong');
                    const buttonContainer = absensiInfo.querySelector('.text-end');

                    // Update status text dan alert class
                    absensiInfo.className = 'absensi-info alert';

                    let statusHTML = '';
                    let buttonHTML = '';
                    let alertClass = 'alert-light';

                    if (att.status === 'active') {
                        alertClass = 'alert-success';
                        statusHTML = `
                            <i class="fas fa-calendar-check text-success me-2"></i>
                            ABSENSI SEDANG AKTIF!
                            <br>
                            <small>
                                <i class="far fa-calendar me-1"></i> ${att.formatted_time.date} |
                                <i class="far fa-clock me-1"></i> ${att.formatted_time.start} - ${att.formatted_time.end} |
                                <i class="fas fa-unlock text-success me-1"></i> DIBUKA
                            </small>
                            ${!att.has_attended ? `
                            <br>
                            <span class="badge bg-warning text-dark mt-2">
                                <i class="fas fa-clock me-1"></i> Sisa waktu: <span class="countdown-timer" data-remaining="${att.time_remaining}">${formatTime(att.time_remaining)}</span>
                            </span>
                            ` : ''}
                        `;

                        // Cek apakah sudah absen
                        const hasAttended = att.has_attended;

                        if (hasAttended) {
                            buttonHTML = `
                                <button class="btn btn-absen btn-absen-disabled" disabled>
                                    <i class="fas fa-check-circle me-2"></i> SUDAH ABSEN
                                </button>
                            `;
                        } else {
                            buttonHTML = `
                                <button type="button" class="btn btn-absen btn-absen-success"
                                    onclick="submitAttendance(${att.id})">
                                    <i class="fas fa-fingerprint me-2"></i> ABSEN SEKARANG
                                </button>
                            `;
                        }
                    } else if (att.status === 'upcoming') {
                        alertClass = 'alert-info';
                        statusHTML = `
                            <i class="fas fa-calendar-alt text-info me-2"></i>
                            ABSENSI AKAN DATANG
                            <br>
                            <small>
                                <i class="far fa-calendar me-1"></i> ${att.formatted_time.date} |
                                <i class="far fa-clock me-1"></i> ${att.formatted_time.start} - ${att.formatted_time.end}
                            </small>
                        `;
                        buttonHTML = `
                            <button class="btn btn-absen btn-absen-disabled" disabled>
                                <i class="far fa-calendar me-2"></i> AKAN DATANG
                            </button>
                        `;
                    } else if (att.status === 'expired') {
                        alertClass = 'alert-secondary';
                        const hasAttended = att.has_attended;

                        statusHTML = `
                            <i class="fas fa-hourglass-end text-secondary me-2"></i>
                            Waktu habis
                            <br>
                            <small>
                                <i class="far fa-calendar me-1"></i> ${att.formatted_time.date} |
                                <i class="far fa-clock me-1"></i> ${att.formatted_time.start} - ${att.formatted_time.end}
                            </small>
                            <br>
                            <span class="badge-absen mt-2 ${hasAttended ? 'bg-success' : 'bg-danger'}">
                                <i class="fas ${hasAttended ? 'fa-check-circle' : 'fa-times-circle'} me-1"></i>
                                ${hasAttended ? 'KAMU SUDAH ABSEN' : 'KAMU TIDAK ABSEN'}
                            </span>
                        `;
                        buttonHTML = `
                            <button class="btn btn-absen ${hasAttended ? 'btn-absen-success' : 'btn-absen-danger'}" disabled>
                                <i class="fas ${hasAttended ? 'fa-check' : 'fa-times'} me-2"></i>
                                ${hasAttended ? 'SUDAH ABSEN' : 'TIDAK ABSEN'}
                            </button>
                        `;
                    }
                    else {
                        statusHTML = `
                            <i class="fas fa-info-circle text-muted me-2"></i>
                            BELUM ADA JADWAL ABSENSI
                        `;
                        buttonHTML = `
                            <button class="btn btn-absen btn-absen-disabled" disabled>
                                <i class="fas fa-ban me-2"></i> BELUM ADA
                            </button>
                            <br>
                            <small class="text-muted mt-1">Guru belum membuat jadwal absensi</small>
                        `;
                    }

                    absensiInfo.classList.add(alertClass);
                    statusText.innerHTML = statusHTML;
                    buttonContainer.innerHTML = buttonHTML;
                });
            }

            // Fungsi untuk update countdown timer
            function updateCountdownTimers() {
                document.querySelectorAll('.countdown-timer').forEach(timer => {
                    let remaining = parseInt(timer.dataset.remaining);
                    if (remaining > 0) {
                        remaining--;
                        timer.dataset.remaining = remaining;
                        timer.textContent = formatTime(remaining);

                        // Jika waktu habis, reload untuk update status
                        if (remaining === 0) {
                            setTimeout(() => {
                                checkAttendanceStatus();
                            }, 1000);
                        }
                    }
                });
            }

            // Fungsi untuk polling status absensi
            async function checkAttendanceStatus() {
                try {
                    const response = await fetch(`../api/check_attendance_status.php?course_id=${courseId}`);
                    const data = await response.json();

                    if (data.success) {
                        // Cek apakah ada perubahan
                        if (lastUpdateTimestamp !== data.timestamp) {
                            updateAttendanceUI(data.attendances);
                            lastUpdateTimestamp = data.timestamp;

                            console.log('Attendance status updated at:', data.timestamp);
                        }
                    } else {
                        console.error('Failed to check attendance status:', data.error);
                    }
                } catch (error) {
                    console.error('Error checking attendance status:', error);
                }
            }

            // Fungsi untuk mengirim absensi via AJAX
            async function submitAttendance(attendanceId) {
                const result = await Swal.fire({
                    title: 'Konfirmasi Kehadiran',
                    text: 'Yakin ingin absen sekarang?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Absen Sekarang',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                });

                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Memproses...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                try {
                    const response = await fetch('../api/submit_attendance.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ attendance_id: attendanceId })
                    });
                    const data = await response.json();

                    if (data.success) {
                        await Swal.fire({
                            title: 'Berhasil!',
                            text: data.message,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });

                        checkAttendanceStatus();
                        location.reload();
                    } else {
                        Swal.fire({
                            title: 'Gagal!',
                            text: data.error,
                            icon: 'error'
                        });
                    }
                } catch (error) {
                    console.error('Error submitting attendance:', error);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat melakukan absensi.',
                        icon: 'error'
                    });
                }
            }

            // Inisialisasi saat halaman dimuat
            document.addEventListener('DOMContentLoaded', function () {
                // Jalankan countdown setiap detik
                setInterval(updateCountdownTimers, 1000);

                // Polling status absensi setiap 10 detik
                setInterval(checkAttendanceStatus, 10000);

                // Jalankan sekali saat load
                checkAttendanceStatus();
            });
        </script>
        <?php require_once '../includes/footer.php'; ?>
    </div>

</body>

</html>