<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/auto_attendance_checker.php';
require_once '../includes/EmailHelper.php';

$course_id = (int) ($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];
$is_teacher = isTeacher();

/* ================= VALIDASI COURSE ================= */
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        u.full_name AS teacher_name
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

/* ================= POST HANDLER ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* === HAPUS SISWA DARI COURSE (GURU) === */
    if ($is_teacher && isset($_POST['remove_student'])) {
        $student_id = (int) $_POST['student_id'];

        try {
            $stmt = $pdo->prepare("
                SELECT u.full_name
                FROM enrollments e
                JOIN users u ON u.id = e.student_id
                WHERE e.course_id = ? AND e.student_id = ?
            ");
            $stmt->execute([$course_id, $student_id]);
            $student = $stmt->fetch();

            if ($student) {
                $del = $pdo->prepare("
                    DELETE FROM enrollments 
                    WHERE course_id = ? AND student_id = ?
                ");
                $del->execute([$course_id, $student_id]);

                $_SESSION['success'] = "Siswa {$student['full_name']} berhasil dikeluarkan dari kelas.";
            } else {
                $_SESSION['error'] = "Data siswa tidak ditemukan.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal mengeluarkan siswa.";
        }

        header("Location: course_detail.php?id=$course_id#students");
        exit();
    }

    /* === TAMBAH PERTEMUAN (GURU) === */
    if ($is_teacher && isset($_POST['create_meeting'])) {
        $meeting_number = (int) $_POST['meeting_number'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO course_meetings
                (course_id, meeting_number, title, description)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$course_id, $meeting_number, $title, $description]);

            $_SESSION['success'] = "Pertemuan berhasil dibuat.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal membuat pertemuan: Pertemuan ke- sekian sudah ada.";
        }

        header("Location: course_detail.php?id=$course_id#manage");
        exit();
    }

    /* === EDIT PERTEMUAN (GURU) === */
    if ($is_teacher && isset($_POST['edit_meeting'])) {
        $meeting_id = (int) $_POST['meeting_id'];
        $meeting_number = (int) $_POST['meeting_number'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);

        try {
            $pdo->beginTransaction();

            // Ambil meeting_number lama
            $stmt = $pdo->prepare("
                SELECT meeting_number FROM course_meetings 
                WHERE id = ? AND course_id = ?
            ");
            $stmt->execute([$meeting_id, $course_id]);
            $oldMeeting = $stmt->fetch();

            if (!$oldMeeting) {
                throw new Exception("Pertemuan tidak ditemukan");
            }

            $old_number = $oldMeeting['meeting_number'];

            // Update course_meetings
            $stmt = $pdo->prepare("
                UPDATE course_meetings 
                SET meeting_number = ?, title = ?, description = ?
                WHERE id = ? AND course_id = ?
            ");
            $stmt->execute([$meeting_number, $title, $description, $meeting_id, $course_id]);

            // Update materials
            $stmt = $pdo->prepare("
                UPDATE materials 
                SET meeting_number = ?
                WHERE course_id = ? AND meeting_number = ?
            ");
            $stmt->execute([$meeting_number, $course_id, $old_number]);

            // Update assignments
            $stmt = $pdo->prepare("
                UPDATE assignments 
                SET meeting_number = ?
                WHERE course_id = ? AND meeting_number = ?
            ");
            $stmt->execute([$meeting_number, $course_id, $old_number]);

            // Update attendances
            $stmt = $pdo->prepare("
                UPDATE attendances 
                SET meeting_number = ?
                WHERE course_id = ? AND meeting_number = ?
            ");
            $stmt->execute([$meeting_number, $course_id, $old_number]);

            $pdo->commit();
            $_SESSION['success'] = "Pertemuan berhasil diperbarui.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Gagal memperbarui pertemuan.";
        }

        header("Location: course_detail.php?id=$course_id#content");
        exit();
    }

    /* === HAPUS PERTEMUAN (GURU) === */
    if ($is_teacher && isset($_POST['delete_meeting'])) {
        $meeting_id = (int) $_POST['meeting_id'];

        try {
            $stmt = $pdo->prepare("SELECT meeting_number FROM course_meetings WHERE id = ? AND course_id = ?");
            $stmt->execute([$meeting_id, $course_id]);
            $meeting = $stmt->fetch();

            if ($meeting) {
                // Hapus materi terkait
                $stmt = $pdo->prepare("DELETE FROM materials WHERE course_id = ? AND meeting_number = ?");
                $stmt->execute([$course_id, $meeting['meeting_number']]);

                // Hapus tugas terkait
                $stmt = $pdo->prepare("DELETE FROM assignments WHERE course_id = ? AND meeting_number = ?");
                $stmt->execute([$course_id, $meeting['meeting_number']]);

                // Hapus absensi terkait
                $stmt = $pdo->prepare("DELETE FROM attendances WHERE course_id = ? AND meeting_number = ?");
                $stmt->execute([$course_id, $meeting['meeting_number']]);

                // Hapus pertemuan itu sendiri
                $stmt = $pdo->prepare("DELETE FROM course_meetings WHERE id = ? AND course_id = ?");
                $stmt->execute([$meeting_id, $course_id]);

                $_SESSION['success'] = "Pertemuan dan data terkait berhasil dihapus.";
            } else {
                $_SESSION['error'] = "Pertemuan tidak ditemukan.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus pertemuan.";
        }

        header("Location: course_detail.php?id=$course_id#content");
        exit();
    }

    /* === HAPUS ABSENSI === */
    if ($is_teacher && isset($_POST['delete_attendance'])) {
        $attendance_id = (int) $_POST['attendance_id'];

        try {
            $stmt = $pdo->prepare("DELETE FROM attendances WHERE id = ? AND course_id = ?");
            $stmt->execute([$attendance_id, $course_id]);

            $_SESSION['success'] = "Data absensi berhasil dihapus.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus data absensi.";
        }

        header("Location: course_detail.php?id=$course_id#attendance");
        exit();
    }

    /* === BUAT ABSENSI (GURU) === */
    if ($is_teacher && isset($_POST['create_attendance'])) {
        $meeting_number = (int) $_POST['meeting_number'];
        $attendance_date = $_POST['attendance_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];

        try {
            // Cek apakah absensi utk pertemuan ini sudah ada
            $check = $pdo->prepare("SELECT id FROM attendances WHERE course_id = ? AND meeting_number = ?");
            $check->execute([$course_id, $meeting_number]);
            if ($check->rowCount() > 0) {
                $_SESSION['error'] = "Absensi untuk pertemuan ini sudah dibuat!";
            } else {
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

                $_SESSION['success'] = "Daftar hadir berhasil dibuat.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal membuat daftar hadir.";
        }

        header("Location: course_detail.php?id=$course_id#attendance");
        exit();
    }

    /* === UPLOAD FILE === */
    if ($is_teacher && isset($_FILES['file_upload'])) {
        require_once '../includes/upload_helper.php';

        $meeting_id = (int) $_POST['meeting_id'];
        $file_type = $_POST['file_type'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);

        // Get meeting info
        $stmt = $pdo->prepare("SELECT meeting_number FROM course_meetings WHERE id = ?");
        $stmt->execute([$meeting_id]);
        $meeting = $stmt->fetch();

        if (!$meeting) {
            $_SESSION['error'] = "Pertemuan tidak ditemukan.";
            header("Location: course_detail.php?id=$course_id#content");
            exit();
        }

        try {
            if ($file_type === 'material') {
                // Upload to Supabase
                $fileUrl = uploadMaterialToSupabase($_FILES['file_upload'], $course_id, $meeting['meeting_number']);

                if (!$fileUrl) {
                    header("Location: course_detail.php?id=$course_id#content");
                    exit();
                }

                // Save to database
                $stmt = $pdo->prepare("
                    INSERT INTO materials
                    (course_id, meeting_number, title, description, file_path, uploaded_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $course_id,
                    $meeting['meeting_number'],
                    $title,
                    $description,
                    $fileUrl,
                    $user_id
                ]);

                // Send email notifications
                $stmtSiswa = $pdo->prepare("
                    SELECT u.id, u.full_name, u.email 
                    FROM enrollments e
                    JOIN users u ON u.id = e.student_id
                    WHERE e.course_id = ?
                ");
                $stmtSiswa->execute([$course_id]);
                $students = $stmtSiswa->fetchAll();

                $materialId = $pdo->lastInsertId();
                $loginLink = 'http://localhost/lms/login.php'; // Sesuaikan dengan domain nanti

                foreach ($students as $student) {
                    if (!empty($student['email'])) {
                        EmailHelper::sendNewMaterialNotification(
                            $student['email'],
                            $student['full_name'],
                            $course['course_name'],
                            $title,
                            $course['teacher_name'],
                            $loginLink,
                            $student['id'],
                            $materialId
                        );
                    }
                }

                $_SESSION['success'] = "Materi berhasil diupload.";
            } else {
                // Upload assignment to Supabase
                $fileUrl = uploadAssignmentToSupabase($_FILES['file_upload'], $course_id, $meeting['meeting_number']);

                if (!$fileUrl) {
                    header("Location: course_detail.php?id=$course_id#content");
                    exit();
                }

                $due_date = !empty($_POST['due_date'])
                    ? date('Y-m-d H:i:s', strtotime($_POST['due_date']))
                    : null;

                $max_score = (int) ($_POST['max_score'] ?? 100);

                // Save to database with CORRECT parameters
                $stmt = $pdo->prepare("
                    INSERT INTO assignments
                    (course_id, meeting_number, title, description, file_path, due_date, max_score, uploaded_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $course_id,
                    $meeting['meeting_number'],
                    $title,
                    $description,
                    $fileUrl,
                    $due_date,
                    $max_score,
                    $user_id
                ]);

                // Send email notifications
                $stmtSiswa = $pdo->prepare("
                    SELECT u.id, u.full_name, u.email 
                    FROM enrollments e
                    JOIN users u ON u.id = e.student_id
                    WHERE e.course_id = ?
                ");
                $stmtSiswa->execute([$course_id]);
                $students = $stmtSiswa->fetchAll();

                $assignmentId = $pdo->lastInsertId();
                $loginLink = 'http://localhost/lms/login.php';

                foreach ($students as $student) {
                    if (!empty($student['email'])) {
                        EmailHelper::sendNewAssignmentNotification(
                            $student['email'],
                            $student['full_name'],
                            $course['course_name'],
                            $title,
                            $course['teacher_name'],
                            $dueDate,
                            $loginLink,
                            $student['id'],
                            $assignmentId
                        );
                    }
                }

                $_SESSION['success'] = "Tugas berhasil diupload.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menyimpan ke database: " . $e->getMessage();
        }

        header("Location: course_detail.php?id=$course_id#content");
        exit();
    }
}

/* ================= DATA PERTEMUAN ================= */
$stmt = $pdo->prepare("
    SELECT *
    FROM course_meetings
    WHERE course_id = ?
    ORDER BY meeting_number ASC
");
$stmt->execute([$course_id]);
$meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($meetings as &$m) {

    $stmt = $pdo->prepare("
        SELECT m.*, u.full_name AS uploader_name
        FROM materials m
        JOIN users u ON u.id = m.uploaded_by
        WHERE m.course_id = ? AND m.meeting_number = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['materials'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name AS uploader_name,
        (SELECT COUNT(*) FROM submissions WHERE assignment_id = a.id) AS submission_count
        FROM assignments a
        JOIN users u ON u.id = a.uploaded_by
        WHERE a.course_id = ? AND a.meeting_number = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['assignments'] = $stmt->fetchAll();
}
unset($m);

/* ================= DATA SISWA ================= */
$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.full_name,
        u.email,
        s.class
    FROM enrollments e
    JOIN users u ON u.id = e.student_id
    JOIN students s ON s.user_id = u.id
    WHERE e.course_id = ?
    ORDER BY u.full_name ASC
");
$stmt->execute([$course_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= DATA ABSENSI ================= */

if ($is_teacher) {
    $stmt = $pdo->prepare("
        SELECT a.*, cm.title AS meeting_title,
               (SELECT COUNT(*) FROM attendance_records ar WHERE ar.attendance_id = a.id) AS present_count,
               (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = a.course_id) AS total_students
        FROM attendances a
        LEFT JOIN course_meetings cm ON cm.course_id = a.course_id AND cm.meeting_number = a.meeting_number
        WHERE a.course_id = ?
        ORDER BY a.attendance_date DESC, a.start_time DESC
    ");
    $stmt->execute([$course_id]);
    $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Cek struktur tabel untuk debugging
try {
    $stmt = $pdo->query("DESCRIBE attendances");
    $attendance_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $attendance_columns = [];
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #333;
        }

        /* Use exact student classes for consistency */
        .dashboard {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #2d3748;
        }

        .dashboard-header h1 {
            font-size: 28px;
            font-weight: 800;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .dashboard-header h1 i {
            color: var(--primary-blue);
        }

        .header-main-info p {
            margin: 0;
            color: #718096;
            font-size: 14px;
            font-weight: 500;
        }

        /* ===== TABS ===== */
        .premium-nav-tabs {
            border-bottom: none;
            gap: 10px;
            margin-bottom: 25px;
        }

        .premium-nav-tabs .nav-link {
            border: 1px solid rgba(255, 255, 255, 0.15);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            color: rgba(255, 255, 255, 0.85);
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .premium-nav-tabs .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .premium-nav-tabs .nav-link.active {
            background: white !important;
            color: var(--primary-blue) !important;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            border-color: white;
        }

        /* ===== CONTENT PANES ===== */
        .tab-content-styled {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        .meeting-premium-card {
            background: white;
            border-radius: 18px;
            border: 2px solid var(--border-color);
            overflow: hidden;
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }

        .meeting-premium-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
            border-color: var(--primary-blue);
        }

        .meeting-label-header {
            padding: 20px 25px;
            background: #f8f9fc;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .meeting-label-header h5 {
            margin: 0;
            font-weight: 700;
            color: #2d3748;
            font-size: 18px;
        }

        .file-item-premium {
            padding: 15px 25px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: background 0.2s;
        }

        .file-item-premium:hover {
            background: #f8f9fc;
        }

        .badge-indigo-soft {
            background: #e0e7ff;
            color: var(--primary-blue);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .student-item-card {
            background: white;
            border-radius: 18px;
            padding: 20px;
            border: 2px solid var(--border-color);
            position: relative;
            transition: all 0.3s ease;
        }

        .student-item-card:hover {
            border-color: var(--primary-blue);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        /* ===== BUTTONS ===== */
        .btn-premium {
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 700;
            transition: all 0.3s;
        }

        .btn-indigo-fill {
            background: var(--primary-blue);
            color: white;
            border: none;
        }

        .btn-indigo-fill:hover {
            background: #1e3cba;
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 4px 12px rgba(78, 115, 223, 0.3);
        }

        /* ===== TABLE ===== */
        .premium-table thead th {
            background: #f8f9fc;
            color: #4a5568;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }

        /* ===== CARD TITLES ===== */
        .card-title-premium {
            color: #2d3748;
            font-weight: 800;
            font-size: 18px;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 12px;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state-card {
            padding: 60px 20px;
            text-align: center;
            color: #718096;
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 20px;
                text-align: center;
                flex-direction: column;
                gap: 15px;
            }

            .premium-nav-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 10px;
                white-space: nowrap;
            }

            .tab-content-styled {
                padding: 20px;
            }

            .meeting-label-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .meeting-label-header .d-flex {
                width: 100%;
                flex-wrap: wrap;
            }

            .meeting-label-header .d-flex button {
                flex: 1;
            }
        }
    </style>

</head>

<div id="gameToastContainer"></div>
<div class="dashboard">
    <!-- Course Header -->
    <div class="dashboard-header">
        <div class="header-main-info">
            <h1><i class="fas fa-book me-2"></i> <?= htmlspecialchars($course['course_name']) ?></h1>
            <p>Guru Pengampu: <?= htmlspecialchars($course['teacher_name']) ?></p>
        </div>
        <a href="courses.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 700;">
            <i class="fas fa-chevron-left me-1"></i> Kembali
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4"
            style="border-radius: 15px; background: #dcfce7; color: #166534;">
            <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success']; ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-4"
            style="border-radius: 15px; background: #fee2e2; color: #991b1b;">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $_SESSION['error']; ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Navigation Tabs -->
    <ul class="nav premium-nav-tabs" id="courseTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="content-tab" data-bs-toggle="tab" data-bs-target="#content"
                type="button" role="tab">
                <i class="fas fa-layer-group me-2"></i> Materi & Tugas
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="attendance-tab" data-bs-toggle="tab" data-bs-target="#attendance" type="button"
                role="tab">
                <i class="fas fa-signature me-2"></i> Presensi Siswa
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="students-tab" data-bs-toggle="tab" data-bs-target="#students" type="button"
                role="tab">
                <i class="fas fa-users me-2"></i> Daftar Siswa
            </button>
        </li>
        <?php if ($is_teacher): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="manage-tab" data-bs-toggle="tab" data-bs-target="#manage" type="button"
                    role="tab">
                    <i class="fas fa-sliders me-2"></i> Pengaturan
                </button>
            </li>
        <?php endif; ?>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content tab-content-styled" id="courseTabsContent">
        <!-- Konten Kursus Tab -->
        <div class="tab-pane fade show active" id="content" role="tabpanel">
            <?php if (count($meetings) > 0): ?>
                <?php foreach ($meetings as $meeting): ?>
                    <div class="meeting-premium-card">
                        <div class="meeting-label-header">
                            <h5>
                                <i class="fas fa-bookmark me-2" style="color: var(--teacher-indigo);"></i>
                                Pertemuan <?= $meeting['meeting_number'] ?>: <?= htmlspecialchars($meeting['title']) ?>
                            </h5>
                            <?php if ($is_teacher): ?>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;"
                                        onclick="openEditMeetingModal(<?= $meeting['id'] ?>, <?= $meeting['meeting_number'] ?>, '<?= htmlspecialchars(addslashes($meeting['title'])) ?>', '<?= htmlspecialchars(addslashes($meeting['description'] ?? '')) ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"
                                        onclick="confirmDeleteMeeting(<?= $meeting['id'] ?>, 'Session <?= $meeting['meeting_number'] ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button class="btn btn-sm btn-indigo-fill btn-premium px-3"
                                        onclick="openUploadModal(<?= $meeting['id'] ?>, 'material')">
                                        <i class="fas fa-plus me-1"></i> MATERI
                                    </button>
                                    <button class="btn btn-sm btn-warning btn-premium px-3"
                                        onclick="openUploadModal(<?= $meeting['id'] ?>, 'assignment')">
                                        <i class="fas fa-plus me-1"></i> TUGAS
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="meeting-body">
                            <?php if (count($meeting['materials']) > 0 || count($meeting['assignments']) > 0): ?>
                                <?php foreach ($meeting['materials'] as $material): ?>
                                    <div class="file-item-premium">
                                        <div class="d-flex align-items-center">
                                            <div class="file-icon-styled me-3" style="font-size: 24px;">
                                                <?php
                                                $icon = 'fa-file';
                                                $ext = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
                                                $file_icons = [
                                                    'pdf' => 'fa-file-pdf',
                                                    'doc' => 'fa-file-word',
                                                    'docx' => 'fa-file-word',
                                                    'ppt' => 'fa-file-powerpoint',
                                                    'pptx' => 'fa-file-powerpoint',
                                                    'xls' => 'fa-file-excel',
                                                    'xlsx' => 'fa-file-excel',
                                                    'jpg' => 'fa-file-image',
                                                    'jpeg' => 'fa-file-image',
                                                    'png' => 'fa-file-image',
                                                    'txt' => 'fa-file-alt',
                                                ];
                                                if (array_key_exists($ext, $file_icons))
                                                    $icon = $file_icons[$ext];
                                                ?>
                                                <i class="fas <?= $icon ?>" style="color: #64748b;"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h5 class="mb-0" style="font-weight: 700; color: #1e293b;">
                                                    <?= htmlspecialchars($material['title']) ?>
                                                </h5>
                                                <div class="d-flex align-items-center gap-3 mt-1">
                                                    <span class="badge-indigo-soft">MATERI</span>
                                                    <small class="text-muted" style="font-weight: 500;">
                                                        Diunggah oleh <?= htmlspecialchars($material['uploader_name']) ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <a href="../download.php?file=<?= urlencode($material['file_path']) ?>"
                                            class="btn btn-outline-primary" style="border-radius: 10px;" title="Download">
                                            <i class="fas fa-download"></i></a>
                                    </div>
                                <?php endforeach; ?>
                                <?php foreach ($meeting['assignments'] as $assignment): ?>
                                    <div class="file-item-premium">
                                        <div class="d-flex align-items-center">
                                            <div class="file-icon-styled me-3" style="font-size: 24px;">
                                                <i class="fas fa-shield-halved" style="color: #f59e0b;"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h5 class="mb-0" style="font-weight: 700; color: #1e293b;">
                                                    <?= htmlspecialchars($assignment['title']) ?>
                                                </h5>
                                                <div class="d-flex align-items-center gap-3 mt-1">
                                                    <span class="badge-indigo-soft"
                                                        style="background:#fef3c7; color:#d97706;">Tugas</span>
                                                    <small class="text-muted" style="font-weight: 500;">
                                                        <?= $assignment['submission_count'] ?> siswa mengumpulkan
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <a href="assignment_detail.php?id=<?= $assignment['id'] ?>"
                                            class="btn btn-indigo-fill btn-premium py-2">
                                            Lihat Tugas
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-tasks fa-3x text-muted mb-3 opacity-25"></i>
                                    <p class="text-secondary font-weight-bold">Belum ada tugas untuk pertemuan ini.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state-card mt-4">
                    <i class="fas fa-box-open fa-3x mb-3 opacity-25"></i>
                    <h3>Belum Ada Materi</h3>
                    <p>Materi pembelajaran belum tersedia untuk kelas ini.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Daftar Siswa Tab -->
        <div class="tab-pane fade" id="students" role="tabpanel">
            <div class="row">
                <?php if (count($students) > 0): ?>
                    <?php foreach ($students as $student): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="student-card-premium">
                                <?php if ($is_teacher): ?>
                                    <button class="remove-student-btn"
                                        onclick="confirmRemoveStudent(<?= $student['id'] ?>, '<?= htmlspecialchars(addslashes($student['full_name'])) ?>')"
                                        title="Keluarkan dari kelas">
                                        <i class="fas fa-user-minus"></i>
                                    </button>
                                <?php endif; ?>
                                <div class="d-flex align-items-center">
                                    <div class="student-avatar me-3">
                                        <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="mb-0 text-dark" style="font-weight: 700;">
                                            <?= htmlspecialchars($student['full_name']) ?>
                                        </h5>
                                        <div class="small text-muted mt-1">
                                            <i class="fas fa-id-badge me-1"></i> Class
                                            <?= htmlspecialchars($student['class']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2 border-top">
                                    <div class="small text-muted">
                                        <i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($student['email']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state-card w-100">
                        <i class="fas fa-users-slash fa-3x mb-3 opacity-25"></i>
                        <h3>Tidak Ada Siswa</h3>
                        <p>Belum ada siswa yang terdaftar di kelas ini.</p>
                        <?php if ($is_teacher): ?>
                            <a href="enroll_students.php?course=<?= $course_id ?>" class="btn btn-indigo-fill btn-premium mt-3">
                                <i class="fas fa-user-plus me-2"></i> Tambah Siswa
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Daftar Absensi Tab (Hanya untuk Guru) -->
        <?php if ($is_teacher): ?>
            <div class="tab-pane fade" id="attendance" role="tabpanel">
                <?php if (isset($attendances) && count($attendances) > 0): ?>
                    <div class="table-responsive">
                        <table class="table premium-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>PERTEMUAN</th>
                                    <th>TANGGAL</th>
                                    <?php if (in_array('start_time', $attendance_columns) && in_array('end_time', $attendance_columns)): ?>
                                        <th>WAKTU</th>
                                    <?php endif; ?>
                                    <th>STATUS</th>
                                    <th>KEHADIRAN</th>
                                    <th>AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendances as $att): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 700; color: var(--teacher-indigo);">PERTEMUAN
                                                <?= $att['meeting_number'] ?>
                                            </div>
                                            <small class="text-muted"><?= htmlspecialchars($att['meeting_title'] ?? '-') ?></small>
                                        </td>
                                        <td><?= date('d M Y', strtotime($att['attendance_date'])) ?></td>
                                        <td><?= date('H:i', strtotime($att['start_time'])) ?> -
                                            <?= date('H:i', strtotime($att['end_time'])) ?>
                                        </td>
                                        <td>
                                            <?php
                                            $now = new DateTime();
                                            $start = new DateTime($att['attendance_date'] . ' ' . $att['start_time']);
                                            $end = new DateTime($att['attendance_date'] . ' ' . $att['end_time']);
                                            $within_time = ($now >= $start && $now <= $end);

                                            if ($att['is_open'] == 1 && $within_time) {
                                                $status_text = "AKTIF";
                                                $status_class = "badge-indigo-soft";
                                                $status_icon = "fa-circle-dot";
                                            } elseif ($att['is_open'] == 1 && $now < $start) {
                                                $status_text = "MENDATANG";
                                                $status_class = "bg-info text-white";
                                                $status_icon = "fa-clock";
                                            } elseif ($now > $end) {
                                                $status_text = "BERAKHIR";
                                                $status_class = "bg-secondary text-white";
                                                $status_icon = "fa-hourglass-end";
                                            } else {
                                                $status_text = "TERKUNCI";
                                                $status_class = "bg-dark text-white";
                                                $status_icon = "fa-lock";
                                            }
                                            ?>
                                            <span class="badge <?= $status_class ?>" style="border-radius: 6px; padding: 6px 12px;">
                                                <i class="fas <?= $status_icon ?> me-1"></i> <?= $status_text ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-indigo-soft">
                                                <?= $att['present_count'] ?> / <?= count($students) ?> HADIR
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="attendance_detail.php?id=<?= $att['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary" style="border-radius: 8px;"
                                                    title="Lihat Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <form method="POST" class="d-inline m-0"
                                                    onsubmit="return confirm('Hapus data absensi ini?')">
                                                    <input type="hidden" name="attendance_id" value="<?= $att['id'] ?>">
                                                    <button type="submit" name="delete_attendance"
                                                        class="btn btn-sm btn-outline-danger" style="border-radius: 8px;"
                                                        title="Purge">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state-card">
                        <i class="fas fa-clipboard-user fa-3x mb-3 opacity-25"></i>
                        <h3>Belum Ada Presensi</h3>
                        <p>Belum ada data presensi yang dibuat untuk kursus ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Kelola Kursus Tab (Hanya untuk Guru) -->
        <?php if ($is_teacher): ?>
            <div class="tab-pane fade" id="manage" role="tabpanel">
                <div class="row">
                    <!-- NEW SESSION -->
                    <div class="col-md-6 mb-4">
                        <div class="card premium-card h-100">
                            <div class="card-body p-4">
                                <h5 class="card-title-premium mb-4">
                                    <i class="fas fa-plus-circle me-2"></i> BUAT PERTEMUAN BARU
                                </h5>
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Pertemuan Ke-</label>
                                        <input type="number" class="form-control" name="meeting_number" min="1" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Judul Pertemuan</label>
                                        <input type="text" class="form-control" name="title"
                                            placeholder="Contoh: Pengenalan Dasar" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Deskripsi (Opsional)</label>
                                        <textarea class="form-control" name="description" rows="3"></textarea>
                                    </div>
                                    <button type="submit" name="create_meeting"
                                        class="btn btn-indigo-fill btn-premium w-100 py-2">
                                        <i class="fas fa-save me-2"></i> SIMPAN PERTEMUAN
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- INITIALIZE LOG -->
                    <div class="col-md-6 mb-4">
                        <div class="card premium-card h-100">
                            <div class="card-body p-4">
                                <h5 class="card-title-premium mb-4" style="color: #059669;">
                                    <i class="fas fa-signature me-2"></i> BUAT DAFTAR ABSENSI
                                </h5>
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Select Session</label>
                                        <select class="form-select" name="meeting_number" required>
                                            <option value="">-- Pilih Pertemuan --</option>
                                            <?php foreach ($meetings as $m): ?>
                                                <option value="<?= $m['meeting_number'] ?>">
                                                    Pertemuan <?= $m['meeting_number'] ?> - <?= htmlspecialchars($m['title']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Absensi</label>
                                        <input type="date" class="form-control" name="attendance_date" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Waktu Mulai</label>
                                        <input type="time" class="form-control" name="start_time" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Waktu Selesai</label>
                                        <input type="time" class="form-control" name="end_time" required>
                                    </div>
                                    <button type="submit" name="create_attendance"
                                        class="btn btn-success btn-premium w-100 py-2"
                                        style="background: #059669; border: none;">
                                        <i class="fas fa-plus-circle me-1"></i> BUAT ABSENSI
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- SYSTEM CONFIG -->
                    <div class="col-md-6 mb-4">
                        <div class="card premium-card h-100">
                            <div class="card-body p-4">
                                <h5 class="card-title-premium mb-4" style="color: #dc2626;">
                                    <i class="fas fa-sliders me-2"></i> PENGATURAN KELAS
                                </h5>
                                <div class="d-grid gap-3">
                                    <a href="enroll_students.php?course=<?= $course_id ?>"
                                        class="btn btn-outline-primary btn-premium py-2 text-start">
                                        <i class="fas fa-user-plus me-2"></i> TAMBAH SISWA
                                    </a>
                                    <a href="edit_course.php?id=<?= $course_id ?>"
                                        class="btn btn-outline-success btn-premium py-2 text-start"
                                        style="color: #059669; border-color: #059669;">
                                        <i class="fas fa-edit me-2"></i> EDIT INFO KELAS
                                    </a>
                                    <form method="POST" action="courses.php" class="d-inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus kelas ini?')">
                                        <input type="hidden" name="course_id" value="<?= $course_id ?>">
                                        <button type="submit" name="delete_course"
                                            class="btn btn-outline-danger btn-premium py-2 w-100 text-start">
                                            <i class="fas fa-trash me-2"></i> HAPUS KELAS
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-indigo text-white" style="background: var(--teacher-indigo);">
                <h5 class="modal-title" id="uploadModalLabel">
                    <i class="fas fa-upload me-2"></i> UPLOAD ASSETS
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="meeting_id" id="modalMeetingId">
                <input type="hidden" name="file_type" id="modalFileType">
                <input type="hidden" name="course_id" value="<?= $course_id ?>">

                <div class="modal-body p-4">
                    <div class="mb-4">
                        <label class="form-label font-weight-bold">ASSET TITLE</label>
                        <input type="text" class="form-control" name="title" placeholder="Enter descriptive title"
                            required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label font-weight-bold">INTEL BRIEFING</label>
                        <textarea class="form-control" name="description" rows="3"
                            placeholder="Optional description..."></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label font-weight-bold">SELECT FILE</label>
                        <input type="file" class="form-control" name="file_upload" required>
                    </div>
                    <div id="assignmentFields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold">DEADLINE</label>
                                <input type="datetime-local" class="form-control" name="due_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold">MAX SCORE</label>
                                <input type="number" class="form-control" name="max_score" min="0" value="100">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal"
                        style="border-radius: 10px;">CANCEL</button>
                    <button type="submit" class="btn btn-indigo-fill px-4" style="border-radius: 10px;">DEPLOY
                        ASSET</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Siswa -->
<div class="modal fade" id="removeStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    EXPEL PERSONNEL
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form method="POST" id="removeStudentForm">
                <input type="hidden" name="student_id" id="removeStudentId">
                <div class="modal-body p-4 text-center">
                    <div class="mb-4">
                        <i class="fas fa-user-minus fa-4x text-danger opacity-25"></i>
                    </div>
                    <p class="mb-3" style="font-weight: 600; font-size: 1.1rem;">Are you sure you want to expel this
                        personnel from the course?</p>
                    <div class="alert alert-danger"
                        style="border-radius: 12px; background: #fee2e2; border: 1px solid #fecaca;">
                        <i class="fas fa-user me-2"></i>
                        <strong id="removeStudentName" class="text-danger"></strong>
                    </div>
                    <p class="text-muted small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Expelled personnel will lose all access to session briefings and tactical missions.
                    </p>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal"
                        style="border-radius: 10px;">CANCEL</button>
                    <button type="submit" name="remove_student" class="btn btn-danger px-4"
                        style="border-radius: 10px;">EXPEL</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pertemuan -->
<div class="modal fade" id="editMeetingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-indigo text-white border-0" style="background: var(--teacher-indigo);">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i> EDIT SESSION BRIEFING
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form method="POST" id="editMeetingForm">
                <input type="hidden" name="meeting_id" id="editMeetingId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">SESSION NUMBER</label>
                        <input type="number" class="form-control" name="meeting_number" id="editMeetingNumber" min="1"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">BRIEFING TITLE</label>
                        <input type="text" class="form-control" name="title" id="editMeetingTitle" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">BRIEFING INTEL (Optional)</label>
                        <textarea class="form-control" name="description" id="editMeetingDescription"
                            rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal"
                        style="border-radius: 10px;">CANCEL</button>
                    <button type="submit" name="edit_meeting" class="btn btn-indigo-fill px-4"
                        style="border-radius: 10px;">SAVE INTEL</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Pertemuan -->
<div class="modal fade" id="deleteMeetingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i> ABORT SESSION
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="deleteMeetingForm">
                <input type="hidden" name="meeting_id" id="deleteMeetingId">
                <div class="modal-body p-4 text-center">
                    <div class="mb-4">
                        <i class="fas fa-trash-can fa-4x text-danger opacity-10"></i>
                    </div>
                    <p class="mb-3" style="font-weight: 600; font-size: 1.1rem;">Are you sure you want to abort this
                        session briefing?</p>
                    <div class="alert alert-secondary border-0 mb-3" style="border-radius: 12px; background: #f8fafc;">
                        <i class="fas fa-folder-open me-2 text-indigo"></i>
                        <strong id="deleteMeetingName"></strong>
                    </div>
                    <div class="alert alert-danger"
                        style="border-radius: 12px; background: #fee2e2; border: 1px solid #fecaca; text-align: left;">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <strong>CRITICAL WARNING:</strong> All mission assets, tactical data, and check-in logs
                        associated with this session will be permanently purged!
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal"
                        style="border-radius: 10px;">CANCEL</button>
                    <button type="submit" name="delete_meeting" class="btn btn-danger px-4"
                        style="border-radius: 10px;">CONFIRM PURGE</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        /* Animasi masuk card */
        document.querySelectorAll('.meeting-card').forEach((card, i) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = '0.5s';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, i * 100);
        });

        /* Animasi tab */
        document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
            tab.addEventListener('click', () => {
                const target = document.querySelector(tab.dataset.bsTarget);
                if (!target) return;
                target.style.opacity = '0';
                setTimeout(() => {
                    target.style.transition = '.3s';
                    target.style.opacity = '1';
                }, 200);
            });
        });

        // Aktifkan tab berdasarkan hash URL
        if (window.location.hash) {
            const tabEl = document.querySelector(`[data-bs-target="${window.location.hash}"]`);
            if (tabEl) {
                const tab = new bootstrap.Tab(tabEl);
                tab.show();
            }
        }

    });
    // Fungsi untuk membuka modal upload
    function openUploadModal(meetingId, fileType) {
        document.getElementById('modalMeetingId').value = meetingId;
        document.getElementById('modalFileType').value = fileType;

        if (fileType === 'assignment') {
            document.getElementById('assignmentFields').style.display = 'block';
        } else {
            document.getElementById('assignmentFields').style.display = 'none';
        }

        // Reset form
        document.querySelector('#uploadModal form').reset();
        document.getElementById('modalMeetingId').value = meetingId;
        document.getElementById('modalFileType').value = fileType;

        // Tampilkan modal
        const modal = new bootstrap.Modal(document.getElementById('uploadModal'));
        modal.show();

    }
    // Fungsi untuk konfirmasi hapus siswa
    function confirmRemoveStudent(studentId, studentName) {
        document.getElementById('removeStudentId').value = studentId;
        document.getElementById('removeStudentName').textContent = studentName;
        const modal = new bootstrap.Modal(document.getElementById('removeStudentModal'));
        modal.show();

    }
    // Fungsi untuk membuka modal edit pertemuan
    function openEditMeetingModal(meetingId, meetingNumber, title, description) {
        document.getElementById('editMeetingId').value = meetingId;
        document.getElementById('editMeetingNumber').value = meetingNumber;
        document.getElementById('editMeetingTitle').value = title;
        document.getElementById('editMeetingDescription').value = description;

        const modal = new bootstrap.Modal(document.getElementById('editMeetingModal'));
        modal.show();

    }
    // Fungsi untuk konfirmasi hapus pertemuan
    function confirmDeleteMeeting(meetingId, meetingName) {
        document.getElementById('deleteMeetingId').value = meetingId;
        document.getElementById('deleteMeetingName').textContent = meetingName;
        const modal = new bootstrap.Modal(document.getElementById('deleteMeetingModal'));
        modal.show();
    }
    // Toast notification
    function showGameToast(message, type = 'success') {
        const container = document.getElementById('gameToastContainer');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = `game-toast ${type}`;
        toast.innerHTML = `
    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i>
    <span>${message}</span>
`;

        container.appendChild(toast);

        setTimeout(() => {
            toast.remove();
        }, 4000);
    }

    // Fungsi untuk mencegah event bubbling pada form di dalam button group
    document.querySelectorAll('.btn-group-absensi form').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.stopPropagation();
        });
    });

    // Fungsi untuk mengirim form saat tombol di button group diklik
    document.querySelectorAll('.btn-group-absensi form button').forEach(button => {
        button.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    });
</script>


<?php require_once '../includes/footer.php'; ?>