<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/auto_attendance_checker.php';
require_once '../includes/EmailHelper.php';

if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$assignment_id = (int) ($_GET['id'] ?? 0);
$student_id = $_SESSION['user_id'];

/* ================= AMBIL DETAIL TUGAS ================= */
$stmt = $pdo->prepare("
    SELECT a.*, c.course_name, c.teacher_id, u.full_name as teacher_name, u.email as teacher_email
    FROM assignments a
    JOIN courses c ON c.id = a.course_id
    JOIN users u ON u.id = c.teacher_id
    WHERE a.id = ?
");
$stmt->execute([$assignment_id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    header('Location: dashboard.php');
    exit();
}

$course_id = $assignment['course_id'];
$meeting_number = $assignment['meeting_number'];

/* ================= CEK STATUS PENGUMPULAN SISWA ================= */
$stmt = $pdo->prepare("SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ?");
$stmt->execute([$assignment_id, $student_id]);
$submission = $stmt->fetch();

/* ================= AMBIL MATERI REFERENSI (Pertemuan Sama) ================= */
$stmt = $pdo->prepare("
    SELECT * FROM materials 
    WHERE course_id = ? AND meeting_number = ?
");
$stmt->execute([$course_id, $meeting_number]);
$materials = $stmt->fetchAll();

/* ================= HANDLE POST PENGUMPULAN ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['submission_file'])) {
    require_once '../includes/upload_helper.php';

    $file = $_FILES['submission_file'];

    // Upload to Supabase
    $fileUrl = uploadSubmissionToSupabase($file, $student_id, $assignment_id);

    if ($fileUrl) {
        try {
            if ($submission) {
                // Update existing submission
                $stmt = $pdo->prepare("UPDATE submissions SET file_path = ?, submitted_at = NOW() WHERE id = ?");
                $stmt->execute([$fileUrl, $submission['id']]);
            } else {
                // Create new submission
                $stmt = $pdo->prepare("INSERT INTO submissions (assignment_id, student_id, file_path, submitted_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$assignment_id, $student_id, $fileUrl]);
            }

            $submission_id = $submission ? $submission['id'] : $pdo->lastInsertId();
            $submittedAt = date('Y-m-d H:i:s');
            $loginLink = 'http://localhost/lms/login.php';

            // Send email notification to teacher
            if (!empty($assignment['teacher_email'])) {
                EmailHelper::sendSubmissionNotification(
                    $assignment['teacher_email'],
                    $assignment['teacher_name'],
                    $_SESSION['full_name'],
                    $assignment['course_name'],
                    $assignment['title'],
                    $submittedAt,
                    $loginLink,
                    $assignment['teacher_id'],
                    $submission_id
                );
            }

            $_SESSION['success'] = "Tugas berhasil dikumpulkan! Menunggu penilaian dari guru.";
            header("Location: assignment_detail.php?id=$assignment_id");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menyimpan submission: " . $e->getMessage();
        }
    }
    // Error message already set by uploadSubmissionToSupabase if upload failed
}

$page_title = "Detail Tugas - " . htmlspecialchars($assignment['title']);
require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($page_title) ?></title>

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

        .btn-success-gradient {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-success-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
            color: white;
        }

        /* ===== FILE ITEMS ===== */
        .file-item {
            padding: 18px 25px;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            color: inherit;
        }

        .file-item:hover {
            background: #f8f9fc;
            padding-left: 30px;
            color: var(--primary-blue);
        }

        .file-item:last-child {
            border-bottom: none;
        }

        /* ===== BADGE MATERI & TUGAS ===== */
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

        /* ===== SUBMISSION AREA ===== */
        .submission-area {
            background: #fff;
            padding: 25px;
            border-radius: 18px;
            border: 2px dashed #4e73df;
        }

        /* ===== INFO BOX ===== */
        .info-box {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 1px solid #dee2e6;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }

        /* ===== STATUS BADGE ===== */
        .badge-custom {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .course-header {
                padding: 20px;
            }

            .course-header h3 {
                font-size: 22px;
            }

            .course-header .d-flex {
                flex-direction: column;
                text-align: center;
            }

            .course-header .btn {
                margin-top: 15px;
                width: 100%;
            }

            .absensi-info {
                flex-direction: column;
                align-items: flex-start;
            }

            .btn-absen {
                width: 100%;
                margin-top: 10px;
            }

            .meeting-header h5 {
                font-size: 18px;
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
                    <h3 class="mb-1"><i class="fas fa-tasks me-2"></i> <?= htmlspecialchars($assignment['title']) ?>
                    </h3>
                    <p class="mb-0 opacity-75">
                        <i class="fas fa-graduation-cap me-1"></i>
                        <?= htmlspecialchars($assignment['course_name']) ?> • Pertemuan
                        <?= $assignment['meeting_number'] ?>
                    </p>
                </div>
                <a href="course_detail.php?id=<?= $course_id ?>" class="btn btn-light">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Kelas
                </a>
            </div>
        </div>

        <!-- FLASH MESSAGES -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
                <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                <i class="fas fa-exclamation-circle me-2"></i> <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- LEFT COLUMN: INFO & MATERIALS -->
            <div class="col-lg-8">
                <div class="meeting-card">
                    <div class="meeting-header">
                        <h5><i class="fas fa-info-circle me-2 text-warning"></i> Instruksi & Berkas Tugas</h5>
                    </div>
                    <div class="p-4">
                        <div class="mb-4">
                            <p class="text-muted" style="line-height: 1.8;">
                                <?= nl2br(htmlspecialchars($assignment['description'])) ?>
                            </p>
                        </div>

                        <?php if ($assignment['file_path']): ?>
                            <div class="info-box d-flex justify-content-between align-items-center flex-wrap">
                                <div class="d-flex align-items-center mb-2 mb-sm-0">
                                    <i class="fas fa-file-pdf fa-2x text-danger me-3"></i>
                                    <div>
                                        <h6 class="mb-0 fw-bold">Berkas Lampiran Tugas</h6>
                                        <small class="text-muted"><?= basename($assignment['file_path']) ?></small>
                                    </div>
                                </div>
                                <a href="<?= htmlspecialchars($assignment['file_path']) ?>" download
                                    class="btn btn-outline-primary">
                                    <i class="fas fa-download me-1"></i> Unduh Berkas
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($materials): ?>
                    <div class="meeting-card">
                        <div class="meeting-header">
                            <h5><i class="fas fa-book-reader me-2 text-info"></i> Materi Pendukung</h5>
                        </div>
                        <div>
                            <?php foreach ($materials as $mat): ?>
                                <a href="<?= htmlspecialchars($mat['file_path']) ?>" download class="file-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <i
                                                class="fas <?= (strtolower(pathinfo($mat['file_path'], PATHINFO_EXTENSION)) === 'pdf') ? 'fa-file-pdf text-danger' : 'fa-file-alt text-primary' ?> me-2"></i>
                                            <b><?= htmlspecialchars($mat['title']) ?></b><br>
                                            <small class="text-muted">Materi Pertemuan <?= $meeting_number ?></small>
                                        </div>
                                        <i class="fas fa-download opacity-50"></i>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT COLUMN: SUBMISSION -->
            <div class="col-lg-4">
                <div class="meeting-card">
                    <div class="meeting-header">
                        <h5><i class="fas fa-upload me-2 text-success"></i> Status Pengumpulan</h5>
                    </div>
                    <div class="p-4">
                        <?php if ($submission): ?>
                            <div class="text-center mb-4">
                                <span class="badge-custom bg-success text-white mb-3 d-inline-block">
                                    <i class="fas fa-check-double me-1"></i> Sudah Dikumpulkan
                                </span>
                                <div class="small text-muted mb-3">
                                    <i class="far fa-clock me-1"></i> Dikirim pada:
                                    <?= date('d M Y, H:i', strtotime($submission['submitted_at'])) ?>
                                </div>
                                <div class="p-3 bg-light rounded-3 border mb-3">
                                    <div class="text-truncate small fw-bold mb-2">
                                        <i class="fas fa-file-alt me-1"></i> <?= basename($submission['file_path']) ?>
                                    </div>
                                    <a href="<?= htmlspecialchars($submission['file_path']) ?>" download
                                        class="btn btn-outline-success btn-sm w-100">
                                        <i class="fas fa-eye me-1"></i> Lihat Jawaban Saya
                                    </a>
                                </div>
                                <hr>
                                <p class="small text-muted">Ingin memperbarui jawaban?</p>
                            </div>
                        <?php else: ?>
                            <div class="text-center mb-4">
                                <span class="badge-custom bg-warning text-dark mb-3 d-inline-block">
                                    <i class="fas fa-exclamation-triangle me-1"></i> Belum Dikumpulkan
                                </span>
                                <p class="small text-muted">Silakan unggah jawaban Anda sebelum waktu habis.</p>
                            </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-secondary">Unggah Jawaban (PDF, DOCX, ZIP,
                                    JPG)</label>
                                <div class="submission-area">
                                    <input type="file" name="submission_file"
                                        class="form-control border-0 bg-transparent p-0" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success-gradient w-100">
                                <i class="fas fa-paper-plane me-2"></i>
                                <?= $submission ? 'Perbarui Pengumpulan' : 'Kumpulkan Sekarang' ?>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- TEACHER INFO -->
                <div class="meeting-card bg-light border-0">
                    <div class="p-4 text-center">
                        <div class="mb-3">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($assignment['teacher_name']) ?>&background=4e73df&color=fff&rounded=true&size=64"
                                alt="Teacher">
                        </div>
                        <h6><?= htmlspecialchars($assignment['teacher_name']) ?></h6>
                        <small class="text-muted">Guru Pengampu Mata Pelajaran</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>