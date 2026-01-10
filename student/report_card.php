<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/ReportCardHelper.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

ReportCardHelper::init($pdo);

$student_id = $_SESSION['user_id'];

// Get all report cards for this student
$stmt = $pdo->prepare("
    SELECT rc.*, ay.year as academic_year, ay.semester
    FROM report_cards rc
    JOIN academic_years ay ON rc.academic_year_id = ay.id
    WHERE rc.student_id = ?
    AND rc.status IN ('Published', 'Finalized')
    ORDER BY ay.year DESC, rc.semester DESC
");
$stmt->execute([$student_id]);
$report_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If viewing specific report
$report_card_id = (int)($_GET['id'] ?? 0);
$current_report = null;

if ($report_card_id) {
    $stmt = $pdo->prepare("
        SELECT rc.*, ay.year as academic_year, ay.semester
        FROM report_cards rc
        JOIN academic_years ay ON rc.academic_year_id = ay.id
        WHERE rc.id = ? AND rc.student_id = ?
        AND rc.status IN ('Published', 'Finalized')
    ");
    $stmt->execute([$report_card_id, $student_id]);
    $current_report = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($current_report) {
        // Get subjects
        $stmt = $pdo->prepare("
            SELECT * FROM report_card_subjects
            WHERE report_card_id = ?
            ORDER BY course_name
        ");
        $stmt->execute([$report_card_id]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get assignments detail
        foreach ($subjects as &$subject) {
            $stmt = $pdo->prepare("
                SELECT * FROM report_card_assignments
                WHERE report_card_subject_id = ?
                ORDER BY submitted_at
            ");
            $stmt->execute([$subject['id']]);
            $subject['assignments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Raport Semester Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white;
            }
        }

        body {
            background: #f4f7fb;
            font-family: 'Poppins', sans-serif;
        }

        .report-card {
            background: white;
            padding: 40px;
            margin: 20px 0;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 10px;
        }

        .header-school {
            text-align: center;
            border-bottom: 3px solid #4e73df;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header-school h2 {
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }

        .header-school p {
            margin: 5px 0;
            color: #555;
        }

        .student-info {
            margin-bottom: 30px;
        }

        .info-row {
            display: flex;
            margin-bottom: 10px;
        }

        .info-label {
            width: 180px;
            font-weight: 600;
            color: #555;
        }

        .info-value {
            flex: 1;
            color: #333;
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }

        .grades-table th,
        .grades-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }

        .grades-table th {
            background: #4e73df;
            color: white;
            font-weight: 600;
        }

        .grades-table tr:nth-child(even) {
            background: #f8f9fa;
        }

        .grade-badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 14px;
        }

        .grade-A { background: #28a745; color: white; }
        .grade-B { background: #17a2b8; color: white; }
        .grade-C { background: #ffc107; color: #333; }
        .grade-D { background: #fd7e14; color: white; }
        .grade-E { background: #dc3545; color: white; }

        .summary-box {
            background: #e9ecef;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .summary-label {
            font-weight: 600;
            color: #555;
        }

        .summary-value {
            font-weight: 700;
            color: #2c3e50;
            font-size: 18px;
        }
    </style>
</head>

<body>
    <div class="container mt-4 mb-5">
        <div class="no-print mb-4">
            <h2><i class="fas fa-file-alt me-2"></i>Raport Semester Saya</h2>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>

        <?php if ($current_report): ?>
            <!-- View Specific Report -->
            <div class="no-print mb-3">
                <a href="report_card.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar
                </a>
                <button onclick="window.print()" class="btn btn-primary ms-2">
                    <i class="fas fa-print me-1"></i> Cetak
                </button>
            </div>

            <div class="report-card">
                <!-- Header -->
                <div class="header-school">
                    <h2>SMAN 2 CIANJUR</h2>
                    <p>Jl. Raya Cianjur No. 123, Cianjur 43213</p>
                    <p><strong>RAPORT SEMESTER</strong></p>
                </div>

                <!-- Student Info -->
                <div class="student-info">
                    <h4 class="mb-3">Informasi Siswa</h4>
                    <div class="info-row">
                        <div class="info-label">Nama Lengkap:</div>
                        <div class="info-value"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Kelas:</div>
                        <div class="info-value"><?= htmlspecialchars($current_report['class_name']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Tahun Ajaran:</div>
                        <div class="info-value"><?= htmlspecialchars($current_report['academic_year']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Semester:</div>
                        <div class="info-value"><?= htmlspecialchars($current_report['semester']) ?></div>
                    </div>
                </div>

                <!-- Grades Table -->
                <h4 class="mb-3">Nilai Mata Pelajaran</h4>
                <table class="grades-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Mata Pelajaran</th>
                            <th>Guru</th>
                            <th>Nilai Rata-rata</th>
                            <th>Predikat</th>
                            <th>Tugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subjects)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada data nilai
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($subject['course_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($subject['teacher_name']) ?></td>
                                    <td><strong><?= number_format($subject['average_score'], 2) ?></strong></td>
                                    <td>
                                        <span class="grade-badge grade-<?= $subject['grade_letter'] ?>">
                                            <?= htmlspecialchars($subject['grade_letter']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $subject['completed_assignments'] ?>/<?= $subject['total_assignments'] ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Summary -->
                <div class="summary-box">
                    <div class="summary-item">
                        <span class="summary-label">Total Mata Pelajaran:</span>
                        <span class="summary-value"><?= $current_report['total_courses'] ?> Mata Pelajaran</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Nilai Rata-rata Keseluruhan:</span>
                        <span class="summary-value"><?= number_format($current_report['average_score'], 2) ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Predikat Keseluruhan:</span>
                        <span class="summary-value">
                            <span class="grade-badge grade-<?= ReportCardHelper::calculateGrade($current_report['average_score']) ?>">
                                <?= ReportCardHelper::calculateGrade($current_report['average_score']) ?>
                            </span>
                        </span>
                    </div>
                    <?php if ($current_report['rank_in_class']): ?>
                        <div class="summary-item">
                            <span class="summary-label">Ranking di Kelas:</span>
                            <span class="summary-value">
                                <?= $current_report['rank_in_class'] ?>/<?= $current_report['total_students_in_class'] ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Notes -->
                <?php if ($current_report['homeroom_teacher_notes']): ?>
                    <div class="mt-4">
                        <h5>Catatan Wali Kelas:</h5>
                        <p style="white-space: pre-wrap;"><?= htmlspecialchars($current_report['homeroom_teacher_notes']) ?></p>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- List of Report Cards -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Raport Semester</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($report_cards)): ?>
                        <div class="alert alert-info text-center py-4">
                            <i class="fas fa-info-circle me-2"></i>
                            Belum ada raport yang tersedia. Raport akan muncul setelah admin mengpublishnya.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tahun Ajaran</th>
                                        <th>Semester</th>
                                        <th>Kelas</th>
                                        <th>Rata-rata</th>
                                        <th>Predikat</th>
                                        <th>Ranking</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($report_cards as $rc): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($rc['academic_year']) ?></td>
                                            <td><?= htmlspecialchars($rc['semester']) ?></td>
                                            <td><?= htmlspecialchars($rc['class_name']) ?></td>
                                            <td><strong><?= number_format($rc['average_score'], 2) ?></strong></td>
                                            <td>
                                                <span class="grade-badge grade-<?= ReportCardHelper::calculateGrade($rc['average_score']) ?>">
                                                    <?= ReportCardHelper::calculateGrade($rc['average_score']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($rc['rank_in_class']): ?>
                                                    <?= $rc['rank_in_class'] ?>/<?= $rc['total_students_in_class'] ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="report_card.php?id=<?= $rc['id'] ?>" 
                                                   class="btn btn-primary btn-sm">
                                                    <i class="fas fa-eye me-1"></i> Lihat
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
