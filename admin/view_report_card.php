<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/ReportCardHelper.php';

if (!isAdmin()) {
    header('Location: ../login.php');
    exit();
}

ReportCardHelper::init($pdo);

$report_card_id = (int)($_GET['id'] ?? 0);

if (!$report_card_id) {
    header('Location: manage_report_cards.php');
    exit();
}

// Get report card details
$stmt = $pdo->prepare("
    SELECT rc.*, u.full_name as student_name, s.nis, 
           ay.year as academic_year, ay.semester,
           creator.full_name as creator_name
    FROM report_cards rc
    JOIN users u ON rc.student_id = u.id
    JOIN students s ON s.user_id = u.id
    JOIN academic_years ay ON rc.academic_year_id = ay.id
    LEFT JOIN users creator ON rc.created_by = creator.id
    WHERE rc.id = ?
");
$stmt->execute([$report_card_id]);
$report_card = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report_card) {
    header('Location: manage_report_cards.php');
    exit();
}

// Get subjects
$stmt = $pdo->prepare("
    SELECT * FROM report_card_subjects
    WHERE report_card_id = ?
    ORDER BY course_name
");
$stmt->execute([$report_card_id]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get assignments detail for each subject
foreach ($subjects as &$subject) {
    $stmt = $pdo->prepare("
        SELECT * FROM report_card_assignments
        WHERE report_card_subject_id = ?
        ORDER BY submitted_at
    ");
    $stmt->execute([$subject['id']]);
    $subject['assignments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Raport Semester - <?= htmlspecialchars($report_card['student_name']) ?></title>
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

        .assignment-details {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            font-size: 13px;
        }

        .assignment-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #dee2e6;
        }

        .assignment-item:last-child {
            border-bottom: none;
        }
    </style>
</head>

<body>
    <div class="container mt-4 mb-5">
        <div class="no-print mb-4">
            <a href="manage_report_cards.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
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
                    <div class="info-value"><?= htmlspecialchars($report_card['student_name']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">NIS:</div>
                    <div class="info-value"><?= htmlspecialchars($report_card['nis']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Kelas:</div>
                    <div class="info-value"><?= htmlspecialchars($report_card['class_name']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Tahun Ajaran:</div>
                    <div class="info-value"><?= htmlspecialchars($report_card['academic_year']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Semester:</div>
                    <div class="info-value"><?= htmlspecialchars($report_card['semester']) ?></div>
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
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subjects)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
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
                                <td>
                                    <?php if (!empty($subject['assignments'])): ?>
                                        <button class="btn btn-sm btn-info" 
                                                type="button" 
                                                data-bs-toggle="collapse" 
                                                data-bs-target="#assignments<?= $subject['id'] ?>">
                                            <i class="fas fa-list"></i> Lihat
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if (!empty($subject['assignments'])): ?>
                                <tr>
                                    <td colspan="7" class="p-0">
                                        <div class="collapse" id="assignments<?= $subject['id'] ?>">
                                            <div class="assignment-details">
                                                <strong>Detail Tugas:</strong>
                                                <?php foreach ($subject['assignments'] as $assignment): ?>
                                                    <div class="assignment-item">
                                                        <span>
                                                            <?= htmlspecialchars($assignment['assignment_title']) ?>
                                                            (<?= date('d M Y', strtotime($assignment['submitted_at'])) ?>)
                                                        </span>
                                                        <span>
                                                            <strong><?= number_format($assignment['score'], 2) ?></strong> / 
                                                            <?= $assignment['max_score'] ?>
                                                        </span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Summary -->
            <div class="summary-box">
                <div class="summary-item">
                    <span class="summary-label">Total Mata Pelajaran:</span>
                    <span class="summary-value"><?= $report_card['total_courses'] ?> Mata Pelajaran</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Nilai Rata-rata Keseluruhan:</span>
                    <span class="summary-value"><?= number_format($report_card['average_score'], 2) ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Predikat Keseluruhan:</span>
                    <span class="summary-value">
                        <span class="grade-badge grade-<?= ReportCardHelper::calculateGrade($report_card['average_score']) ?>">
                            <?= ReportCardHelper::calculateGrade($report_card['average_score']) ?>
                        </span>
                    </span>
                </div>
                <?php if ($report_card['rank_in_class']): ?>
                    <div class="summary-item">
                        <span class="summary-label">Ranking di Kelas:</span>
                        <span class="summary-value">
                            <?= $report_card['rank_in_class'] ?>/<?= $report_card['total_students_in_class'] ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Notes -->
            <?php if ($report_card['notes'] || $report_card['homeroom_teacher_notes']): ?>
                <div class="mt-4">
                    <?php if ($report_card['homeroom_teacher_notes']): ?>
                        <h5>Catatan Wali Kelas:</h5>
                        <p style="white-space: pre-wrap;"><?= htmlspecialchars($report_card['homeroom_teacher_notes']) ?></p>
                    <?php endif; ?>
                    
                    <?php if ($report_card['notes']): ?>
                        <h5>Catatan:</h5>
                        <p style="white-space: pre-wrap;"><?= htmlspecialchars($report_card['notes']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Footer -->
            <div class="mt-5 pt-4 border-top">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <p style="margin-top: 60px;">
                            Mengetahui,<br>
                            Orang Tua/Wali
                        </p>
                        <div style="border-top: 1px solid #333; width: 200px; margin: 0 auto;"></div>
                    </div>
                    <div class="col-md-4 text-center">
                        <p style="margin-top: 60px;">
                            Wali Kelas
                        </p>
                        <div style="border-top: 1px solid #333; width: 200px; margin: 0 auto;"></div>
                    </div>
                    <div class="col-md-4 text-center">
                        <p>
                            Cianjur, <?= date('d F Y') ?><br>
                            Kepala Sekolah
                        </p>
                        <div style="border-top: 1px solid #333; width: 200px; margin: 60px auto 0;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
