<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$assignment_id = (int) ($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Fetch assignment details with course check
$stmt = $pdo->prepare("
    SELECT a.*, c.course_name, c.teacher_id 
    FROM assignments a
    JOIN courses c ON c.id = a.course_id
    WHERE a.id = ? AND c.teacher_id = ?
");
$stmt->execute([$assignment_id, $user_id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    die("Tugas tidak ditemukan atau Anda tidak memiliki akses.");
}

// Stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE assignment_id = ?");
$stmt->execute([$assignment_id]);
$submission_count = $stmt->fetchColumn();

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_assignment'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'];

    try {
        $stmt = $pdo->prepare("UPDATE assignments SET title = ?, description = ?, due_date = ? WHERE id = ?");
        $stmt->execute([$title, $description, $due_date, $assignment_id]);
        $_SESSION['success'] = "Tugas berhasil diperbarui.";

        // Refresh data
        $assignment['title'] = $title;
        $assignment['description'] = $description;
        $assignment['due_date'] = $due_date;

    } catch (PDOException $e) {
        $error = "Gagal memperbarui tugas: " . $e->getMessage();
    }
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tugas</title>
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

        .nav-pills .nav-link {
            border-radius: 12px;
            font-weight: 600;
            padding: 12px 24px;
            color: #4a5568;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .nav-pills .nav-link:hover {
            background: #f8f9fc;
            border-color: #e9ecef;
        }

        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            box-shadow: 0 4px 12px rgba(78, 115, 223, 0.3);
        }

        .stat-box {
            background: linear-gradient(135deg, #f8f9fc, #e9ecef);
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            border: 2px solid #e9ecef;
        }

        .stat-number {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, #4e73df, #224abe);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 13px;
            color: #718096;
            text-transform: uppercase;
            font-weight: 700;
            margin-top: 10px;
        }

        .btn-premium {
            border-radius: 12px;
            padding: 12px 28px;
            font-weight: 700;
            transition: all 0.3s;
        }

        .btn-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-back {
            background: white;
            color: #4a5568;
            border: 2px solid #e9ecef;
        }

        .btn-back:hover {
            background: #f8f9fc;
            border-color: #4e73df;
            color: #4e73df;
        }

        .form-control,
        .form-select {
            border-radius: 12px;
            padding: 12px 16px;
            border: 2px solid #e9ecef;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
        }

        .badge-due {
            background: linear-gradient(135deg, #f6c23e, #e0a800);
            color: white;
            padding: 10px 16px;
            border-radius: 10px;
            font-weight: 700;
        }

        .attachment-box {
            background: #f8f9fc;
            padding: 20px;
            border-radius: 12px;
            border: 2px dashed #cbd5e0;
            transition: all 0.3s;
        }

        .attachment-box:hover {
            border-color: #4e73df;
            background: #eef2ff;
        }

        .danger-card {
            background: linear-gradient(135deg, #e74a3b, #c0392b);
            color: white;
            border-radius: 15px;
            padding: 25px;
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
        }
    </style>
</head>

<body>

    <div class="container-premium py-4">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2>
                        <i class="fas fa-clipboard-list"></i>
                        Detail Tugas
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a
                                    href="course_detail.php?id=<?= $assignment['course_id'] ?>"><?= htmlspecialchars($assignment['course_name']) ?></a>
                            </li>
                            <li class="breadcrumb-item active">Detail Tugas</li>
                        </ol>
                    </nav>
                </div>
                <a href="course_detail.php?id=<?= $assignment['course_id'] ?>" class="btn btn-back btn-premium">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert"
                style="border-radius: 15px; border-left: 5px solid #1cc88a;">
                <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert"
                style="border-radius: 15px; border-left: 5px solid #e74a3b;">
                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <ul class="nav nav-pills mb-4" id="assignmentTabs" role="tablist">
            <li class="nav-item me-2">
                <a class="nav-link active" id="overview-tab" data-bs-toggle="tab" href="#overview">
                    <i class="fas fa-info-circle me-2"></i>Ringkasan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="edit-tab" data-bs-toggle="tab" href="#edit">
                    <i class="fas fa-edit me-2"></i>Edit Tugas
                </a>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content">
            <!-- OVERVIEW TAB -->
            <div class="tab-pane fade show active" id="overview">
                <div class="row">
                    <div class="col-md-8">
                        <div class="premium-card h-100">
                            <h3 class="mb-4 fw-bold" style="color:#2d3748;">
                                <?= htmlspecialchars($assignment['title']) ?>
                            </h3>

                            <div class="mb-4">
                                <span class="badge-due">
                                    <i class="fas fa-calendar me-2"></i>Deadline:
                                    <?= date('d M Y, H:i', strtotime($assignment['due_date'])) ?>
                                </span>
                            </div>

                            <div class="mb-4" style="line-height:1.8; color:#4a5568;">
                                <h5 class="fw-bold mb-3" style="color:#2d3748;">Deskripsi:</h5>
                                <?= nl2br(htmlspecialchars($assignment['description'])) ?>
                            </div>

                            <?php if ($assignment['file_path']): ?>
                                <div class="attachment-box">
                                    <i class="fas fa-paperclip me-2" style="color:#4e73df; font-size:20px;"></i>
                                    <a href="<?= htmlspecialchars($assignment['file_path']) ?>" download
                                        class="text-decoration-none fw-bold" style="color:#4e73df;">
                                        <i class="fas fa-download me-2"></i>Unduh Lampiran Tugas
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Statistics Card -->
                        <div class="premium-card mb-3">
                            <h5 class="fw-bold mb-4" style="color:#2d3748;">
                                <i class="fas fa-chart-bar me-2" style="color:#4e73df;"></i>
                                Statistik
                            </h5>
                            <div class="stat-box mb-4">
                                <div class="stat-number"><?= $submission_count ?></div>
                                <div class="stat-label">Siswa Mengumpulkan</div>
                            </div>
                            <a href="assignment_submissions.php?id=<?= $assignment_id ?>"
                                class="btn btn-primary btn-premium w-100">
                                <i class="fas fa-clipboard-check me-2"></i>Periksa Jawaban
                            </a>
                        </div>

                        <!-- Danger Zone -->
                        <div class="danger-card">
                            <h5 class="fw-bold mb-2">
                                <i class="fas fa-exclamation-triangle me-2"></i>Danger Zone
                            </h5>
                            <p class="small opacity-75 mb-3">Tindakan ini tidak dapat dibatalkan</p>
                            <button type="button" class="btn btn-light text-danger w-100 fw-bold" disabled
                                title="Fitur hapus tersedia di halaman course">
                                <i class="fas fa-trash-alt me-2"></i>Hapus Tugas (Non-aktif)
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EDIT TAB -->
            <div class="tab-pane fade" id="edit">
                <div class="premium-card">
                    <h4 class="mb-4 fw-bold" style="color:#2d3748;">
                        <i class="fas fa-edit me-2" style="color:#4e73df;"></i>
                        Edit Tugas
                    </h4>

                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Judul Tugas</label>
                            <input type="text" class="form-control" name="title"
                                value="<?= htmlspecialchars($assignment['title']) ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Deskripsi / Instruksi</label>
                            <textarea class="form-control" name="description" rows="8"
                                required><?= htmlspecialchars($assignment['description']) ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Batas Waktu (Deadline)</label>
                            <input type="datetime-local" class="form-control" name="due_date"
                                value="<?= date('Y-m-d\TH:i', strtotime($assignment['due_date'])) ?>" required>
                        </div>

                        <div class="d-flex justify-content-end gap-3">
                            <button type="button" class="btn btn-secondary btn-premium"
                                onclick="document.getElementById('overview-tab').click();">
                                <i class="fas fa-times me-2"></i>Batal
                            </button>
                            <button type="submit" name="update_assignment" class="btn btn-primary btn-premium">
                                <i class="fas fa-save me-2"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>