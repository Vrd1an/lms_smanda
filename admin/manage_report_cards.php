<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/ReportCardHelper.php';

if (!isAdmin()) {
    header('Location: ../login.php');
    exit();
}

ReportCardHelper::init($pdo);

$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// Handle generate report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $academic_year_id = (int)($_POST['academic_year_id'] ?? 0);
    $semester = $_POST['semester'] ?? '';

    if ($student_id && $academic_year_id && in_array($semester, ['Ganjil', 'Genap'])) {
        try {
            $report_card_id = ReportCardHelper::generateReportCard(
                $student_id,
                $academic_year_id,
                $semester,
                $_SESSION['user_id']
            );
            
            // Update ranking untuk kelas tersebut
            $stmt = $pdo->prepare("
                SELECT class_name FROM report_cards WHERE id = ?
            ");
            $stmt->execute([$report_card_id]);
            $report = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($report) {
                ReportCardHelper::updateRanking(
                    $report['class_name'],
                    $academic_year_id,
                    $semester
                );
            }

            $_SESSION['success'] = "Raport berhasil digenerate!";
            header('Location: manage_report_cards.php');
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal generate raport: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Data tidak lengkap!";
    }
}

// Handle publish/finalize
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $report_id = (int)($_POST['report_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($report_id && in_array($status, ['Draft', 'Published', 'Finalized'])) {
        try {
            $stmt = $pdo->prepare("UPDATE report_cards SET status = ? WHERE id = ?");
            $stmt->execute([$status, $report_id]);
            
            // Update ranking jika dipublish
            if ($status === 'Published' || $status === 'Finalized') {
                $stmt = $pdo->prepare("SELECT class_name, academic_year_id, semester FROM report_cards WHERE id = ?");
                $stmt->execute([$report_id]);
                $report = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($report) {
                    ReportCardHelper::updateRanking(
                        $report['class_name'],
                        $report['academic_year_id'],
                        $report['semester']
                    );
                }
            }
            
            $_SESSION['success'] = "Status raport berhasil diupdate!";
            header('Location: manage_report_cards.php');
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal update status: " . $e->getMessage();
        }
    }
}

// Get academic years
$stmt = $pdo->query("SELECT * FROM academic_years ORDER BY year DESC, semester DESC");
$academic_years = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all students
$stmt = $pdo->query("
    SELECT u.id, u.full_name, s.nis, s.class
    FROM users u
    JOIN students s ON s.user_id = u.id
    WHERE u.role = 'student'
    ORDER BY u.full_name
");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all report cards
$stmt = $pdo->query("
    SELECT rc.*, u.full_name as student_name, s.nis, ay.year as academic_year
    FROM report_cards rc
    JOIN users u ON rc.student_id = u.id
    JOIN students s ON s.user_id = u.id
    JOIN academic_years ay ON rc.academic_year_id = ay.id
    ORDER BY rc.created_at DESC
    LIMIT 50
");
$report_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kelola Raport Semester</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f7fb;
            font-family: 'Poppins', sans-serif;
        }

        .card {
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(0, 0, 0, .06);
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4e73df, #1e3cba);
            border: none;
            border-radius: 8px;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-Draft {
            background: #fff3cd;
            color: #856404;
        }

        .status-Published {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-Finalized {
            background: #d4edda;
            color: #155724;
        }
    </style>
</head>

<body>
    <div class="container mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-alt me-2"></i>Kelola Raport Semester</h2>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Generate New Report -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Generate Raport Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Siswa *</label>
                            <select name="student_id" class="form-select" required>
                                <option value="">Pilih Siswa</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?= $student['id'] ?>">
                                        <?= htmlspecialchars($student['full_name']) ?> 
                                        (NIS: <?= htmlspecialchars($student['nis']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Tahun Ajaran *</label>
                            <select name="academic_year_id" class="form-select" required>
                                <option value="">Pilih Tahun Ajaran</option>
                                <?php foreach ($academic_years as $ay): ?>
                                    <option value="<?= $ay['id'] ?>">
                                        <?= htmlspecialchars($ay['year']) ?> - <?= htmlspecialchars($ay['semester']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Semester *</label>
                            <select name="semester" class="form-select" required>
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" name="generate_report" class="btn btn-primary w-100">
                                <i class="fas fa-magic me-1"></i> Generate
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Report Cards List -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Raport</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>NIS</th>
                                <th>Tahun Ajaran</th>
                                <th>Semester</th>
                                <th>Kelas</th>
                                <th>Rata-rata</th>
                                <th>Predikat</th>
                                <th>Ranking</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($report_cards)): ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        Belum ada raport yang digenerate
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($report_cards as $rc): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($rc['student_name']) ?></td>
                                        <td><?= htmlspecialchars($rc['nis']) ?></td>
                                        <td><?= htmlspecialchars($rc['academic_year']) ?></td>
                                        <td><?= htmlspecialchars($rc['semester']) ?></td>
                                        <td><?= htmlspecialchars($rc['class_name']) ?></td>
                                        <td><strong><?= number_format($rc['average_score'], 2) ?></strong></td>
                                        <td>
                                            <span class="badge bg-success">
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
                                            <span class="status-badge status-<?= $rc['status'] ?>">
                                                <?= htmlspecialchars($rc['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="view_report_card.php?id=<?= $rc['id'] ?>" 
                                                   class="btn btn-info" title="Lihat">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-warning" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#statusModal<?= $rc['id'] ?>" 
                                                        title="Ubah Status">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </div>

                                            <!-- Status Modal -->
                                            <div class="modal fade" id="statusModal<?= $rc['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Ubah Status Raport</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="report_id" value="<?= $rc['id'] ?>">
                                                                <label class="form-label">Status</label>
                                                                <select name="status" class="form-select" required>
                                                                    <option value="Draft" <?= $rc['status'] === 'Draft' ? 'selected' : '' ?>>Draft</option>
                                                                    <option value="Published" <?= $rc['status'] === 'Published' ? 'selected' : '' ?>>Published</option>
                                                                    <option value="Finalized" <?= $rc['status'] === 'Finalized' ? 'selected' : '' ?>>Finalized</option>
                                                                </select>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" name="update_status" class="btn btn-primary">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
