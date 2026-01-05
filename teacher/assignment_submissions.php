<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$assignment_id = (int) ($_GET['id'] ?? 0);

/* ===== ambil tugas ===== */
$stmt = $pdo->prepare("
    SELECT a.*, c.course_name
    FROM assignments a
    JOIN courses c ON c.id=a.course_id
    WHERE a.id=?
");
$stmt->execute([$assignment_id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    die("Tugas tidak ditemukan");
}

/* ===== HANDLE GRADING ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    $submission_id = (int) $_POST['submission_id'];
    $score = (int) $_POST['score'];
    $student_id = (int) $_POST['student_id'];

    // Validate score
    if ($score < 0 || $score > 100) {
        $_SESSION['error'] = "Nilai harus antara 0-100";
    } else {
        try {
            // Update score
            $stmt = $pdo->prepare("UPDATE submissions SET score = ?, graded_at = NOW() WHERE id = ?");
            $stmt->execute([$score, $submission_id]);

            // GAMIFICATION: Award XP based on score
            require_once '../includes/GamificationHelper.php';
            GamificationHelper::init($pdo);
            $xp_awarded = GamificationHelper::awardXPForGrade($student_id, $score, $assignment['title'], $submission_id);

            if ($xp_awarded > 0) {
                $_SESSION['success'] = "Nilai berhasil disimpan! Siswa mendapat +{$xp_awarded} XP";
            } else {
                $_SESSION['success'] = "Nilai berhasil disimpan!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menyimpan nilai: " . $e->getMessage();
        }
    }

    header("Location: assignment_submissions.php?id=$assignment_id");
    exit();
}

/* ===== ambil submissions ===== */
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name
    FROM submissions s
    JOIN users u ON u.id=s.student_id
    WHERE s.assignment_id=?
    ORDER BY s.submitted_at DESC
");
$stmt->execute([$assignment_id]);
$subs = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Pengumpulan Tugas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .container-premium {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .page-header h2 {
            color: #2d3748;
            font-weight: 800;
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header .breadcrumb {
            background: none;
            padding: 0;
            margin: 0;
            font-size: 14px;
        }

        .premium-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 30px;
        }

        .info-card {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .info-card h4 {
            font-weight: 700;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-card p {
            margin: 5px 0;
            opacity: 0.9;
        }

        .table-premium {
            margin-bottom: 0;
        }

        .table-premium thead th {
            background: linear-gradient(135deg, #f8f9fc, #e9ecef);
            color: #4a5568;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            border: none;
            padding: 15px;
        }

        .table-premium tbody tr {
            border-bottom: 1px solid #e9ecef;
            transition: all 0.3s;
        }

        .table-premium tbody tr:hover {
            background: #f8f9fc;
            transform: translateX(5px);
        }

        .table-premium tbody td {
            padding: 15px;
            vertical-align: middle;
        }

        .badge-score {
            font-size: 16px;
            padding: 10px 16px;
            border-radius: 10px;
            font-weight: 700;
        }

        .grade-form {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .grade-form input {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 8px 12px;
            font-weight: 600;
        }

        .grade-form input:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
        }

        .btn-grade {
            background: linear-gradient(135deg, #1cc88a, #17a673);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 10px;
            font-weight: 700;
            transition: all 0.3s;
        }

        .btn-grade:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(28, 200, 138, 0.3);
        }

        .btn-download {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.3);
            color: white;
        }

        .btn-back {
            background: white;
            color: #4a5568;
            border: 2px solid #e9ecef;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: #f8f9fc;
            border-color: #4e73df;
            color: #4e73df;
            transform: translateX(-5px);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 64px;
            color: #cbd5e0;
            margin-bottom: 20px;
        }

        .empty-state p {
            color: #718096;
            font-size: 16px;
        }

        @media (max-width: 768px) {
            .container-premium {
                padding: 0 15px;
            }

            .page-header h2 {
                font-size: 24px;
            }

            .premium-card {
                padding: 20px;
            }

            .table-responsive {
                border-radius: 15px;
            }
        }
    </style>

</head>

<body>

    <div class="container-premium py-4">

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 15px;">
                <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 15px;">
                <i class="fas fa-exclamation-triangle me-2"></i><?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- ===== DETAIL TUGAS ===== -->
        <div class="premium-card header-info-card mb-3">

            <h4>
                <i class="fas fa-tasks me-2"></i>
                <?= htmlspecialchars($assignment['title']) ?>
            </h4>

            <p class="mb-2" style="opacity: 0.9; font-weight: 600;"><?= htmlspecialchars($assignment['course_name']) ?>
            </p>

            <?php if (!empty($assignment['description'])): ?>
                <p style="opacity: 0.8; font-size: 14px;"><?= htmlspecialchars($assignment['description']) ?></p>
            <?php endif; ?>

            <?php if (!empty($assignment['file_path'])): ?>
                <a href="<?= htmlspecialchars($assignment['file_path']) ?>" download class="btn btn-light mt-2"
                    style="border-radius: 10px; font-weight: 700; color: var(--primary-blue);">
                    <i class="fas fa-download me-1"></i>
                    Download File Tugas
                </a>
            <?php endif; ?>

        </div>

        <!-- ===== DAFTAR PENGUMPULAN SISWA ===== -->
        <div class="premium-card">

            <h5 class="mb-4" style="color: #2d3748; font-weight: 800;">
                <i class="fas fa-users me-2 text-primary"></i>
                Daftar Pengumpulan
            </h5>

            <?php if ($subs): ?>

                <div class="table-responsive">
                    <table class="table premium-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Tanggal Terkirim</th>
                                <th>Nilai</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($subs as $s): ?>
                                <tr>
                                    <td class="align-middle">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($s['full_name']) ?></div>
                                    </td>
                                    <td class="align-middle"><?= date('d M Y, H:i', strtotime($s['submitted_at'])) ?></td>

                                    <td class="align-middle">
                                        <?php if ($s['score'] !== null): ?>
                                            <span class="badge bg-success" style="font-size: 14px; padding: 8px 12px;">
                                                <?= $s['score'] ?>
                                            </span>
                                        <?php else: ?>
                                            <form method="POST" class="d-inline-flex align-items-center gap-2">
                                                <input type="hidden" name="submission_id" value="<?= $s['id'] ?>">
                                                <input type="hidden" name="student_id" value="<?= $s['student_id'] ?>">
                                                <input type="number" name="score" min="0" max="100"
                                                    class="form-control form-control-sm" style="width: 80px;" placeholder="0-100"
                                                    required>
                                                <button type="submit" name="grade_submission" class="btn btn-sm btn-success"
                                                    style="border-radius: 8px; font-weight: 700;">
                                                    <i class="fas fa-check"></i> Nilai
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>

                                    <td class="align-middle">
                                        <?php if (!empty($s['file_path'])): ?>
                                            <a href="<?= htmlspecialchars($s['file_path']) ?>" download
                                                class="btn btn-sm btn-primary" style="border-radius: 8px; font-weight: 700;">
                                                <i class="fas fa-download me-1"></i>
                                                Download
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small">No file</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x mb-3" style="opacity: 0.2;"></i>
                    <p class="text-muted">Belum ada siswa yang mengumpulkan tugas ini.</p>
                </div>

            <?php endif; ?>

            <div class="mt-4">
                <a href="javascript:history.back()" class="btn btn-outline-secondary"
                    style="border-radius: 10px; font-weight: 700;">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>

        </div>

    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>

</html>